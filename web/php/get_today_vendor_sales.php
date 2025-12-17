<?php
// php/get_today_vendor_sales.php - NEW FILE for the modal
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$vendor_id = $_SESSION['user_id'];
$today = date('Y-m-d');

try {
    // Query to get individual items sold today that are completed/delivered
    $sql = "SELECT 
                p.product_name,
                oi.quantity,
                oi.price,
                (oi.quantity * oi.price) as subtotal,
                o.order_id
            FROM order_item oi
            JOIN product p ON oi.product_id = p.product_id
            JOIN `order` o ON oi.order_id = o.order_id
            LEFT JOIN delivery d ON o.order_id = d.order_id
            WHERE p.vendor_id = ?
            AND DATE(o.order_date) = ?
            AND (o.order_status = 'completed' OR d.delivery_status = 'delivered')
            ORDER BY o.order_id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $vendor_id, $today);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    $grand_total = 0;

    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
        $grand_total += (float)$row['subtotal'];
    }

    echo json_encode([
        'success' => true,
        'items' => $items,
        'grand_total' => $grand_total
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

$stmt->close();
$conn->close();
?>