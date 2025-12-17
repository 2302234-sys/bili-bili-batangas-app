<?php
// php/get_available_deliveries.php
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'rider') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$rider_id = $_SESSION['user_id'];

try {
    // FIXED QUERY: Now accepts 'processing' OR 'ready' statuses
    $sql = "
        SELECT 
            o.order_id, 
            o.customer_name, 
            o.shipping_address, 
            o.total_amount, 
            o.order_status,
            d.delivery_status, 
            d.rider_id
        FROM `order` o
        LEFT JOIN delivery d ON o.order_id = d.order_id
        WHERE 
            (o.order_status IN ('processing', 'ready') AND (d.rider_id IS NULL OR d.rider_id = 0))
            OR 
            (d.rider_id = ? AND d.delivery_status IN ('accepted', 'at_vendor', 'picked_up'))
        ORDER BY o.order_date DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $rider_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $deliveries = [];
    
    while ($row = $result->fetch_assoc()) {
        // Fetch Items
        $order_id = $row['order_id'];
        $items_sql = "
            SELECT p.product_name, oi.quantity, oi.price 
            FROM order_item oi 
            JOIN product p ON oi.product_id = p.product_id 
            WHERE oi.order_id = $order_id
        ";
        $items_res = $conn->query($items_sql);
        $items = [];
        $items_details = []; // Array for detailed modal view
        
        while($item = $items_res->fetch_assoc()) {
            // String format for list view
            $items[] = $item['quantity'] . 'x ' . $item['product_name'];
            
            // Object format for modal detail view
            $items_details[] = [
                'product' => $item['product_name'],
                'qty' => $item['quantity'],
                'price' => $item['price']
            ];
        }
        $items_str = implode(', ', $items);

        $is_mine = ($row['rider_id'] == $rider_id);
        $status = $is_mine ? $row['delivery_status'] : 'Available';

        $deliveries[] = [
            'order_id' => $row['order_id'],
            'customer' => $row['customer_name'],
            'address' => $row['shipping_address'],
            'amount' => number_format($row['total_amount'], 2),
            'status' => $status,
            'is_mine' => $is_mine,
            'items_text' => $items_str,      // Simple string for card
            'items_data' => $items_details   // Full array for modal
        ];
    }

    echo json_encode(['success' => true, 'deliveries' => $deliveries]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>