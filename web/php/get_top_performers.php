<?php
// php/get_top_performers.php - Fetch top performing vendor and rider
session_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

try {
    require_once 'db_connect.php';

    if (!isset($_SESSION['admin_logged_in'])) {
        throw new Exception('Unauthorized');
    }

    $response = [
        'success' => true,
        'topStore' => null,
        'topRider' => null
    ];

    // Get top performing vendor (by total sales)
    $vendor_sql = "SELECT 
                    v.vendor_id,
                    v.stall_name,
                    v.business_name,
                    COALESCE(SUM(oi.quantity * oi.price), 0) as total_sales,
                    COUNT(DISTINCT o.order_id) as total_orders,
                    COALESCE(SUM(oi.quantity), 0) as total_items
                FROM vendor v
                LEFT JOIN product p ON v.vendor_id = p.vendor_id
                LEFT JOIN order_item oi ON p.product_id = oi.product_id
                LEFT JOIN `order` o ON oi.order_id = o.order_id
                WHERE v.status IN ('active', 'approved')
                AND (o.order_status IS NULL OR o.order_status NOT IN ('cancelled', 'rejected'))
                GROUP BY v.vendor_id, v.stall_name, v.business_name
                HAVING total_sales > 0
                ORDER BY total_sales DESC
                LIMIT 1";
    
    $vendor_result = $conn->query($vendor_sql);
    if ($vendor_result && $vendor_row = $vendor_result->fetch_assoc()) {
        // Use business_name first, fallback to stall_name
        $display_name = !empty($vendor_row['business_name']) ? $vendor_row['business_name'] : 
                       (!empty($vendor_row['stall_name']) ? $vendor_row['stall_name'] : 'Unnamed Vendor');
        
        $response['topStore'] = [
            'id' => (int)$vendor_row['vendor_id'],
            'name' => $display_name,
            'total_sales' => (float)$vendor_row['total_sales'],
            'total_orders' => (int)$vendor_row['total_orders'],
            'total_items' => (int)$vendor_row['total_items']
        ];
    }

    // Get top performing rider (by total deliveries)
    $rider_sql = "SELECT 
                    r.rider_id,
                    r.name,
                    COUNT(d.delivery_id) as total_deliveries,
                    COALESCE(SUM(d.delivery_fee), 0) as total_earnings,
                    ROUND((SUM(CASE WHEN d.delivery_status = 'delivered' THEN 1 ELSE 0 END) / COUNT(d.delivery_id) * 100), 1) as success_rate
                FROM rider r
                LEFT JOIN delivery d ON r.rider_id = d.rider_id
                WHERE r.status IN ('active', 'approved')
                GROUP BY r.rider_id, r.name
                HAVING total_deliveries > 0
                ORDER BY total_deliveries DESC, total_earnings DESC
                LIMIT 1";
    
    $rider_result = $conn->query($rider_sql);
    if ($rider_result && $rider_row = $rider_result->fetch_assoc()) {
        $response['topRider'] = [
            'id' => (int)$rider_row['rider_id'],
            'name' => $rider_row['name'],
            'total_deliveries' => (int)$rider_row['total_deliveries'],
            'total_earnings' => (float)$rider_row['total_earnings'],
            'success_rate' => (float)$rider_row['success_rate']
        ];
    }

    $conn->close();

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>