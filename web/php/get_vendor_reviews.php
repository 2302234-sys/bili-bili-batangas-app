<?php
// FILE: get_vendor_reviews.php
session_start();
require_once '../php/db_connect.php'; // Adjust this path if you moved the file!

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$vendor_id = $_SESSION['user_id'];

// SQL Updated for 'customer' table
$sql = "SELECT r.shop_rating, r.comment, r.created_at, c.first_name, c.last_name
        FROM order_reviews r
        JOIN `order` o ON r.order_id = o.order_id
        JOIN customer c ON o.customer_id = c.customer_id
        JOIN delivery d ON o.order_id = d.order_id
        WHERE d.vendor_id = ?
        ORDER BY r.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'SQL Error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$result = $stmt->get_result();

$reviews = [];
while ($row = $result->fetch_assoc()) {
    $reviews[] = [
        'rating' => $row['shop_rating'],
        'comment' => $row['comment'] ?? 'No comment provided.',
        'date' => date('M d, Y', strtotime($row['created_at'])),
        'customer' => $row['first_name'] . ' ' . substr($row['last_name'], 0, 1) . '.'
    ];
}

echo json_encode(['success' => true, 'reviews' => $reviews]);
?>