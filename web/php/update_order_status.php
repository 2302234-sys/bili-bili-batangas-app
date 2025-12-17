<?php
// php/update_order_status.php
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$vendor_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'] ?? 0;
$status = $_POST['status'] ?? '';

if (!$order_id || !$status) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

// Security: Check if vendor actually has items in this order
$check_sql = "SELECT 1 FROM order_item oi 
              JOIN product p ON oi.product_id = p.product_id 
              WHERE oi.order_id = ? AND p.vendor_id = ?";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param('ii', $order_id, $vendor_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found for this vendor']);
    exit;
}
$stmt->close();

// Update Order Status
// Note: In a complex multi-vendor system, you'd check if ALL vendors are ready. 
// For now, we update the main status directly.
$sql = "UPDATE `order` SET order_status = ? WHERE order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('si', $status, $order_id);

if ($stmt->execute()) {
    // If marking as ready, we should also ensure a delivery record exists if needed
    // But for simplicity, we'll let the Rider script handle picking it up
    echo json_encode(['success' => true, 'message' => 'Order updated to ' . $status]);
} else {
    echo json_encode(['success' => false, 'message' => 'Update failed']);
}
?>