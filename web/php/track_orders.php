<?php
// php/track_order.php - Get detailed order tracking information
session_start();
header('Content-Type: application/json');

try {
    require_once 'db_connect.php';

    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
        throw new Exception('Unauthorized');
    }

    if (!isset($_GET['order_id'])) {
        throw new Exception('Order ID required');
    }

    $customer_id = $_SESSION['user_id'];
    $order_id = (int)$_GET['order_id'];

    // Get order details and verify ownership
    $sql = "SELECT 
                o.order_id,
                o.order_date,
                o.total_amount,
                o.order_status,
                o.shipping_address,
                o.fulfillment_type,
                o.payment_method,
                o.customer_name,
                o.customer_phone,
                o.pickup_time,
                o.completed_at
            FROM `order` o
            WHERE o.order_id = ? AND o.customer_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $order_id, $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception('Order not found');
    }

    $order = $result->fetch_assoc();
    $stmt->close();

    // Get order items
    $items_sql = "SELECT 
                    oi.product_name,
                    oi.quantity,
                    oi.price
                  FROM order_item oi
                  WHERE oi.order_id = ?";
    
    $items_stmt = $conn->prepare($items_sql);
    $items_stmt->bind_param('i', $order_id);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    
    $items = [];
    while ($item = $items_result->fetch_assoc()) {
        $items[] = [
            'product_name' => $item['product_name'],
            'quantity' => (int)$item['quantity'],
            'price' => (float)$item['price']
        ];
    }
    $items_stmt->close();

    // Get delivery info if exists
    $delivery = null;
    $delivery_sql = "SELECT 
                        d.delivery_status,
                        d.delivery_time,
                        r.name as rider_name,
                        r.phone as rider_phone
                     FROM delivery d
                     LEFT JOIN rider r ON d.rider_id = r.rider_id
                     WHERE d.order_id = ?";
    
    $delivery_stmt = $conn->prepare($delivery_sql);
    $delivery_stmt->bind_param('i', $order_id);
    $delivery_stmt->execute();
    $delivery_result = $delivery_stmt->get_result();
    
    if ($delivery_result->num_rows > 0) {
        $delivery = $delivery_result->fetch_assoc();
    }
    $delivery_stmt->close();

    $conn->close();

    echo json_encode([
        'success' => true,
        'order' => [
            'order_id' => (int)$order['order_id'],
            'order_date' => $order['order_date'],
            'total_amount' => (float)$order['total_amount'],
            'order_status' => $order['order_status'],
            'shipping_address' => $order['shipping_address'],
            'fulfillment_type' => $order['fulfillment_type'],
            'payment_method' => $order['payment_method'],
            'customer_name' => $order['customer_name'],
            'customer_phone' => $order['customer_phone'],
            'pickup_time' => $order['pickup_time'],
            'completed_at' => $order['completed_at'],
            'items' => $items,
            'delivery' => $delivery
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>