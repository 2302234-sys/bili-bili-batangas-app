<?php
// php/update_user_status.php - Update user status from dropdown
session_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

try {
    require_once 'db_connect.php';

    if (!isset($_SESSION['admin_logged_in'])) {
        throw new Exception('Not authorized');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $id = (int)($_POST['id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $status = $_POST['status'] ?? '';

    if (!$id || !$type || !$status) {
        throw new Exception('Missing parameters');
    }

    $allowedStatuses = ['pending', 'approved', 'rejected', 'active'];
    if (!in_array($status, $allowedStatuses)) {
        throw new Exception('Invalid status');
    }

    $table = ($type === 'vendor') ? 'vendor' : 'rider';
    $idColumn = ($type === 'vendor') ? 'vendor_id' : 'rider_id';

    $sql = "UPDATE $table SET status = ? WHERE $idColumn = ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception('Database error');
    }

    $stmt->bind_param('si', $status, $id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully'
        ]);
    } else {
        throw new Exception('Update failed');
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>