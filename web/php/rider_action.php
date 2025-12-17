<?php
// php/rider_action.php - FIXED: Updates existing delivery record
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

$rider_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'] ?? 0;
$action = $_POST['action'] ?? ''; 

if (!$rider_id || !$order_id || !$action) {
    echo json_encode(['success' => false, 'message' => 'Missing data']);
    exit;
}

try {
    $new_status = '';
    
    if ($action === 'accept') {
        // Step 0: Rider accepts order
        $new_status = 'accepted';
        
        // Check if already taken by another rider
        $check = $conn->prepare("SELECT rider_id FROM delivery WHERE order_id = ? AND rider_id IS NOT NULL");
        $check->bind_param("i", $order_id);
        $check->execute();
        if($check->get_result()->num_rows > 0) {
            throw new Exception("Order already taken by another rider");
        }

        // UPDATE the existing delivery record created during checkout
        $sql = "UPDATE delivery SET rider_id = ?, delivery_status = 'accepted' WHERE order_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $rider_id, $order_id);
        $stmt->execute();

        // Also update the main order status
        $conn->query("UPDATE `order` SET order_status = 'processing' WHERE order_id = $order_id");

    } elseif ($action === 'arrive_vendor') {
        // Step 1: Rider arrives at market
        $new_status = 'at_vendor';
        $sql = "UPDATE delivery SET delivery_status = 'at_vendor' WHERE order_id = ? AND rider_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $order_id, $rider_id);
        $stmt->execute();

    } elseif ($action === 'confirm_pickup') {
        // Step 2: Rider has the items
        $new_status = 'picked_up';
        $sql = "UPDATE delivery SET delivery_status = 'picked_up' WHERE order_id = ? AND rider_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $order_id, $rider_id);
        $stmt->execute();
        
        // Update main order status
        $conn->query("UPDATE `order` SET order_status = 'on_delivery' WHERE order_id = $order_id");

    } elseif ($action === 'complete') {
        // Step 3: Rider delivers to customer
        $new_status = 'delivered';
        
        // Update Delivery
        $sql = "UPDATE delivery SET delivery_status = 'delivered', delivery_time = NOW() WHERE order_id = ? AND rider_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $order_id, $rider_id);
        $stmt->execute();
        
        // Update Main Order
        $conn->query("UPDATE `order` SET order_status = 'completed', completed_at = NOW() WHERE order_id = $order_id");
    }

    echo json_encode(['success' => true, 'status' => $new_status]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>