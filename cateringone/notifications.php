<?php
// notifications.php - Push Notifications & SMS System
require_once 'config.php';

// Add notifications table
/*
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    order_id INT,
    type ENUM('order_confirmed', 'order_preparing', 'order_shipped', 'order_delivered', 'payment_success', 'promo') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    data JSON, -- Additional data
    channels JSON, -- ['push', 'sms', 'email']
    is_read BOOLEAN DEFAULT FALSE,
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

CREATE TABLE push_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    endpoint TEXT NOT NULL,
    auth_token VARCHAR(255),
    p256dh_key VARCHAR(255),
    user_agent TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
*/

class NotificationService {
    private $pdo;
    private $config;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->config = [
            'firebase' => [
                'server_key' => 'YOUR_FIREBASE_SERVER_KEY',
                'sender_id' => 'YOUR_FIREBASE_SENDER_ID'
            ],
            'sms' => [
                'twilio' => [
                    'account_sid' => 'YOUR_TWILIO_ACCOUNT_SID',
                    'auth_token' => 'YOUR_TWILIO_AUTH_TOKEN',
                    'from_number' => '+1234567890'
                ],
                'nexmo' => [
                    'api_key' => 'YOUR_NEXMO_API_KEY',
                    'api_secret' => 'YOUR_NEXMO_API_SECRET',
                    'from' => 'LUXEDINING'
                ]
            ],
            'email' => [
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_user' => 'your-email@gmail.com',
                'smtp_pass' => 'your-app-password'
            ]
        ];
    }
    
    public function sendOrderNotification($order_id, $type, $additional_data = []) {
        // Get order and user details
        $stmt = $this->pdo->prepare("
            SELECT o.*, u.full_name, u.phone, u.email 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?
        ");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();
        
        if (!$order) {
            return false;
        }
        
        $notifications = $this->getNotificationTemplates($type, $order, $additional_data);
        
        foreach ($notifications as $notification) {
            $this->createNotification(
                $order['user_id'],
                $order_id,
                $type,
                $notification['title'],
                $notification['message'],
                $notification['channels'],
                $additional_data
            );
        }
        
        return true;
    }
    
    private function getNotificationTemplates($type, $order, $data = []) {
        $templates = [
            'order_confirmed' => [
                'title' => 'Order Confirmed!',
                'message' => "Your order {$order['order_code']} has been confirmed. Estimated delivery: 30-45 minutes.",
                'channels' => ['push', 'sms']
            ],
            'order_preparing' => [
                'title' => 'Kitchen is preparing your order',
                'message' => "Good news! Our chef is now preparing your delicious order {$order['order_code']}.",
                'channels' => ['push']
            ],
            'order_shipped' => [
                'title' => 'Your order is on the way!',
                'message' => "Driver {$data['driver_name']} is heading to your location. Track your order for live updates.",
                'channels' => ['push', 'sms']
            ],
            'order_delivered' => [
                'title' => 'Order Delivered Successfully!',
                'message' => "Your order {$order['order_code']} has been delivered. Enjoy your meal! Please rate your experience.",
                'channels' => ['push', 'sms']
            ],
            'payment_success' => [
                'title' => 'Payment Successful',
                'message' => "Payment of Rp " . number_format($order['total_amount'], 0, ',', '.') . " received successfully.",
                'channels' => ['push', 'email']
            ]
        ];
        
        return isset($templates[$type]) ? [$templates[$type]] : [];
    }
    
    private function createNotification($user_id, $order_id, $type, $title, $message, $channels, $data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO notifications (user_id, order_id, type, title, message, data, channels) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $user_id,
            $order_id,
            $type,
            $title,
            $message,
            json_encode($data),
            json_encode($channels)
        ]);
        
        if ($result) {
            $notification_id = $this->pdo->lastInsertId();
            $this->processNotification($notification_id);
        }
        
        return $result;
    }
    
    private function processNotification($notification_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM notifications WHERE id = ?");
        $stmt->execute([$notification_id]);
        $notification = $stmt->fetch();
        
        if (!$notification) {
            return false;
        }
        
        $channels = json_decode($notification['channels'], true);
        $success = true;
        
        foreach ($channels as $channel) {
            switch ($channel) {
                case 'push':
                    $success = $this->sendPushNotification($notification) && $success;
                    break;
                case 'sms':
                    $success = $this->sendSMS($notification) && $success;
                    break;
                case 'email':
                    $success = $this->sendEmail($notification) && $success;
                    break;
            }
        }
        
        // Mark as sent
        $stmt_update = $this->pdo->prepare("UPDATE notifications SET sent_at = NOW() WHERE id = ?");
        $stmt_update->execute([$notification_id]);
        
        return $success;
    }
    
    private function sendPushNotification($notification) {
        // Get user's push subscriptions
        $stmt = $this->pdo->prepare("
            SELECT * FROM push_subscriptions 
            WHERE user_id = ? AND is_active = TRUE
        ");
        $stmt->execute([$notification['user_id']]);
        $subscriptions = $stmt->fetchAll();
        
        if (empty($subscriptions)) {
            return false;
        }
        
        $payload = json_encode([
            'title' => $notification['title'],
            'body' => $notification['message'],
            'icon' => '/icon-192.png',
            'badge' => '/badge-72.png',
            'data' => [
                'order_id' => $notification['order_id'],
                'type' => $notification['type'],
                'url' => '/track-order/' . $notification['order_id']
            ]
        ]);
        
        $success = true;
        foreach ($subscriptions as $subscription) {
            $result = $this->sendWebPush($subscription, $payload);
            $success = $result && $success;
        }
        
        return $success;
    }
    
    private function sendWebPush($subscription, $payload) {
        // Using Firebase FCM for push notifications
        $headers = [
            'Authorization: key=' . $this->config['firebase']['server_key'],
            'Content-Type: application/json'
        ];
        
        $data = [
            'to' => $subscription['endpoint'],
            'notification' => json_decode($payload, true),
            'data' => json_decode($payload, true)['data']
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode === 200;
    }
    
    private function sendSMS($notification) {
        // Get user phone from order
        $stmt = $this->pdo->prepare("
            SELECT o.customer_phone, u.phone 
            FROM notifications n
            JOIN orders o ON n.order_id = o.id
            LEFT JOIN users u ON n.user_id = u.id
            WHERE n.id = ?
        ");
        $stmt->execute([$notification['id']]);
        $contact = $stmt->fetch();
        
        $phone = $contact['phone'] ?: $contact['customer_phone'];
        
        if (!$phone) {
            return false;
        }
        
        // Use Twilio for SMS
        return $this->sendTwilioSMS($phone, $notification['message']);
    }
    
    private function sendTwilioSMS($to, $message) {
        $account_sid = $this->config['sms']['twilio']['account_sid'];
        $auth_token = $this->config['sms']['twilio']['auth_token'];
        $from = $this->config['sms']['twilio']['from_number'];
        
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$account_sid}/Messages.json";
        
        $data = [
            'From' => $from,
            'To' => $to,
            'Body' => $message
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $account_sid . ':' . $auth_token);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode === 201;
    }
    
    private function sendEmail($notification) {
        // Get user email
        $stmt = $this->pdo->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->execute([$notification['user_id']]);
        $user = $stmt->fetch();
        
        if (!$user || !$user['email']) {
            return false;
        }
        
        $subject = $notification['title'];
        $body = $this->generateEmailTemplate($notification);
        
        return $this->sendSMTPEmail($user['email'], $subject, $body);
    }
    
    private function generateEmailTemplate($notification) {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background-color: #f8f8f8; }
                .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
                .header { text-align: center; margin-bottom: 30px; }
                .logo { font-size: 24px; font-weight: bold; color: #D4AF37; }
                .message { font-size: 16px; line-height: 1.6; color: #333; }
                .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; font-size: 14px; color: #888; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <div class='logo'>LUXE DINING</div>
                </div>
                <div class='message'>
                    <h2>{$notification['title']}</h2>
                    <p>{$notification['message']}</p>
                </div>
                <div class='footer'>
                    <p>Thank you for choosing LUXE DINING!</p>
                    <p>Best regards,<br>The LUXE DINING Team</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    private function sendSMTPEmail($to, $subject, $body) {
        // Use PHPMailer or simple mail() function
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: LUXE DINING <noreply@luxedining.com>',
            'Reply-To: support@luxedining.com'
        ];
        
        return mail($to, $subject, $body, implode("\r\n", $headers));
    }
    
    public function getUserNotifications($user_id, $limit = 20, $offset = 0) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$user_id, $limit, $offset]);
        return $stmt->fetchAll();
    }
    
    public function markNotificationRead($notification_id, $user_id) {
        $stmt = $this->pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE id = ? AND user_id = ?
        ");
        return $stmt->execute([$notification_id, $user_id]);
    }
    
    public function subscribeToPush($user_id, $subscription_data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO push_subscriptions (user_id, endpoint, auth_token, p256dh_key, user_agent) 
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            auth_token = VALUES(auth_token),
            p256dh_key = VALUES(p256dh_key),
            is_active = TRUE
        ");
        
        return $stmt->execute([
            $user_id,
            $subscription_data['endpoint'],
            $subscription_data['keys']['auth'] ?? null,
            $subscription_data['keys']['p256dh'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    }
}

// API endpoints for notifications
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notification_service = new NotificationService($pdo);
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'subscribe_push':
                $subscription = json_decode($_POST['subscription'], true);
                $result = $notification_service->subscribeToPush($_POST['user_id'], $subscription);
                jsonResponse(['success' => $result]);
                break;
                
            case 'mark_read':
                $result = $notification_service->markNotificationRead($_POST['notification_id'], $_POST['user_id']);
                jsonResponse(['success' => $result]);
                break;
                
            case 'send_test':
                $result = $notification_service->sendOrderNotification($_POST['order_id'], $_POST['type']);
                jsonResponse(['success' => $result]);
                break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['user_notifications'])) {
    $notification_service = new NotificationService($pdo);
    $notifications = $notification_service->getUserNotifications(
        $_GET['user_id'],
        $_GET['limit'] ?? 20,
        $_GET['offset'] ?? 0
    );
    jsonResponse(['success' => true, 'data' => $notifications]);
}