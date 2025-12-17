<?php
// php/admin_fetch_user_list.php
session_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

ob_start();

try {
    require_once 'db_connect.php'; 

    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['listType'])) {
        throw new Exception('Invalid request parameters');
    }

    $listType = $_GET['listType'];
    $users = [];

    switch ($listType) {
        case 'customer':
            $sql = "SELECT customer_id, first_name, last_name, email, phone, address FROM customer ORDER BY customer_id DESC";
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = [
                        'id' => $row['customer_id'],
                        'name' => $row['first_name'] . ' ' . $row['last_name'],
                        'email' => $row['email'],
                        'phone' => $row['phone'],
                        'address' => $row['address']
                    ];
                }
            }
            break;
            
        case 'activeVendors':
            // Status can be 'approved' or 'active' based on your schema
            $sql = "SELECT vendor_id, stall_name, email, phone, status FROM vendor WHERE status IN ('approved', 'active') ORDER BY vendor_id DESC";
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = [
                        'id' => $row['vendor_id'],
                        'name' => $row['stall_name'],
                        'email' => $row['email'],
                        'phone' => $row['phone'],
                        'status' => $row['status']
                    ];
                }
            }
            break;

        case 'riders':
            $sql = "SELECT rider_id, name, email, phone, vehicle_type, status FROM rider WHERE status IN ('approved', 'active') ORDER BY rider_id DESC";
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = [
                        'id' => $row['rider_id'],
                        'name' => $row['name'],
                        'email' => $row['email'],
                        'phone' => $row['phone'],
                        'vehicle_type' => $row['vehicle_type'],
                        'status' => $row['status']
                    ];
                }
            }
            break;
            
        case 'pendingVendors':
            // This is already being done in admin_fetch_users.php, but for consistency:
            $sql = "SELECT vendor_id, stall_name as name, email, phone FROM vendor WHERE status = 'pending' ORDER BY vendor_id ASC";
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = [
    'id' => $row['vendor_id'],
    'name' => $row['stall_name'],
    'email' => $row['email'],
    'phone' => $row['phone'],
    'address' => $row['address'], // <--- ADD THIS
    'type' => 'vendor'
];
                }
            }
            break;
            
        case 'pendingRiders':
            $sql = "SELECT rider_id, name, email, phone, address FROM rider WHERE status = 'pending' ORDER BY rider_id ASC";
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = [
    'id' => $row['rider_id'],
    'name' => $row['name'],
    'email' => $row['email'],
    'phone' => $row['phone'],
    'address' => $row['address'], // <--- ADD THIS
    'type' => 'rider'
];
                }
            }
            break;

        default:
            throw new Exception('Unknown list type');
    }

    $conn->close();

    ob_clean();
    echo json_encode(['success' => true, 'listType' => $listType, 'users' => $users]);

} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>