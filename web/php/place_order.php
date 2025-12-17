<?php
// php/place_order.php - UPDATED with Shipping Fee Logic
session_start();
header('Content-Type: application/json');

try {
    require_once 'db_connect.php';

    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
        throw new Exception('Unauthorized. Please login.');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $customer_id = $_SESSION['user_id'];
    
    $rawCartItems = $_POST['cartItems'] ?? '[]';
    $cartItems = json_decode($rawCartItems, true);
    
    $shippingAddress = trim($_POST['shippingAddress'] ?? '');
    $customerName = trim($_POST['customerName'] ?? '');
    $customerPhone = trim($_POST['customerPhone'] ?? '');
    $paymentMethod = trim($_POST['paymentMethod'] ?? 'Cash on Delivery');
    $fulfillmentType = trim($_POST['fulfillmentType'] ?? 'delivery');
    
    // NEW FIELDS
    $shippingFee = floatval($_POST['shippingFee'] ?? 0);
    $distance = floatval($_POST['distance'] ?? 0);

    if (empty($cartItems)) throw new Exception('Cart is empty');
    if (empty($shippingAddress)) throw new Exception('Address required');

    $conn->begin_transaction();
    
    try {
        $subTotal = 0;
        $orderItems = [];
        
        // 1. Calculate Subtotal & Validate Stock
        foreach ($cartItems as $item) {
            $product_id = (int)$item['productId'];
            $quantity = (int)$item['quantity'];
            
            $sql = "SELECT product_name, price, current_stock, vendor_id FROM product WHERE product_id = ? FOR UPDATE";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) throw new Exception('Product not found: ' . $product_id);
            $product = $result->fetch_assoc();
            
            if ($product['current_stock'] < $quantity) throw new Exception('Insufficient stock: ' . $product['product_name']);
            
            $itemTotal = $product['price'] * $quantity;
            $subTotal += $itemTotal;
            
            $orderItems[] = [
                'id' => $product_id,
                'name' => $product['product_name'],
                'vendor' => $product['vendor_id'],
                'qty' => $quantity,
                'price' => $product['price']
            ];
            $stmt->close();
        }
        
        // 2. Calculate Grand Total (Items + Shipping)
        // Note: For Pickup, shipping should be 0 (Handled in frontend, but good to force here)
        if ($fulfillmentType === 'pickup') {
            $shippingFee = 0;
        }
        $grandTotal = $subTotal + $shippingFee;

        // 3. Insert Order
        $sql = "INSERT INTO `order` (customer_id, total_amount, order_status, shipping_address, fulfillment_type, customer_name, customer_phone, payment_method) 
                VALUES (?, ?, 'pending', ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('idsssss', $customer_id, $grandTotal, $shippingAddress, $fulfillmentType, $customerName, $customerPhone, $paymentMethod);
        
        if (!$stmt->execute()) throw new Exception('Failed to create order');
        $order_id = $conn->insert_id;
        $stmt->close();
        
        // 4. Insert Items
        foreach ($orderItems as $item) {
            $sql = "INSERT INTO order_item (order_id, product_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iisid', $order_id, $item['id'], $item['name'], $item['qty'], $item['price']);
            $stmt->execute();
            $stmt->close();
            
            // Deduct Stock
            $conn->query("UPDATE product SET current_stock = current_stock - {$item['qty']} WHERE product_id = {$item['id']}");
        }

        // 5. Create Initial Delivery Record (To store the fee info for Riders)
        // We assign a NULL rider initially.
        if ($fulfillmentType === 'delivery') {
            // Pick the first vendor ID from items for reference (Multi-vendor logic might need adjustment later)
            $firstVendorId = $orderItems[0]['vendor'];
            
            $sql = "INSERT INTO delivery (order_id, customer_id, vendor_id, delivery_fee, delivery_status) VALUES (?, ?, ?, ?, 'pending')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iiid', $order_id, $customer_id, $firstVendorId, $shippingFee);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Order placed successfully!']);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
$conn->close();
?>