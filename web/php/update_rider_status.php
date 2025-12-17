<?php
// ==========================================
// FILE 7: php/update_rider_status.php
// ==========================================
?>
<?php
session_start();
header('Content-Type: application/json');

require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'rider') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rider_id = $_SESSION['user_id'];
    $status = $_POST['status'] ?? 'no'; // 'yes' or 'no'
    
    $sql = "UPDATE rider SET availability_status = ? WHERE rider_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $status, $rider_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Status updated',
            'status' => $status
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed']);
    }
    
    $stmt->close();
}
$conn->close();
?>