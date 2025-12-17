<?php
// php/get_products.php - FIXED: Commented out is_open check for temporary fix
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

ob_start();
require_once 'db_connect.php';
ob_clean();

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

$response = [
    'success' => true,
    'products' => []
];

try {
    // QUERY UPDATE:
    // 1. LEFT JOIN with order_item to count sales.
    // 2. GROUP BY product_id.
    // 3. ORDER BY sold_count DESC to show Top Sellers first.

    $query = "
        SELECT
            p.product_id,
            p.product_name,
            p.description,
            p.current_stock,
            p.category,
            p.price,
            p.product_image,
            v.stall_name as vendor_name,
            v.vendor_id,
            COALESCE(SUM(oi.quantity), 0) as sold_count
        FROM product p
        INNER JOIN vendor v ON p.vendor_id = v.vendor_id
        LEFT JOIN order_item oi ON p.product_id = oi.product_id
        WHERE v.status IN ('approved', 'active')
        -- AND v.is_open = 'yes'  <-- LINE COMMENTED OUT TEMPORARILY
        GROUP BY p.product_id
        ORDER BY sold_count DESC, p.created_at DESC
    ";


    $result = $conn->query($query);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $response['products'][] = [
                'product_id' => (int)$row['product_id'],
                'product_name' => $row['product_name'],
                'description' => $row['description'] ?? '',
                'current_stock' => (int)$row['current_stock'],
                'category' => $row['category'],
                'price' => (float)$row['price'],
                'product_image' => $row['product_image'],
                'vendor_name' => $row['vendor_name'],
                'vendor_id' => (int)$row['vendor_id'],
                'sold_count' => (int)$row['sold_count']
            ];
        }
    }

} catch (Exception $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

$conn->close();
ob_clean();
echo json_encode($response);
exit;
?>