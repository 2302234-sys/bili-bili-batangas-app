<?php
// admin_fetch_users.php - UPDATED: Fetches is_open and availability_status
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

ob_start(); 

try {
    require_once 'db_connect.php'; 

    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");

    // Initialize response
    $response = [
        'success' => true,
        'kpis' => [
            'totalUsers' => 0,
            'customers' => 0,
            'activeVendors' => 0,
            'riders' => 0,
            'pendingApplications' => 0
        ],
        'topVendor' => ['vendorName' => 'N/A', 'salesVolume' => 0, 'totalOrders' => 0],
        'pendingVendors' => [],
        'pendingRiders' => [],
        'activeVendors' => [],
        'activeRiders' => [],
        'customers' => []
    ];

    // --- 1. Fetch KPI Counts ---
    $kpis_sql = "
        SELECT 
            (SELECT COUNT(*) FROM customer) AS customers,
            (SELECT COUNT(*) FROM vendor WHERE status IN ('active', 'approved')) AS activeVendors,
            (SELECT COUNT(*) FROM rider WHERE status IN ('active', 'approved')) AS riders
    ";
    $kpis_result = $conn->query($kpis_sql);
    
    if ($kpis_result && $kpis_row = $kpis_result->fetch_assoc()) {
        $response['kpis']['customers'] = (int)$kpis_row['customers'];
        $response['kpis']['activeVendors'] = (int)$kpis_row['activeVendors'];
        $response['kpis']['riders'] = (int)$kpis_row['riders'];
    }

    // --- 2. Fetch Pending Vendors ---
    $vendor_sql = "SELECT vendor_id, stall_name, business_name, email FROM vendor WHERE status = 'pending' ORDER BY vendor_id DESC";
    $vendor_result = $conn->query($vendor_sql);
    if ($vendor_result) {
        while ($row = $vendor_result->fetch_assoc()) {
            $display_name = !empty($row['business_name']) ? $row['business_name'] : 
                           (!empty($row['stall_name']) ? $row['stall_name'] : 'Unnamed Vendor');
            $response['pendingVendors'][] = [
                'id' => (int)$row['vendor_id'],
                'name' => $display_name,
                'email' => $row['email'],
                'type' => 'vendor'
            ];
        }
    }

    // --- 3. Fetch Pending Riders ---
    $rider_sql = "SELECT rider_id, name, email FROM rider WHERE status = 'pending' ORDER BY rider_id DESC";
    $rider_result = $conn->query($rider_sql);
    if ($rider_result) {
        while ($row = $rider_result->fetch_assoc()) {
            $response['pendingRiders'][] = [
                'id' => (int)$row['rider_id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'type' => 'rider'
            ];
        }
    }
    
    // --- 4. Fetch Active Vendors (ADDED: is_open) ---
    $active_vendor_sql = "
        SELECT 
            vendor_id, 
            stall_name,
            business_name,
            email, 
            phone, 
            address, 
            status,
            is_open 
        FROM vendor 
        WHERE status IN ('active', 'approved')
        ORDER BY vendor_id DESC
    ";
    $active_vendor_result = $conn->query($active_vendor_sql);
    if ($active_vendor_result) {
        while ($row = $active_vendor_result->fetch_assoc()) {
            $display_name = !empty($row['stall_name']) ? $row['stall_name'] : 
                           (!empty($row['business_name']) ? $row['business_name'] : 'Unnamed Store');
            
            $response['activeVendors'][] = [
                'id' => (int)$row['vendor_id'],
                'name' => $display_name,
                'email' => $row['email'],
                'phone' => $row['phone'] ?? 'N/A',
                'address' => $row['address'] ?? 'N/A',
                'status' => $row['status'],
                'is_open' => $row['is_open'], // <--- Added this
                'type' => 'vendor'
            ];
        }
    }

    // --- 5. Fetch Active Riders (ADDED: availability_status) ---
    $active_rider_sql = "
        SELECT 
            rider_id, 
            name, 
            email, 
            phone, 
            address, 
            status,
            availability_status 
        FROM rider 
        WHERE status IN ('active', 'approved')
        ORDER BY rider_id DESC
    ";
    $active_rider_result = $conn->query($active_rider_sql);
    if ($active_rider_result) {
        while ($row = $active_rider_result->fetch_assoc()) {
            $response['activeRiders'][] = [
                'id' => (int)$row['rider_id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'phone' => $row['phone'] ?? 'N/A',
                'address' => $row['address'] ?? 'N/A',
                'status' => $row['status'],
                'availability' => $row['availability_status'], // <--- Added this
                'type' => 'rider'
            ];
        }
    }

    // --- 6. Fetch Customers ---
    $customer_sql = "SELECT customer_id, first_name, last_name, email, phone, address FROM customer ORDER BY customer_id DESC";
    $customer_result = $conn->query($customer_sql);
    if ($customer_result) {
        while ($row = $customer_result->fetch_assoc()) {
            $response['customers'][] = [
                'id' => (int)$row['customer_id'],
                'name' => $row['first_name'] . ' ' . $row['last_name'],
                'email' => $row['email'],
                'phone' => $row['phone'] ?? 'N/A',
                'address' => $row['address'] ?? 'N/A',
                'type' => 'customer'
            ];
        }
    }

    // Calculate totals
    $response['kpis']['pendingApplications'] = count($response['pendingVendors']) + count($response['pendingRiders']);
    $response['kpis']['totalUsers'] = $response['kpis']['customers'] + $response['kpis']['activeVendors'] + $response['kpis']['riders'];

    $conn->close();

    ob_end_clean(); 
    echo json_encode($response, JSON_PRETTY_PRINT);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>