<?php
// php/get_current_user.php - UPDATED: Fetches profile_image
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

try {
    $table = '';
    $id_col = '';

    // Determine table based on user type
    if ($user_type === 'customer') {
        $table = 'customer';
        $id_col = 'customer_id';
    } elseif ($user_type === 'vendor') {
        $table = 'vendor';
        $id_col = 'vendor_id';
    } elseif ($user_type === 'rider') {
        $table = 'rider';
        $id_col = 'rider_id';
    } else {
        throw new Exception("Invalid user type");
    }

    // Fetch all columns (including profile_image)
    $sql = "SELECT * FROM $table WHERE $id_col = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        // Remove password from response for security
        unset($user['password']);
        
        // Return user data including profile_image
        echo json_encode(['success' => true, 'user' => $user, 'type' => $user_type]);
    } else {
        throw new Exception("User not found");
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>