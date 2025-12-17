<?php
// php/update_vendor_status.php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vendor_id = $_SESSION['user_id'];
    $status = $_POST['status']; // Expecting 'yes' or 'no'

    // Validation
    if ($status !== 'yes' && $status !== 'no') {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }

    $sql = "UPDATE vendor SET is_open = ? WHERE vendor_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $status, $vendor_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'new_status' => $status]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    $stmt->close();
}
$conn->close();
?>