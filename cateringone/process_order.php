<?php
// process_order.php - Handle order submissions with Midtrans integration
header('Content-Type: application/json');
require_once 'config.php';
require_once 'auth.php';
require_once 'midtrans_config.php';

// Initialize Midtrans
MidtransConfig::init();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get JSON input
    $input = file_get_contents('php://input');
    $orderData = json_decode($input, true);
    
    if (!$orderData) {
        throw new Exception('Invalid order data');
    }
    
    // Validate required fields
    $requiredFields = ['items', 'customer', 'subtotal', 'total'];
    foreach ($requiredFields as $field) {
        if (!isset($orderData[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }
    
    // Validate customer data
    $customer = $orderData['customer'];
    if (empty($customer['name']) || empty($customer['phone']) || empty($customer['address'])) {
        throw new Exception('Customer information is incomplete');
    }
    
    // Validate items
    if (empty($orderData['items']) || !is_array($orderData['items'])) {
        throw new Exception('Order must contain at least one item');
    }
    
    // Start database transaction
    $pdo->beginTransaction();
    
    // Generate unique order ID
    $orderId = MidtransConfig::generateOrderId();
    
    // Insert order with pending_payment status
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_id,
            customer_name, 
            customer_phone, 
            customer_address, 
            customer_email,
            notes, 
            subtotal_amount,
            delivery_fee,
            total_amount, 
            payment_status,
            order_status, 
            created_at,
            estimated_delivery
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending_payment', NOW(), DATE_ADD(NOW(), INTERVAL 45 MINUTE))
    ");
    
    // Get user email if logged in
    $currentUser = getCurrentUser();
    $customerEmail = $currentUser['email'] ?? ($customer['email'] ?? 'customer@example.com');
    
    $stmt->execute([
        $orderId,
        $customer['name'],
        $customer['phone'],
        $customer['address'],
        $customerEmail,
        $orderData['notes'] ?? null,
        $orderData['subtotal'],
        $orderData['deliveryFee'] ?? 0,
        $orderData['total']
    ]);
    
    $dbOrderId = $pdo->lastInsertId();
    
    // Validate and insert order items
    foreach ($orderData['items'] as $item) {
        if (!isset($item['id']) || !isset($item['quantity']) || !isset($item['price'])) {
            throw new Exception('Invalid item data');
        }
        
        // Check if product exists
        $checkStmt = $pdo->prepare("SELECT id FROM menu_items WHERE id = ? AND is_available = 1");
        $checkStmt->execute([$item['id']]);
        
        if (!$checkStmt->fetch()) {
            throw new Exception("Product with ID {$item['id']} not found or unavailable");
        }
        
        // Insert order item
        $itemStmt = $pdo->prepare("
            INSERT INTO order_items (order_id, menu_item_id, quantity, price) 
            VALUES (?, ?, ?, ?)
        ");
        
        $itemStmt->execute([
            $dbOrderId,
            $item['id'],
            $item['quantity'],
            $item['price']
        ]);
    }
    
    // Insert delivery record if delivery fee exists
    if (isset($orderData['deliveryFee']) && $orderData['deliveryFee'] > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO deliveries (order_id, delivery_fee, status, created_at) 
            VALUES (?, ?, 'pending', NOW())
        ");
        $stmt->execute([$dbOrderId, $orderData['deliveryFee']]);
    }
    
    // Add initial order tracking
    $stmt = $pdo->prepare("
        INSERT INTO order_tracking (order_id, status, message, created_at) 
        VALUES (?, 'pending_payment', 'Order created, waiting for payment', NOW())
    ");
    $stmt->execute([$dbOrderId]);
    
    // Prepare Midtrans transaction
    $customerDetails = [
        'name' => $customer['name'],
        'email' => $customerEmail,
        'phone' => $customer['phone'],
        'address' => $customer['address']
    ];
    
    $transactionDetails = [
        'order_id' => $orderId,
        'gross_amount' => (int)$orderData['total']
    ];
    
    $itemDetails = MidtransConfig::formatItemDetails(
        $orderData['items'], 
        $orderData['deliveryFee'] ?? 0
    );
    
    $customerDetailsFormatted = MidtransConfig::formatCustomerDetails($customerDetails);
    
    // Create Snap transaction
    $snapParams = [
        'transaction_details' => $transactionDetails,
        'customer_details' => $customerDetailsFormatted,
        'item_details' => $itemDetails,
        'callbacks' => [
            'finish' => APP_URL . '/payment_success.php?order_id=' . $orderId,
            'unfinish' => APP_URL . '/payment_pending.php?order_id=' . $orderId,
            'error' => APP_URL . '/payment_error.php?order_id=' . $orderId
        ],
        'custom_expiry' => [
            'order_time' => date('Y-m-d H:i:s O'),
            'expiry_duration' => 60, // 60 minutes
            'unit' => 'minute'
        ]
    ];
    
    // Get Snap token
    $snapToken = \Midtrans\Snap::getSnapToken($snapParams);
    
    // Store snap token in database
    $stmt = $pdo->prepare("UPDATE orders SET snap_token = ? WHERE id = ?");
    $stmt->execute([$snapToken, $dbOrderId]);
    
    // Commit transaction
    $pdo->commit();
    
    // Calculate estimated delivery time
    $estimatedTime = '30-45 minutes';
    if (isset($customer['area']) && !empty($customer['area'])) {
        try {
            $stmt = $pdo->prepare("SELECT estimated_time_min, estimated_time_max FROM delivery_areas WHERE id = ?");
            $stmt->execute([$customer['area']]);
            $area = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($area) {
                $estimatedTime = $area['estimated_time_min'] . '-' . $area['estimated_time_max'] . ' minutes';
            }
        } catch (Exception $e) {
            error_log("Area lookup failed: " . $e->getMessage());
        }
    }
    
    // Return success response with Snap token
    echo json_encode([
        'success' => true,
        'message' => 'Order created successfully',
        'orderId' => $orderId,
        'dbOrderId' => $dbOrderId,
        'snapToken' => $snapToken,
        'estimatedTime' => $estimatedTime,
        'total' => formatRupiah($orderData['total'])
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    error_log("Order processing error: " . $e->getMessage());
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>