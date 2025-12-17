<?php
// php/get_vendor_orders.php - FIXED: Fetches Delivery Status correctly
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$vendor_id = $_SESSION['user_id'];

// UPDATED QUERY: We select delivery_status to track the rider's progress accurately
$sql = "SELECT 
            o.order_id,
            o.order_date,
            o.order_status,
            o.fulfillment_type,
            o.customer_name,
            d.delivery_status, 
            oi.product_name,
            oi.quantity,
            oi.price,
            (oi.quantity * oi.price) as total_item_price
        FROM order_item oi
        JOIN product p ON oi.product_id = p.product_id
        JOIN `order` o ON oi.order_id = o.order_id
        LEFT JOIN delivery d ON o.order_id = d.order_id
        WHERE p.vendor_id = ? 
        ORDER BY o.order_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $vendor_id);
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
while ($row = $result->fetch_assoc()) {
    $order_id = $row['order_id'];
    
    if (!isset($orders[$order_id])) {
        $orders[$order_id] = [
            'order_id' => $row['order_id'],
            'customer' => $row['customer_name'],
            'status' => $row['order_status'],         // Main Order Status
            'delivery_status' => $row['delivery_status'], // Specific Rider Status
            'type' => $row['fulfillment_type'],
            'date' => date('M d, h:i A', strtotime($row['order_date'])),
            'items' => []
        ];
    }
    
    $orders[$order_id]['items'][] = [
        'product' => $row['product_name'],
        'qty' => $row['quantity'],
        'price' => $row['total_item_price']
    ];
}

echo json_encode(['success' => true, 'orders' => array_values($orders)]);
?>