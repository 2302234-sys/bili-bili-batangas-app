<?php
// approve_application.php - FULLY CORRECTED
session_start();
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

ob_start(); // Start output buffering

try {
    // ENSURE db_connect.php runs and connects without crashing
    require_once 'db_connect.php';

    if ($conn->connect_error) {
        throw new Exception('Database connection failed.');
    }

    // Basic session/admin check (RECOMMENDED)
    if (!isset($_SESSION['admin_logged_in'])) {
         throw new Exception('Admin not logged in.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['type']) && isset($_POST['action'])) {
        $id = (int)$_POST['id'];
        $type = $_POST['type']; // 'vendor' or 'rider'
        $action = $_POST['action']; // 'approve' or 'reject'
        
        $table = ($type === 'vendor') ? 'vendor' : 'rider';
        $idColumn = ($type === 'vendor') ? 'vendor_id' : 'rider_id';
        
        // Set status based on action
        $newStatus = ($action === 'approve') ? 'active' : 'rejected';
        
        $sql = "UPDATE $table SET status = ? WHERE $idColumn = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception('Failed to prepare statement: ' . $conn->error);
        }
        
        $stmt->bind_param('si', $newStatus, $id);
        
        if ($stmt->execute()) {
            ob_clean(); // Clean buffer before output
            echo json_encode([
                'success' => true, 
                'message' => ucfirst($type) . ' ' . $action . 'd successfully'
            ]);
        } else {
            throw new Exception('Failed to update status: ' . $stmt->error);
        }
        
        $stmt->close();
    } else {
        throw new Exception('Invalid request parameters');
    }

} catch (Exception $e) {
    ob_clean(); // Clean buffer for error
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>