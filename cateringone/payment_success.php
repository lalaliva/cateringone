<?php
// payment_success.php
require_once 'config.php';
$orderId = $_GET['order_id'] ?? '';

if ($orderId) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Success - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="payment-result success">
        <div class="result-icon">✅</div>
        <h1>Payment Successful!</h1>
        <?php if (isset($order)): ?>
            <p>Thank you for your payment. Your order <strong>#<?php echo $orderId; ?></strong> has been confirmed.</p>
            <p>Total: <strong><?php echo formatRupiah($order['total_amount']); ?></strong></p>
            <p>We'll start preparing your order shortly.</p>
        <?php endif; ?>
        <div class="actions">
            <a href="index.php" class="btn btn-primary">Continue Shopping</a>
            <a href="orders.php" class="btn btn-secondary">View Orders</a>
        </div>
    </div>
</body>
</html>

<?php
// payment_pending.php
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Pending - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="payment-result pending">
        <div class="result-icon">⏳</div>
        <h1>Payment Pending</h1>
        <p>Your payment is being processed. Please check back later or contact customer service if you need assistance.</p>
        <p>Order ID: <strong><?php echo $orderId; ?></strong></p>
        <div class="actions">
            <a href="index.php" class="btn btn-primary">Back to Home</a>
            <a href="orders.php" class="btn btn-secondary">Check Order Status</a>
        </div>
    </div>
</body>
</html>

<?php
// payment_error.php
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Error - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="payment-result error">
        <div class="result-icon">❌</div>
        <h1>Payment Failed</h1>
        <p>Unfortunately, your payment could not be processed. Please try again or use a different payment method.</p>
        <p>Order ID: <strong><?php echo $orderId; ?></strong></p>
        <div class="actions">
            <a href="index.php" class="btn btn-primary">Try Again</a>
            <a href="contact.php" class="btn btn-secondary">Contact Support</a>
        </div>
    </div>
</body>
</html>