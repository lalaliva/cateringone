<?php
// tracking.php - Real-time Order Tracking
require_once 'config.php';

// Add to orders table:
/*
ALTER TABLE orders ADD COLUMN estimated_delivery TIME;
ALTER TABLE orders ADD COLUMN driver_name VARCHAR(255);
ALTER TABLE orders ADD COLUMN driver_phone VARCHAR(20);
ALTER TABLE orders ADD COLUMN tracking_notes TEXT;
*/

function updateOrderStatus($order_id, $status, $notes = '') {
    global $pdo;
    
    $status_times = [
        'confirmed' => '30-45 minutes',
        'preparing' => '15-30 minutes', 
        'on_delivery' => '10-20 minutes',
        'delivered' => 'Completed'
    ];
    
    $estimated = isset($status_times[$status]) ? $status_times[$status] : null;
    
    $stmt = $pdo->prepare("
        UPDATE orders 
        SET status = ?, tracking_notes = ?, estimated_delivery = ? 
        WHERE id = ?
    ");
    
    return $stmt->execute([$status, $notes, $estimated, $order_id]);
}

function getOrderTracking($order_code) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT o.*, 
               CASE 
                   WHEN o.status = 'pending' THEN 'Order received, waiting for confirmation'
                   WHEN o.status = 'confirmed' THEN 'Order confirmed, preparing your food'
                   WHEN o.status = 'preparing' THEN 'Kitchen is preparing your order'
                   WHEN o.status = 'on_delivery' THEN 'Driver is on the way to your location'
                   WHEN o.status = 'delivered' THEN 'Order delivered successfully'
                   WHEN o.status = 'cancelled' THEN 'Order has been cancelled'
               END as status_message
        FROM orders o 
        WHERE o.order_code = ?
    ");
    
    $stmt->execute([$order_code]);
    return $stmt->fetch();
}

// WebSocket or SSE for real-time updates
function sendOrderUpdate($order_code, $status) {
    // Implement real-time notification
    // Could use Firebase, Pusher, or WebSocket
}
?>