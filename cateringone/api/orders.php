<?php
require_once 'config.php';
require_once 'auth.php';

// Redirect if not logged in
if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit;
}

$currentUser = getCurrentUser();

// Get user orders
try {
    $stmt = $pdo->prepare("
        SELECT o.*, 
               COUNT(oi.id) as item_count,
               GROUP_CONCAT(CONCAT(mi.name, ' (', oi.quantity, ')') SEPARATOR ', ') as items_summary
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id
        WHERE o.customer_phone = ? OR o.customer_email = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$currentUser['phone'], $currentUser['email']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Orders fetch error: " . $e->getMessage());
    $orders = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>My Orders</h1>
        
        <?php if (!empty($orders)): ?>
            <div class="orders-grid">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <h3>Order #<?php echo htmlspecialchars($order['order_id']); ?></h3>
                            <span class="order-status status-<?php echo $order['order_status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                            </span>
                        </div>
                        
                        <div class="order-details">
                            <p><strong>Date:</strong> <?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?></p>
                            <p><strong>Items:</strong> <?php echo htmlspecialchars($order['items_summary']); ?></p>
                            <p><strong>Total:</strong> <?php echo formatRupiah($order['total_amount']); ?></p>
                            <p><strong>Payment:</strong> 
                                <span class="payment-status status-<?php echo $order['payment_status']; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </p>
                        </div>
                        
                        <?php if ($order['payment_status'] === 'pending' && !empty($order['snap_token'])): ?>
                            <button class="btn-primary" onclick="payOrder('<?php echo $order['snap_token']; ?>')">
                                Pay Now
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-orders">
                <p>You haven't placed any orders yet.</p>
                <a href="index.php" class="btn-primary">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (MIDTRANS_IS_PRODUCTION): ?>
        <script src="https://app.midtrans.com/snap/snap.js" data-client-key="<?php echo MIDTRANS_CLIENT_KEY; ?>"></script>
    <?php else: ?>
        <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="<?php echo MIDTRANS_CLIENT_KEY; ?>"></script>
    <?php endif; ?>

    <script>
        function payOrder(snapToken) {
            snap.pay(snapToken, {
                onSuccess: function(result) {
                    alert('Payment successful!');
                    location.reload();
                },
                onPending: function(result) {
                    alert('Payment pending');
                    location.reload();
                },
                onError: function(result) {
                    alert('Payment failed');
                },
                onClose: function() {
                    console.log('Payment popup closed');
                }
            });
        }
    </script>
</body>
</html>