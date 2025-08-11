<?php
// midtrans_notification.php - Handle Midtrans payment notifications
header('Content-Type: application/json');
require_once 'config.php';
require_once 'midtrans_config.php';

// Initialize Midtrans
MidtransConfig::init();

try {
    // Get notification from Midtrans
    $notif = new \Midtrans\Notification();
    
    $transaction = $notif->transaction_status;
    $type = $notif->payment_type;
    $orderId = $notif->order_id;
    $fraud = $notif->fraud_status;
    
    error_log("Midtrans notification: Order ID: $orderId, Status: $transaction, Type: $type");
    
    // Find order in database
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception("Order not found: $orderId");
    }
    
    $orderStatus = '';
    $paymentStatus = '';
    $trackingMessage = '';
    
    if ($transaction == 'capture') {
        // For credit card transaction, we need to check whether transaction is challenge by FDS or not
        if ($type == 'credit_card') {
            if ($fraud == 'challenge') {
                $orderStatus = 'pending_payment';
                $paymentStatus = 'challenge';
                $trackingMessage = 'Payment is being reviewed for security';
            } else {
                $orderStatus = 'confirmed';
                $paymentStatus = 'paid';
                $trackingMessage = 'Payment successful, order confirmed';
            }
        }
    } else if ($transaction == 'settlement') {
        $orderStatus = 'confirmed';
        $paymentStatus = 'paid';
        $trackingMessage = 'Payment successful, order confirmed';
    } else if ($transaction == 'pending') {
        $orderStatus = 'pending_payment';
        $paymentStatus = 'pending';
        $trackingMessage = 'Waiting for payment';
    } else if ($transaction == 'deny') {
        $orderStatus = 'cancelled';
        $paymentStatus = 'failed';
        $trackingMessage = 'Payment denied';
    } else if ($transaction == 'expire') {
        $orderStatus = 'cancelled';
        $paymentStatus = 'expired';
        $trackingMessage = 'Payment expired';
    } else if ($transaction == 'cancel') {
        $orderStatus = 'cancelled';
        $paymentStatus = 'cancelled';
        $trackingMessage = 'Payment cancelled';
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Update order status
    $stmt = $pdo->prepare("
        UPDATE orders 
        SET payment_status = ?, order_status = ?, payment_method = ?, updated_at = NOW() 
        WHERE order_id = ?
    ");
    $stmt->execute([$paymentStatus, $orderStatus, $type, $orderId]);
    
    // Add tracking record
    $stmt = $pdo->prepare("
        INSERT INTO order_tracking (order_id, status, message, created_at) 
        VALUES ((SELECT id FROM orders WHERE order_id = ?), ?, ?, NOW())
    ");
    $stmt->execute([$orderId, $orderStatus, $trackingMessage]);
    
    // If payment successful, send notification to customer
    if ($paymentStatus == 'paid') {
        // Update delivery status if exists
        $stmt = $pdo->prepare("
            UPDATE deliveries 
            SET status = 'confirmed' 
            WHERE order_id = (SELECT id FROM orders WHERE order_id = ?)
        ");
        $stmt->execute([$orderId]);
        
        // You can add email/SMS notification here
        // sendOrderConfirmationEmail($order);
        // sendSMSNotification($order);
    }
    
    // Commit transaction
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Notification processed successfully'
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    error_log("Midtrans notification error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>