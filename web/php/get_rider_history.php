<?php
// php/get_rider_history.php
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'rider') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$rider_id = $_SESSION['user_id'];

// Fetch ONLY delivered/completed orders
$sql = "SELECT 
            o.order_id,
            o.customer_name,
            o.shipping_address,
            o.total_amount,
            d.delivery_fee,
            d.delivery_time
        FROM delivery d
        JOIN `order` o ON d.order_id = o.order_id
        WHERE d.rider_id = ? AND d.delivery_status = 'delivered'
        ORDER BY d.delivery_time DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $rider_id);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
while ($row = $result->fetch_assoc()) {
    $history[] = [
        'id' => $row['order_id'],
        'customer' => $row['customer_name'],
        'address' => $row['shipping_address'],
        'amount' => $row['total_amount'],
        'fee' => $row['delivery_fee'],
        'date' => date('M d, h:i A', strtotime($row['delivery_time']))
    ];
}

echo json_encode(['success' => true, 'history' => $history]);
?>