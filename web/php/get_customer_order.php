<?php
// php/get_customer_orders.php
session_start();
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$customer_id = $_SESSION['user_id'];

try {
    // UPDATED QUERY: Joins delivery and rider tables to get granular status
    $sql = "SELECT 
                o.order_id, 
                o.total_amount, 
                o.order_status, 
                o.order_date, 
                o.shipping_address,
                d.delivery_status,
                r.name AS rider_name,
                r.phone AS rider_phone
            FROM `order` o
            LEFT JOIN delivery d ON o.order_id = d.order_id
            LEFT JOIN rider r ON d.rider_id = r.rider_id
            WHERE o.customer_id = ? 
            ORDER BY o.order_date DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = [
            'id' => $row['order_id'],
            'total' => $row['total_amount'],
            'order_status' => $row['order_status'],         // e.g., pending, ready
            'delivery_status' => $row['delivery_status'],   // e.g., accepted, picked_up, delivered
            'date' => date('M d, Y h:i A', strtotime($row['order_date'])),
            'address' => $row['shipping_address'],
            'rider_name' => $row['rider_name'],
            'rider_phone' => $row['rider_phone']
        ];
    }
    
    echo json_encode(['success' => true, 'orders' => $orders]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$stmt->close();
$conn->close();
?>