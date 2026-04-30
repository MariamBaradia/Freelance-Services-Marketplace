<?php

require_once 'db.inc.php';
require_once 'functions.php';
$pdo = createConnection();
// Check if user just placed orders
if (!isLoggedIn() || !isset($_SESSION['order_success'])) {
    redirect('index.php');
}

$orderIds = $_SESSION['order_success'];
unset($_SESSION['order_success']);

$pageTitle = 'Order Success';

// Fetch order details
$placeholders = str_repeat('?,', count($orderIds) - 1) . '?';
$stmt = $pdo->prepare("
    SELECT o.*, CONCAT(u.first_name, ' ', u.last_name) as freelancer_name
    FROM orders o
    JOIN users u ON o.freelancer_id = u.user_id
    WHERE o.order_id IN ($placeholders) AND o.client_id = ?
    ORDER BY o.order_date DESC
");

$params = array_merge($orderIds,  [$_SESSION['user_id']]);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Calculate total
$grandTotal = 0;
foreach ($orders as $order) {
    $grandTotal += $order['price'];  // Using 'price' column which stores total
}

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <!-- Success Banner -->
    <div class="success-banner">
        <div class="success-icon">✓</div>
        <div class="success-title">Orders Placed Successfully!</div>
        <div class="success-subtitle">You have placed <?php echo count($orders); ?> order(s)</div>
        <div class="success-subtitle" style="margin-top: 10px; font-size: 24px;">
            Total Amount: <?php echo formatPrice($grandTotal); ?>
        </div>
    </div>
    
    <!-- Order Cards -->
    <div class="order-cards-container">
        <h2 class="heading-secondary" style="text-align: center; margin-bottom: 30px;">Your Orders</h2>
        
        <?php foreach ($orders as $order): ?>
            <div class="order-card">
                <div class="order-card-header">
                    <div>
                        <div class="order-id">Order #<?php echo htmlspecialchars($order['order_id']); ?></div>
                        <div class="text-muted" style="font-size: 14px; margin-top: 5px;">
                            <?php echo formatDate($order['order_date']); ?>
                        </div>
                    </div>
                    <span class="badge status-pending">Pending</span>
                </div>
                
                <div class="order-card-body">
                    <div class="order-info-row">
                        <strong>Service:</strong>
                        <span><?php echo htmlspecialchars($order['service_title']); ?></span>
                    </div>
                    
                    <div class="order-info-row">
                        <strong>Freelancer:</strong>
                        <span><?php echo htmlspecialchars($order['freelancer_name']); ?></span>
                    </div>
                    
                    <div class="order-info-row">
                        <strong>Expected Delivery:</strong>
                        <span><?php echo formatDate($order['expected_delivery']); ?></span>
                    </div>
                    
                    <div class="order-info-row">
                        <strong>Total Amount:</strong>
                        <strong style="color: #28a745; font-size: 18px;"><?php echo formatPrice($order['price']); ?></strong>
                    </div>
                </div>
                
                <div style="margin-top: 15px;">
                    <a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="btn btn-primary">
                        View Order Details
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Action Buttons -->
    <div style="text-align: center; margin-top: 40px;">
        <a href="my-orders.php" class="btn btn-primary" style="padding: 15px 40px; margin: 0 10px;">
            View All Orders
        </a>
        <a href="browse-services.php" class="btn btn-secondary" style="padding: 15px 40px; margin: 0 10px;">
            Browse More Services
        </a>
    </div>
</main>

<?php include 'footer.php'; ?>