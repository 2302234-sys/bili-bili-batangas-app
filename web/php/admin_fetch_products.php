<?php
// admin_fetch_products.php - Fetches a list of all products for the Admin Dashboard
session_start();
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

ob_start(); 

try {
    require_once 'db_connect.php'; 

    if ($conn->connect_error) {
        throw new Exception('Database connection failed.');
    }

    // Basic session/admin check (REQUIRED)
    if (!isset($_SESSION['admin_logged_in'])) {
         throw new Exception('Admin not logged in.');
    }

    // Query to fetch all products along with the vendor's business name and status
    $sql = "
        SELECT 
            p.product_id,
            p.product_name,
            p.description,
            p.category,
            p.price,
            p.current_stock,
            p.min_stock_alert,
            p.created_at,
            v.vendor_id,
            v.business_name AS vendor_name,
            v.status AS vendor_status
        FROM product p
        INNER JOIN vendor v ON p.vendor_id = v.vendor_id
        ORDER BY p.product_id DESC
    ";
    
    $result = $conn->query($sql);
    $products = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'id' => (int)$row['product_id'],
                'name' => $row['product_name'],
                'category' => $row['category'],
                'price' => (float)$row['price'],
                'stock' => (int)$row['current_stock'],
                'minAlert' => (int)$row['min_stock_alert'],
                'vendor_id' => (int)$row['vendor_id'],
                'vendor_name' => $row['vendor_name'],
                'vendor_status' => $row['vendor_status'],
                'date' => date('Y-m-d', strtotime($row['created_at']))
            ];
        }
    }

    $conn->close();

    ob_clean();
    echo json_encode(['success' => true, 'products' => $products]);

} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>