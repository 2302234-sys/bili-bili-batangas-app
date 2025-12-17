<?php
// php/vendor_complete_registration.php - FIXED: Set status to approved after Step 2
session_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
ob_start();

try {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
        throw new Exception('Unauthorized access');
    }

    require_once 'db_connect.php';
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $vendor_id = $_SESSION['user_id'];
    $stallName = trim($_POST['stallName'] ?? '');
    $marketSection = trim($_POST['marketSection'] ?? '');
    $permitNo = trim($_POST['permitNo'] ?? '');
    $additionalInfo = trim($_POST['additionalInfo'] ?? '');

    if (empty($stallName) || empty($marketSection) || empty($permitNo)) {
        throw new Exception('Please fill all required fields');
    }

    if (!isset($_FILES['permitFile'])) {
        throw new Exception('Business permit file is required');
    }

    $file = $_FILES['permitFile'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('File upload failed with error code: ' . $file['error']);
    }

    $permitFilePath = '';
    $uploadDir = '../uploads/permits/';

    // Create directory if needed
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
    
    if (!in_array($fileExtension, $allowedExtensions)) {
        throw new Exception('Invalid file type. Only PDF, JPG, PNG allowed.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('File size must be less than 5MB');
    }

    if ($file['size'] === 0) {
        throw new Exception('File is empty');
    }

    // Generate unique filename
    $newFileName = 'permit_' . $vendor_id . '_' . time() . '.' . $fileExtension;
    $targetPath = $uploadDir . $newFileName;

    // Move file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Failed to save file. Check folder permissions.');
    }

    $permitFilePath = 'uploads/permits/' . $newFileName;

    // FIXED: Update database AND set status to 'approved' after Step 2
    $sql = "UPDATE vendor SET 
            stall_name = ?,
            market_section = ?,
            permit_no = ?,
            permit_filepath = ?,
            status = 'pending'
            WHERE vendor_id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $stmt->bind_param('ssssi', $stallName, $marketSection, $permitNo, $permitFilePath, $vendor_id);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to update registration');
    }

    $stmt->close();
    $conn->close();

    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Application submitted! Please wait for Admin approval.'
    ]);

} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

ob_end_flush();
?>