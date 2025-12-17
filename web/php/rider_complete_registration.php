<?php
// php/rider_complete_registration.php - FIXED: Set status to approved after Step 2
session_start();
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
ob_start();

try {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'rider') {
        throw new Exception('Unauthorized access. Please register first.');
    }

    require_once 'db_connect.php';
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $rider_id = $_SESSION['user_id'];
    $vehiclePlate = trim($_POST['vehiclePlate'] ?? '');
    
    if (empty($vehiclePlate)) {
        throw new Exception('Vehicle plate number is required.');
    }

    // Initialize variables
    $licenseFilePath = NULL;
    $uploadDir = '../uploads/licenses/';

    // --- FILE UPLOAD HANDLING ---
    if (isset($_FILES['licenseFile']) && $_FILES['licenseFile']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['licenseFile'];

        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0777, true)) {
                throw new Exception('Failed to create upload directory.');
            }
        }
        
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        
        if (!in_array($fileExtension, $allowedExtensions)) {
            throw new Exception('Invalid file type. Only PDF, JPG, and PNG allowed.');
        }

        // Check file size (5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('File size must be less than 5MB.');
        }

        // Generate a unique filename
        $newFileName = 'license_' . $rider_id . '_' . time() . '.' . $fileExtension;
        $destination = $uploadDir . $newFileName;
        
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $licenseFilePath = 'uploads/licenses/' . $newFileName;
        } else {
            throw new Exception('Failed to move uploaded file.');
        }
    }
    // --- END FILE UPLOAD HANDLING ---
    
    // FIXED: Build SQL query and set status to 'approved'
    $sql = "UPDATE rider SET vehicle_plate = ?,";
    
    if ($licenseFilePath !== NULL) {
        $sql .= " license_filepath = ?,";
    }
    
    $sql .= " status = 'pending' WHERE rider_id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    // Bind parameters correctly
    if ($licenseFilePath !== NULL) {
        $stmt->bind_param('ssi', $vehiclePlate, $licenseFilePath, $rider_id);
    } else {
        $stmt->bind_param('si', $vehiclePlate, $rider_id);
    }
    
    if ($stmt->execute()) {
        ob_clean();
        echo json_encode([
            'success' => true,
            'message' => 'Documents submitted! Your account is under review.',
        ]);
    } else {
        throw new Exception('Failed to update registration: ' . $stmt->error);
    }
    
    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

ob_end_flush();
?>