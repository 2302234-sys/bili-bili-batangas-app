<?php
// php/submit_rating.php - FIXED: Calculates true average from reviews table
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$customer_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'];
$rider_rating = (int)$_POST['rider_rating'];
$shop_rating = (int)$_POST['shop_rating'];
$product_rating = (int)$_POST['product_rating'];
$feedback = $_POST['feedback'];

try {
    // 1. Check if already rated
    $check = $conn->query("SELECT review_id FROM order_reviews WHERE order_id = $order_id");
    if ($check->num_rows > 0) {
        throw new Exception("You have already rated this order.");
    }

    // 2. Insert Review
    $stmt = $conn->prepare("INSERT INTO order_reviews (order_id, customer_id, rider_rating, shop_rating, product_rating, feedback) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiiis", $order_id, $customer_id, $rider_rating, $shop_rating, $product_rating, $feedback);
    
    if ($stmt->execute()) {
        
        // 3. Update Rider's Average Rating Correctly
        // Get rider_id from delivery table
        $rider_query = $conn->query("SELECT rider_id FROM delivery WHERE order_id = $order_id");
        if ($rider_query->num_rows > 0) {
            $rider_id = $rider_query->fetch_assoc()['rider_id'];
            
            // Calculate REAL average from all previous reviews
            $avg_query = $conn->query("
                SELECT AVG(r.rider_rating) as new_avg 
                FROM order_reviews r 
                JOIN delivery d ON r.order_id = d.order_id 
                WHERE d.rider_id = $rider_id
            ");
            
            if ($avg_query && $avg_row = $avg_query->fetch_assoc()) {
                $new_avg = $avg_row['new_avg'];
                // Update rider table with correct average
                $conn->query("UPDATE rider SET rating = $new_avg WHERE rider_id = $rider_id");
            }
        }

        echo json_encode(['success' => true, 'message' => 'Thank you for your feedback!']);
    } else {
        throw new Exception("Database error");
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>