<?php
// =====================================================
// NEW FILE: php/check_user_status.php
// =====================================================
// This file checks if a user has been approved and redirects them

session_start();
header('Content-Type: application/json');

try {
    require_once 'db_connect.php';

    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Not logged in'
        ]);
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];

    // Check user status based on type
    $status = null;
    $table = '';
    $idColumn = '';

    if ($user_type === 'vendor') {
        $table = 'vendor';
        $idColumn = 'vendor_id';
    } elseif ($user_type === 'rider') {
        $table = 'rider';
        $idColumn = 'rider_id';
    } else {
        // Customers don't have approval process
        echo json_encode([
            'success' => true,
            'approved' => true,
            'redirect' => 'customer/customer_dash.php'
        ]);
        exit;
    }

    $sql = "SELECT status FROM $table WHERE $idColumn = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception('User not found');
    }

    $row = $result->fetch_assoc();
    $status = $row['status'];

    $response = [
        'success' => true,
        'status' => $status,
        'approved' => false,
        'redirect' => ''
    ];

    if ($status === 'approved' || $status === 'active') {
        $response['approved'] = true;
        if ($user_type === 'vendor') {
            $response['redirect'] = 'vendor/vdashboard.php';
        } elseif ($user_type === 'rider') {
            $response['redirect'] = 'rider/r_dash.php';
        }
    } elseif ($status === 'rejected') {
        $response['message'] = 'Your application has been rejected. Please contact support.';
    } else {
        $response['message'] = 'Your application is still pending approval.';
    }

    echo json_encode($response);
    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>