<?php
// check_order_status.php - Check order and payment status
require_once 'config.php';
require_once 'midtrans_config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $orderId = $input['order_id'] ?? '';
    
    if (empty($orderId)) {
        throw new Exception('Order ID is required');
    }
    
    // Initialize Midtrans
    MidtransConfig::init();
    
    // Get order from database
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    // Check transaction status from Midtrans
    try {
        $status = \Midtrans\Transaction::status($orderId);
        
        // Update order status based on Midtrans response
        $transactionStatus = $status->transaction_status;
        $paymentType = $status->payment_type;
        $fraudStatus = $status->fraud_status ?? '';
        
        $orderStatus = '';
        $paymentStatus = '';
        
        if ($transactionStatus == 'capture') {
            if ($paymentType == 'credit_card') {
                if ($fraudStatus == 'challenge') {
                    $orderStatus = 'pending_payment';
                    $paymentStatus = 'challenge';
                } else {
                    $orderStatus = 'confirmed';
                    $paymentStatus = 'paid';
                }
            }
        } else if ($transactionStatus == 'settlement') {
            $orderStatus = 'confirmed';
            $paymentStatus = 'paid';
        } else if ($transactionStatus == 'pending') {
            $orderStatus = 'pending_payment';
            $paymentStatus = 'pending';
        } else if ($transactionStatus == 'deny') {
            $orderStatus = 'cancelled';
            $paymentStatus = 'failed';
        } else if ($transactionStatus == 'expire') {
            $orderStatus = 'cancelled';
            $paymentStatus = 'expired';
        } else if ($transactionStatus == 'cancel') {
            $orderStatus = 'cancelled';
            $paymentStatus = 'cancelled';
        }
        
        // Update database if status changed
        if ($paymentStatus !== $order['payment_status'] || $orderStatus !== $order['order_status']) {
            $stmt = $pdo->prepare("
                UPDATE orders 
                SET payment_status = ?, order_status = ?, payment_method = ?, updated_at = NOW() 
                WHERE order_id = ?
            ");
            $stmt->execute([$paymentStatus, $orderStatus, $paymentType, $orderId]);
            
            // Add tracking record
            $trackingMessage = match($paymentStatus) {
                'paid' => 'Payment successful, order confirmed',
                'pending' => 'Waiting for payment',
                'failed' => 'Payment failed',
                'expired' => 'Payment expired',
                'cancelled' => 'Payment cancelled',
                'challenge' => 'Payment under review',
                default => 'Payment status updated'
            };
            
            $stmt = $pdo->prepare("
                INSERT INTO order_tracking (order_id, status, message, created_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$order['id'], $orderStatus, $trackingMessage]);
        }
        
        // Get latest tracking info
        $stmt = $pdo->prepare("
            SELECT * FROM order_tracking 
            WHERE order_id = ? 
            ORDER BY created_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$order['id']]);
        $trackingHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'order' => [
                'order_id' => $orderId,
                'payment_status' => $paymentStatus,
                'order_status' => $orderStatus,
                'payment_method' => $paymentType,
                'total_amount' => $order['total_amount'],
                'created_at' => $order['created_at'],
                'estimated_delivery' => $order['estimated_delivery']
            ],
            'tracking' => $trackingHistory,
            'midtrans_status' => [
                'transaction_status' => $transactionStatus,
                'payment_type' => $paymentType,
                'gross_amount' => $status->gross_amount,
                'transaction_time' => $status->transaction_time
            ]
        ]);
        
    } catch (\Exception $e) {
        // If Midtrans API fails, return database status
        echo json_encode([
            'success' => true,
            'order' => [
                'order_id' => $orderId,
                'payment_status' => $order['payment_status'],
                'order_status' => $order['order_status'],
                'payment_method' => $order['payment_method'],
                'total_amount' => $order['total_amount'],
                'created_at' => $order['created_at']
            ],
            'note' => 'Status from database (Midtrans API unavailable)'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Order status check error: " . $e->getMessage());
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>