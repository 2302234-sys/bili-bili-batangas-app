<?php
// php/update_profile.php - UPDATED: Handles Image Upload & Profile Updates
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
    // 1. Handle Text Fields
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $password = $_POST['new_password'] ?? '';
    
    // Name fields
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $fullName = $_POST['full_name'] ?? ''; // For riders

    if (empty($phone) || empty($address)) {
        throw new Exception("Phone and Address are required.");
    }

    // 2. Handle Image Upload (The New Feature)
    $imagePath = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/profiles/'; 
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $file = $_FILES['profile_image'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowed)) {
            throw new Exception("Invalid image format. Use JPG, PNG, or WEBP.");
        }
        
        if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            throw new Exception("Image size too large (Max 5MB).");
        }

        // Generate unique name: type_id_timestamp.ext
        $newFileName = "{$user_type}_{$user_id}_" . time() . ".{$ext}";
        
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
            $imagePath = "uploads/profiles/" . $newFileName; // Path to save in DB
        } else {
            throw new Exception("Failed to save image file.");
        }
    }

    // 3. Build Dynamic Query
    $sql = "";
    $types = "";
    $params = [];

    if ($user_type === 'customer' || $user_type === 'vendor') {
        $sql = "UPDATE $user_type SET phone=?, address=?, first_name=?, last_name=?";
        $types = "ssss";
        array_push($params, $phone, $address, $firstName, $lastName);
    } elseif ($user_type === 'rider') {
        $sql = "UPDATE rider SET phone=?, address=?, name=?";
        $types = "sss";
        array_push($params, $phone, $address, $fullName);
    }

    // Append Password if provided
    if (!empty($password)) {
        $sql .= ", password=?";
        $types .= "s";
        $params[] = password_hash($password, PASSWORD_DEFAULT);
    }

    // Append Image if uploaded
    if ($imagePath) {
        $sql .= ", profile_image=?";
        $types .= "s";
        $params[] = $imagePath;
    }

    // Finalize Query with WHERE clause
    $id_col = $user_type . '_id';
    $sql .= " WHERE $id_col=?";
    $types .= "i";
    $params[] = $user_id;

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        // Update Session for immediate feedback
        if ($user_type !== 'rider') {
            $_SESSION['first_name'] = $firstName;
            $_SESSION['last_name'] = $lastName;
        }
        
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully', 'image' => $imagePath]);
    } else {
        throw new Exception("Database update failed: " . $stmt->error);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>