<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// php/login.php
// 1. Set cookie path to root '/' BEFORE starting session
session_set_cookie_params(0, '/');
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json; charset=utf-8');

require_once 'db_connect.php';

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please enter both email and password.']);
        exit;
    }
    
    // User tables and their specific dashboard paths
    $userTypes = [
        'customer' => ['table' => 'customer', 'id' => 'customer_id', 'redirect' => 'customer/customer_dash.php'],
        'vendor'   => ['table' => 'vendor',   'id' => 'vendor_id',   'redirect' => 'vendor/vdashboard.php'],
        'rider'    => ['table' => 'rider',    'id' => 'rider_id',    'redirect' => 'rider/r_dash.php'],
        'admin'    => ['table' => 'admin',    'id' => 'admin_id',    'redirect' => 'admin/admin_dash.php'] 
    ];
    
    $foundUser = null;
    $foundType = null;

    // Check each table for the email
    foreach ($userTypes as $type => $config) {
        $table = $config['table'];
        $sql = "SELECT * FROM $table WHERE email = ? LIMIT 1"; 
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $foundUser = $user;
                $foundType = $type;
                $stmt->close();
                break; 
            }
        }
        $stmt->close();
    }
    
    if ($foundUser) {
        // Set Session Variables
        $_SESSION['user_id'] = $foundUser[$userTypes[$foundType]['id']];
        $_SESSION['user_type'] = $foundType;
        $_SESSION['email'] = $foundUser['email'];
        $_SESSION['first_name'] = $foundUser['first_name'] ?? 'User';
        $_SESSION['last_name'] = $foundUser['last_name'] ?? '';

        if ($foundType === 'admin') $_SESSION['admin_logged_in'] = true;

        // Redirect to the dashboard defined in $userTypes array
        echo json_encode([
            'success' => true,
            'message' => 'Login successful!',
            'redirect' => $userTypes[$foundType]['redirect'],
            'user_type' => $foundType
        ]);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
$conn->close();
?>