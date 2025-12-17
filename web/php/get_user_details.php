<?php
// php/get_user_details.php - Get detailed user information
session_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

try {
    require_once 'db_connect.php';

    if (!isset($_GET['type']) || !isset($_GET['id'])) {
        throw new Exception('Missing parameters');
    }

    $type = $_GET['type'];
    $id = (int)$_GET['id'];

    $user = null;

    if ($type === 'vendor') {
        $sql = "SELECT * FROM vendor WHERE vendor_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $user = [
                'id' => $row['vendor_id'],
                'name' => $row['first_name'] . ' ' . $row['last_name'],
                'stall_name' => $row['stall_name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'address' => $row['address'],
                'stall_name' => $row['stall_name'],
                'market_section' => $row['market_section'],
                'permit_no' => $row['permit_no'],
                'permit_filepath' => $row['permit_filepath'],
                'status' => $row['status']
            ];
        }
        $stmt->close();
    } elseif ($type === 'rider') {
        $sql = "SELECT * FROM rider WHERE rider_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $user = [
                'id' => $row['rider_id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'address' => $row['address'],
                'vehicle_type' => $row['vehicle_type'],
                'vehicle_plate' => $row['vehicle_plate'],
                'license_filepath' => $row['license_filepath'],
                'status' => $row['status']
            ];
        }
        $stmt->close();
    }

    if ($user) {
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
    } else {
        throw new Exception('User not found');
    }

    $conn->close();

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>