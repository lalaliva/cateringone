<?php
// payment.php - Payment Integration
require_once 'config.php';

// Add payment_transactions table
/*
CREATE TABLE payment_transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    payment_method ENUM('cash', 'credit_card', 'debit_card', 'e_wallet', 'bank_transfer') NOT NULL,
    payment_gateway VARCHAR(50), -- midtrans, xendit, etc
    transaction_id VARCHAR(255),
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'success', 'failed', 'cancelled') DEFAULT 'pending',
    gateway_response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);
*/

class PaymentGateway {
    private $config;
    
    public function __construct() {
        $this->config = [
            'midtrans' => [
                'server_key' => 'YOUR_MIDTRANS_SERVER_KEY',
                'client_key' => 'YOUR_MIDTRANS_CLIENT_KEY',
                'is_production' => false
            ],
            'xendit' => [
                'secret_key' => 'YOUR_XENDIT_SECRET_KEY',
                'public_key' => 'YOUR_XENDIT_PUBLIC_KEY'
            ]
        ];
    }
    
    public function createPayment($order_data, $payment_method = 'midtrans') {
        switch($payment_method) {
            case 'midtrans':
                return $this->createMidtransPayment($order_data);
            case 'xendit':
                return $this->createXenditPayment($order_data);
            default:
                throw new Exception('Unsupported payment gateway');
        }
    }
    
    private function createMidtransPayment($order_data) {
        $params = [
            'transaction_details' => [
                'order_id' => $order_data['order_code'],
                'gross_amount' => (int)$order_data['total_amount']
            ],
            'customer_details' => [
                'first_name' => $order_data['customer_name'],
                'phone' => $order_data['customer_phone'],
                'address' => $order_data['customer_address']
            ],
            'item_details' => $this->formatItemsForMidtrans($order_data['items'])
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.sandbox.midtrans.com/v2/charge');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->config['midtrans']['server_key'] . ':')
        ]);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    private function formatItemsForMidtrans($items) {
        $formatted = [];
        foreach($items as $item) {
            $formatted[] = [
                'id' => $item['product_id'],
                'price' => (int)$item['price'],
                'quantity' => (int)$item['quantity'],
                'name' => $item['product_name']
            ];
        }
        return $formatted;
    }
    
    public function verifyPayment($transaction_id, $gateway = 'midtrans') {
        // Verify payment status with gateway
        switch($gateway) {
            case 'midtrans':
                return $this->verifyMidtransPayment($transaction_id);
            default:
                return false;
        }
    }
    
    private function verifyMidtransPayment($transaction_id) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.sandbox.midtrans.com/v2/{$transaction_id}/status");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($this->config['midtrans']['server_key'] . ':')
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
}

// Payment callback handler
function handlePaymentCallback() {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if(isset($data['order_id']) && isset($data['transaction_status'])) {
        global $pdo;
        
        // Update payment status
        $stmt = $pdo->prepare("
            UPDATE payment_transactions 
            SET status = ?, gateway_response = ? 
            WHERE transaction_id = ?
        ");
        
        $payment_status = mapGatewayStatus($data['transaction_status']);
        $stmt->execute([$payment_status, $json, $data['transaction_id']]);
        
        // Update order status if payment successful
        if($payment_status === 'success') {
            $stmt_order = $pdo->prepare("
                UPDATE orders 
                SET status = 'confirmed' 
                WHERE order_code = ?
            ");
            $stmt_order->execute([$data['order_id']]);
        }
    }
}

function mapGatewayStatus($gateway_status) {
    $status_map = [
        'capture' => 'success',
        'settlement' => 'success',
        'pending' => 'pending',
        'deny' => 'failed',
        'cancel' => 'cancelled',
        'expire' => 'failed'
    ];
    
    return isset($status_map[$gateway_status]) ? $status_map[$gateway_status] : 'pending';
}
?>