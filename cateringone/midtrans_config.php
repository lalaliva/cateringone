<?php
// midtrans_config.php - Konfigurasi Midtrans
require_once 'vendor/autoload.php'; // Jika menggunakan Composer
// Atau include manual:
// require_once 'vendor/midtrans/Midtrans.php';

// Import Midtrans classes
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use Midtrans\Notification;

// Konfigurasi Midtrans
class MidtransConfig {
    // Kredensial dari config.php
    const SERVER_KEY = MIDTRANS_SERVER_KEY;
    const CLIENT_KEY = MIDTRANS_CLIENT_KEY;
    const IS_PRODUCTION = MIDTRANS_IS_PRODUCTION;
    const IS_SANITIZED = true;
    const IS_3DS = true;

    public static function init() {
        Config::$serverKey = self::SERVER_KEY;
        Config::$isProduction = self::IS_PRODUCTION;
        Config::$isSanitized = self::IS_SANITIZED;
        Config::$is3ds = self::IS_3DS;
    }

    // Generate order ID yang unik
    public static function generateOrderId($prefix = 'ORDER') {
        return $prefix . '-' . date('Ymd') . '-' . strtoupper(uniqid());
    }

    // Format customer data untuk Midtrans
    public static function formatCustomerDetails($customerData) {
        return [
            'first_name' => $customerData['name'],
            'email' => $customerData['email'] ?? 'customer@example.com',
            'phone' => $customerData['phone'],
            'billing_address' => [
                'first_name' => $customerData['name'],
                'phone' => $customerData['phone'],
                'address' => $customerData['address'],
                'city' => 'Tasikmalaya',
                'postal_code' => '46000',
                'country_code' => 'IDN'
            ],
            'shipping_address' => [
                'first_name' => $customerData['name'],
                'phone' => $customerData['phone'],
                'address' => $customerData['address'],
                'city' => 'Tasikmalaya',
                'postal_code' => '46000',
                'country_code' => 'IDN'
            ]
        ];
    }

    // Format item details untuk Midtrans
    public static function formatItemDetails($cartItems, $deliveryFee = 0) {
        $itemDetails = [];
        
        foreach ($cartItems as $item) {
            $itemDetails[] = [
                'id' => $item['id'],
                'price' => (int)$item['price'],
                'quantity' => (int)$item['quantity'],
                'name' => substr($item['name'], 0, 50) // Midtrans limit 50 characters
            ];
        }

        // Add delivery fee as separate item
        if ($deliveryFee > 0) {
            $itemDetails[] = [
                'id' => 'DELIVERY',
                'price' => (int)$deliveryFee,
                'quantity' => 1,
                'name' => 'Delivery Fee'
            ];
        }

        return $itemDetails;
    }
}
?>