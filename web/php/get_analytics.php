<?php
// get_analytics.php
header('Content-Type: application/json');
require_once 'db_connect.php';

try {
    $response = [
        'success' => true,
        'metrics' => [],
        'topStore' => null,
        'topRider' => null,
        'revenueTrend' => [],
        'ordersByStatus' => [],
        'topProducts' => []
    ];

    // ===== KEY METRICS =====
    
    // Total Revenue (Fixed: total_amount, table `order`)
    $revenueQuery = "SELECT COALESCE(SUM(total_amount), 0) as total_revenue FROM `order` WHERE order_status != 'cancelled'";
    $revenueResult = $conn->query($revenueQuery);
    $totalRevenue = $revenueResult->fetch_assoc()['total_revenue'];

    // Total Orders (Fixed: table `order`)
    $ordersQuery = "SELECT COUNT(*) as total_orders FROM `order`";
    $ordersResult = $conn->query($ordersQuery);
    $totalOrders = $ordersResult->fetch_assoc()['total_orders'];

    // Active Vendors (Fixed: Check for 'active' or 'approved')
    $vendorsQuery = "SELECT COUNT(*) as active_vendors FROM vendor WHERE status IN ('approved', 'active')";
    $vendorsResult = $conn->query($vendorsQuery);
    $activeVendors = $vendorsResult->fetch_assoc()['active_vendors'];

    // Active Customers
    $customersQuery = "SELECT COUNT(*) as active_customers FROM customer";
    $customersResult = $conn->query($customersQuery);
    $activeCustomers = $customersResult->fetch_assoc()['active_customers'];

    // Average Order Value (Fixed: total_amount, table `order`)
    $avgOrderQuery = "SELECT COALESCE(AVG(total_amount), 0) as avg_order FROM `order` WHERE order_status != 'cancelled'";
    $avgOrderResult = $conn->query($avgOrderQuery);
    $avgOrderValue = $avgOrderResult->fetch_assoc()['avg_order'];

    // Total Products (Fixed: table product)
    $productsQuery = "SELECT COUNT(*) as total_products FROM product";
    $productsResult = $conn->query($productsQuery);
    $totalProducts = $productsResult->fetch_assoc()['total_products'];

    $response['metrics'] = [
        'totalRevenue' => $totalRevenue,
        'totalOrders' => $totalOrders,
        'activeVendors' => $activeVendors,
        'activeCustomers' => $activeCustomers,
        'avgOrderValue' => $avgOrderValue,
        'totalProducts' => $totalProducts
    ];

    // ===== TOP PERFORMING STORE =====
    // Fixed: table names and joins
    $topStoreQuery = "
        SELECT 
            v.vendor_id,
            v.stall_name as name,
            v.market_section as section,
            COALESCE(SUM(oi.quantity * oi.price), 0) as revenue,
            COUNT(DISTINCT o.order_id) as orders
        FROM vendor v
        LEFT JOIN product p ON v.vendor_id = p.vendor_id
        LEFT JOIN order_item oi ON p.product_id = oi.product_id
        LEFT JOIN `order` o ON oi.order_id = o.order_id
        WHERE v.status IN ('approved', 'active') 
            AND o.order_status != 'cancelled'
            AND MONTH(o.order_date) = MONTH(CURRENT_DATE())
            AND YEAR(o.order_date) = YEAR(CURRENT_DATE())
        GROUP BY v.vendor_id, v.stall_name, v.market_section
        ORDER BY revenue DESC
        LIMIT 1
    ";
    $topStoreResult = $conn->query($topStoreQuery);
    if ($topStoreResult && $topStoreResult->num_rows > 0) {
        $response['topStore'] = $topStoreResult->fetch_assoc();
    }

    // ===== TOP PERFORMING RIDER =====
    // Fixed: Join through DELIVERY table, correct review table name
    $topRiderQuery = "
        SELECT 
            r.rider_id,
            r.name,
            COUNT(DISTINCT d.delivery_id) as deliveries,
            COALESCE(SUM(d.delivery_fee), 0) as earnings,
            COALESCE(AVG(rt.rider_rating), 0) as rating
        FROM rider r
        LEFT JOIN delivery d ON r.rider_id = d.rider_id
        LEFT JOIN `order` o ON d.order_id = o.order_id
        LEFT JOIN order_reviews rt ON o.order_id = rt.order_id
        WHERE r.status IN ('approved', 'active')
            AND d.delivery_status = 'delivered'
            AND MONTH(d.delivery_time) = MONTH(CURRENT_DATE())
            AND YEAR(d.delivery_time) = YEAR(CURRENT_DATE())
        GROUP BY r.rider_id, r.name
        ORDER BY deliveries DESC, rating DESC
        LIMIT 1
    ";
    $topRiderResult = $conn->query($topRiderQuery);
    if ($topRiderResult && $topRiderResult->num_rows > 0) {
        $response['topRider'] = $topRiderResult->fetch_assoc();
    }

    // ===== REVENUE TREND (Last 7 Days) =====
    // Fixed: table `order`, column total_amount
    $trendQuery = "
        SELECT 
            DATE(order_date) as date,
            COALESCE(SUM(total_amount), 0) as revenue
        FROM `order`
        WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            AND order_status != 'cancelled'
        GROUP BY DATE(order_date)
        ORDER BY date ASC
    ";
    $trendResult = $conn->query($trendQuery);
    if ($trendResult) {
        while ($row = $trendResult->fetch_assoc()) {
            $response['revenueTrend'][] = $row;
        }
    }

    // ===== ORDERS BY STATUS =====
    // Fixed: table `order`
    $statusQuery = "
        SELECT 
            order_status as status,
            COUNT(*) as count
        FROM `order`
        GROUP BY order_status
        ORDER BY count DESC
    ";
    $statusResult = $conn->query($statusQuery);
    if ($statusResult) {
        while ($row = $statusResult->fetch_assoc()) {
            $response['ordersByStatus'][] = $row;
        }
    }

    // ===== TOP SELLING PRODUCTS =====
    // Fixed: table names (order_item, product, `order`)
    $topProductsQuery = "
        SELECT 
            p.product_name,
            v.stall_name as vendor_name,
            SUM(oi.quantity) as units_sold,
            SUM(oi.quantity * oi.price) as revenue
        FROM order_item oi
        JOIN product p ON oi.product_id = p.product_id
        JOIN vendor v ON p.vendor_id = v.vendor_id
        JOIN `order` o ON oi.order_id = o.order_id
        WHERE o.order_status != 'cancelled'
        GROUP BY p.product_id, p.product_name, v.stall_name
        ORDER BY revenue DESC
        LIMIT 10
    ";
    $topProductsResult = $conn->query($topProductsQuery);
    if ($topProductsResult) {
        while ($row = $topProductsResult->fetch_assoc()) {
            $response['topProducts'][] = $row;
        }
    }

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>