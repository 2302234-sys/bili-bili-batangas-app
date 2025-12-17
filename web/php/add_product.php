<?php
// Prevent PHP warnings from breaking the JSON response
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Start output buffering to catch any unwanted whitespace or included HTML
ob_start();

session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

$response = [];

try {
    // Check authentication
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
        throw new Exception('Unauthorized');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $vendor_id = $_SESSION['user_id'];
        $productName = trim($_POST['productName'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $minStockAlert = intval($_POST['minStockAlert'] ?? 5);
        
        // Validation
        if (empty($productName) || empty($category) || $price <= 0) {
            throw new Exception('Please fill all required fields correctly');
        }
        
        // Handle image upload
        $imagePath = null;
        if (isset($_FILES['productImage']) && $_FILES['productImage']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/products/';
            
            // Create directory if it doesn't exist
            if (!is_dir($uploadDir)) {
                if (!mkdir($uploadDir, 0777, true)) {
                    throw new Exception('Failed to create upload directory. Check server permissions.');
                }
            }
            
            $file = $_FILES['productImage'];
            $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (!in_array($fileExtension, $allowedExtensions)) {
                throw new Exception('Invalid image format. Use JPG, PNG, or GIF');
            }
            
            if ($file['size'] > 5 * 1024 * 1024) {
                throw new Exception('Image size must be less than 5MB');
            }
            
            $newFileName = 'product_' . $vendor_id . '_' . time() . '_' . uniqid() . '.' . $fileExtension;
            $targetPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $imagePath = 'uploads/products/' . $newFileName;
            } else {
                throw new Exception('Failed to move uploaded file.');
            }
        }
        
        // Insert product
        $sql = "INSERT INTO product (vendor_id, product_name, description, category, price, current_stock, min_stock_alert, product_image) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        
        $stmt->bind_param('isssdiis', $vendor_id, $productName, $description, $category, $price, $stock, $minStockAlert, $imagePath);
        
        if ($stmt->execute()) {
            $response = [
                'success' => true,
                'message' => 'Product added successfully!',
                'product_id' => $conn->insert_id
            ];
        } else {
            // Delete uploaded image if database insert fails
            if ($imagePath && file_exists('../' . $imagePath)) {
                unlink('../' . $imagePath);
            }
            throw new Exception('Error adding product: ' . $stmt->error);
        }
        
        $stmt->close();
    } else {
        throw new Exception('Invalid request method');
    }

} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

// Close connection
if (isset($conn)) {
    $conn->close();
}

// Clean the buffer (remove any PHP warnings or whitespace)
ob_clean();
echo json_encode($response);
?>