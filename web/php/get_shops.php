<?php
// php/get_shops.php - FIXED: Returns profile_image & no blocking "is_open" check
session_start();
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once 'db_connect.php';

try {
    // FIXED: 
    // 1. Added 'profile_image' to SELECT list
    // 2. Commented out "AND is_open = 'yes'" to ensure shops load even if status isn't set
    
    $sql = "SELECT vendor_id, stall_name, market_section, business_name, profile_image
            FROM vendor 
            WHERE status IN ('active', 'approved') 
            -- AND is_open = 'yes' 
            ORDER BY stall_name ASC";
            
    $result = $conn->query($sql);
    
    $shops = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Use stall_name if available, otherwise business_name
            $display_name = !empty($row['stall_name']) ? $row['stall_name'] : $row['business_name'];
            
            $shops[] = [
                'id' => (int)$row['vendor_id'],
                'name' => $display_name,
                'section' => $row['market_section'] ?? 'General Merchandise',
                'image' => $row['profile_image'] // Pass image path to frontend
            ];
        }
    }
    
    echo json_encode(['success' => true, 'shops' => $shops]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>