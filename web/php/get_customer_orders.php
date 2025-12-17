<?php
// php/get_customer_orders.php
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Fetch orders for this customer
    $sql = "SELECT order_id, total_amount, order_status, order_date, shipping_address 
            FROM `order` 
            WHERE customer_id = ? 
            ORDER BY order_date DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $orders = [];
    
    while ($row = $result->fetch_assoc()) {
        $order_id = $row['order_id'];
        
        // Get items for this order
        $item_sql = "SELECT p.product_name, oi.quantity, oi.price 
                     FROM order_item oi 
                     JOIN product p ON oi.product_id = p.product_id 
                     WHERE oi.order_id = $order_id";
        $item_res = $conn->query($item_sql);
        
        $items = [];
        while($item = $item_res->fetch_assoc()) {
            $items[] = $item;
        }
        
        $orders[] = [
            'id' => $row['order_id'],
            'total' => $row['total_amount'],
            'status' => $row['order_status'],
            'date' => $row['order_date'],
            'items' => $items
        ];
    }
    
    echo json_encode(['success' => true, 'orders' => $orders]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>