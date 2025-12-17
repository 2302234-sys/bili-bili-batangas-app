<?php
// php/register.php
session_set_cookie_params(0, '/');
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json; charset=utf-8');
ob_start();

try {
    require_once 'db_connect.php'; 

    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception('Invalid request method');
    }

    // Get and sanitize input
    $userType = $conn->real_escape_string($_POST['userType'] ?? '');
    $firstName = trim($_POST['firstName'] ?? '');
    $lastName = trim($_POST['lastName'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $address = trim($_POST['address'] ?? '');
    
    // CRITICAL FIX: Define vendor/rider specific fields
    $storeName = 'Pending Shop';
    $vehicleType = 'Motorcycle';

    // Validation
    if (empty($userType) || empty($firstName) || empty($lastName) || empty($phone) || empty($email) || empty($password) || empty($address)) { 
        throw new Exception('Please fill all required fields.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format.');
    }

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    if ($hashedPassword === false) {
        throw new Exception('Password hashing failed.');
    }
    
    $sql = "";
    $stmt = null;
    $successMessage = "";
    $redirectUrl = "";
    
    switch ($userType) {
        case 'customer':
            $sql = "INSERT INTO customer (first_name, last_name, email, phone, password, address) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssss", $firstName, $lastName, $email, $phone, $hashedPassword, $address);
            $successMessage = 'Registration successful! You are now logged in.';
            $redirectUrl = 'customer/customer_dash.php';
            break;

        case 'vendor':
            // Insert into stall_name instead of business_name/vendor_name
            $sql = "INSERT INTO vendor (first_name, last_name, email, phone, password, address, stall_name, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";

$stmt = $conn->prepare($sql);
// Removed 2 variables from bind_param
$stmt->bind_param("sssssss", $firstName, $lastName, $email, $phone, $hashedPassword, $address, $storeName);
            $successMessage = 'Step 1 complete! Please complete your vendor application.';
            $redirectUrl = 'vendor/v_regis.html';
            break;

        case 'rider':
            $sql = "INSERT INTO rider (name, email, phone, password, address, vehicle_type, status) 
                    VALUES (?, ?, ?, ?, ?, ?, 'pending')";
            $stmt = $conn->prepare($sql);
            $fullName = $firstName . ' ' . $lastName;
            $stmt->bind_param("ssssss", $fullName, $email, $phone, $hashedPassword, $address, $vehicleType);
            $successMessage = 'Step 1 complete! Please complete your rider application.';
            $redirectUrl = 'rider/r_regis.html';
            break;
            
        default:
            throw new Exception('Invalid user type selected.');
    }

    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . $conn->error);
    }

    if ($stmt->execute()) {
        $insertedId = $conn->insert_id;
        
        // Create session
        $_SESSION['user_id'] = $insertedId;
        $_SESSION['user_type'] = $userType;
        $_SESSION['email'] = $email;
        $_SESSION['first_name'] = $firstName;
        $_SESSION['last_name'] = $lastName;

        ob_clean();
        echo json_encode([
            'success' => true,
            'message' => $successMessage,
            'redirect' => $redirectUrl,
            'user_id' => $insertedId
        ]);
    } else {
        if ($stmt->errno === 1062) {
            throw new Exception('This email is already registered.');
        } else {
            throw new Exception('Registration failed: ' . $stmt->error);
        }
    }

    $stmt->close();

} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>