<?php
// delivery.php - Delivery Management System
require_once 'config.php';

// Add delivery tables
/*
CREATE TABLE delivery_zones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    zone_name VARCHAR(255) NOT NULL,
    area_coordinates TEXT, -- JSON polygon coordinates
    delivery_fee DECIMAL(8,2) NOT NULL,
    estimated_time INT NOT NULL, -- minutes
    is_active BOOLEAN DEFAULT TRUE
);

CREATE TABLE drivers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    vehicle_type ENUM('motorcycle', 'car', 'bicycle') NOT NULL,
    license_plate VARCHAR(20),
    is_available BOOLEAN DEFAULT TRUE,
    current_location_lat DECIMAL(10, 8),
    current_location_lng DECIMAL(11, 8),
    rating DECIMAL(3,2) DEFAULT 5.00,
    total_deliveries INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE deliveries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    driver_id INT,
    pickup_time TIMESTAMP NULL,
    delivery_time TIMESTAMP NULL,
    delivery_fee DECIMAL(8,2) NOT NULL,
    distance_km DECIMAL(5,2),
    delivery_notes TEXT,
    status ENUM('assigned', 'picked_up', 'on_way', 'delivered', 'failed') DEFAULT 'assigned',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE SET NULL
);
*/

class DeliverySystem {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function calculateDeliveryFee($customer_address) {
        // Simple implementation - in reality you'd use Google Maps API
        $coordinates = $this->geocodeAddress($customer_address);
        
        if (!$coordinates) {
            return ['fee' => 15000, 'time' => 30]; // Default
        }
        
        $zone = $this->findDeliveryZone($coordinates['lat'], $coordinates['lng']);
        
        return [
            'fee' => $zone ? $zone['delivery_fee'] : 15000,
            'time' => $zone ? $zone['estimated_time'] : 30,
            'zone' => $zone ? $zone['zone_name'] : 'Standard Zone'
        ];
    }
    
    private function geocodeAddress($address) {
        // Mock implementation - use Google Geocoding API in production
        return [
            'lat' => -6.2088 + (rand(-100, 100) / 1000), // Jakarta area
            'lng' => 106.8456 + (rand(-100, 100) / 1000)
        ];
    }
    
    private function findDeliveryZone($lat, $lng) {
        $stmt = $this->pdo->prepare("SELECT * FROM delivery_zones WHERE is_active = TRUE LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(); // Simplified - should check polygon contains point
    }
    
    public function assignDriver($order_id) {
        // Find available driver closest to restaurant
        $stmt = $this->pdo->prepare("
            SELECT * FROM drivers 
            WHERE is_available = TRUE 
            ORDER BY rating DESC, total_deliveries ASC 
            LIMIT 1
        ");
        $stmt->execute();
        $driver = $stmt->fetch();
        
        if (!$driver) {
            return false;
        }
        
        // Get order info
        $stmt_order = $this->pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt_order->execute([$order_id]);
        $order = $stmt_order->fetch();
        
        if (!$order) {
            return false;
        }
        
        // Calculate delivery fee
        $delivery_info = $this->calculateDeliveryFee($order['customer_address']);
        
        // Create delivery record
        $stmt_delivery = $this->pdo->prepare("
            INSERT INTO deliveries (order_id, driver_id, delivery_fee, distance_km) 
            VALUES (?, ?, ?, ?)
        ");
        
        $result = $stmt_delivery->execute([
            $order_id,
            $driver['id'],
            $delivery_info['fee'],
            rand(1, 10) // Mock distance
        ]);
        
        if ($result) {
            // Mark driver as busy
            $stmt_update = $this->pdo->prepare("UPDATE drivers SET is_available = FALSE WHERE id = ?");
            $stmt_update->execute([$driver['id']]);
            
            // Update order with driver info
            $stmt_order_update = $this->pdo->prepare("
                UPDATE orders 
                SET status = 'on_delivery', driver_name = ?, driver_phone = ? 
                WHERE id = ?
            ");
            $stmt_order_update->execute([$driver['name'], $driver['phone'], $order_id]);
            
            return [
                'driver' => $driver,
                'delivery_fee' => $delivery_info['fee'],
                'estimated_time' => $delivery_info['time']
            ];
        }
        
        return false;
    }
    
    public function updateDeliveryStatus($delivery_id, $status, $notes = '') {
        $stmt = $this->pdo->prepare("
            UPDATE deliveries 
            SET status = ?, delivery_notes = ?, 
                pickup_time = CASE WHEN status = 'picked_up' AND pickup_time IS NULL THEN NOW() ELSE pickup_time END,
                delivery_time = CASE WHEN status = 'delivered' AND delivery_time IS NULL THEN NOW() ELSE delivery_time END
            WHERE id = ?
        ");
        
        $result = $stmt->execute([$status, $notes, $delivery_id]);
        
        // If delivered, mark driver as available
        if ($result && $status === 'delivered') {
            $stmt_driver = $this->pdo->prepare("
                UPDATE drivers d
                JOIN deliveries del ON d.id = del.driver_id
                SET d.is_available = TRUE, d.total_deliveries = d.total_deliveries + 1
                WHERE del.id = ?
            ");
            $stmt_driver->execute([$delivery_id]);
        }
        
        return $result;
    }
    
    public function getDeliveryInfo($order_id) {
        $stmt = $this->pdo->prepare("
            SELECT d.*, dr.name as driver_name, dr.phone as driver_phone, dr.vehicle_type
            FROM deliveries d
            JOIN drivers dr ON d.driver_id = dr.id
            WHERE d.order_id = ?
        ");
        $stmt->execute([$order_id]);
        return $stmt->fetch();
    }
    
    public function getAvailableTimeSlots() {
        // Generate available delivery time slots
        $slots = [];
        $current_time = time();
        
        for ($i = 1; $i <= 24; $i++) { // Next 24 hours
            $slot_time = $current_time + ($i * 1800); // Every 30 minutes
            $slots[] = [
                'time' => date('H:i', $slot_time),
                'date' => date('Y-m-d', $slot_time),
                'label' => date('H:i', $slot_time) . ' - ' . date('H:i', $slot_time + 1800),
                'available' => rand(0, 1) // Mock availability
            ];
        }
        
        return $slots;
    }
}

// API endpoint for delivery tracking
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['track'])) {
    $order_code = sanitize($_GET['track']);
    
    $stmt = $pdo->prepare("
        SELECT o.*, d.status as delivery_status, d.pickup_time, d.delivery_time,
               dr.name as driver_name, dr.phone as driver_phone
        FROM orders o
        LEFT JOIN deliveries d ON o.id = d.order_id
        LEFT JOIN drivers dr ON d.driver_id = dr.id
        WHERE o.order_code = ?
    ");
    $stmt->execute([$order_code]);
    $tracking = $stmt->fetch();
    
    if ($tracking) {
        jsonResponse(['success' => true, 'data' => $tracking]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Order not found'], 404);
    }
}
?>