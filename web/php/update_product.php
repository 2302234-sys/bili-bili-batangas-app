<?php
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vendor_id = $_SESSION['user_id'];
    $product_id = intval($_POST['product_id'] ?? 0);
    $productName = trim($_POST['productName'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $minStockAlert = intval($_POST['minStockAlert'] ?? 5);
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        exit;
    }
    
    // Verify vendor owns this product
    $verify_sql = "SELECT vendor_id, product_image FROM product WHERE product_id = ?";
    $verify_stmt = $conn->prepare($verify_sql);
    
    if (!$verify_stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
        exit;
    }
    
    $verify_stmt->bind_param('i', $product_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();

    if ($verify_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        $verify_stmt->close();
        exit;
    }
    
    $product = $verify_result->fetch_assoc();
    if ($product['vendor_id'] != $vendor_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        $verify_stmt->close();
        exit;
    }
    
    $oldImage = $product['product_image'];
    $verify_stmt->close();

    // Handle new image upload
    $imagePath = $oldImage; // Keep old image by default
    if (isset($_FILES['productImage']) && $_FILES['productImage']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/products/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $file = $_FILES['productImage'];
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($fileExtension, $allowedExtensions)) {
            if ($file['size'] <= 5 * 1024 * 1024) {
                $newFileName = 'product_' . $vendor_id . '_' . time() . '_' . uniqid() . '.' . $fileExtension;
                $targetPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $imagePath = 'uploads/products/' . $newFileName;
                    
                    // Delete old image if exists
                    if ($oldImage && file_exists('../' . $oldImage)) {
                        unlink('../' . $oldImage);
                    }
                }
            }
        }
    }

    // Update product
    $sql = "UPDATE product SET 
            product_name = ?,
            description = ?,
            category = ?,
            price = ?,
            current_stock = ?,
            min_stock_alert = ?,
            product_image = ?
            WHERE product_id = ? AND vendor_id = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
        exit;
    }
    
    $stmt->bind_param('sssdiisii', $productName, $description, $category, $price, $stock, $minStockAlert, $imagePath, $product_id, $vendor_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Product updated successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . $stmt->error]);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>