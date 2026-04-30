<?php
require_once 'Service.php';
require_once 'db.inc.php';
require_once 'functions.php';

$pdo = createConnection();

// Redirect if not client
if (!isLoggedIn()) {
    $_SESSION['error_message'] = 'Please login as client to view cart';
    redirect('login.php');
}

$pageTitle = 'Shopping Cart';

// Handle remove from cart
if (isset($_GET['remove'])) {
    $removeIndex = (int)$_GET['remove'];
    if (isset($_SESSION['cart'][$removeIndex])) {
        unset($_SESSION['cart'][$removeIndex]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Re-index array
        $_SESSION['success_message'] = 'Service removed from cart';
        redirect('cart.php');
    }
}

// Calculate totals
$subtotal = 0;
$serviceFee = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $service) {
        $subtotal += $service->getPrice();
        $serviceFee += $service->calculateServiceFee();
    }
}
$total = $subtotal + $serviceFee;

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <h1 class="heading-primary">Shopping Cart</h1>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="message-success">
            <?php 
            echo $_SESSION['success_message']; 
            unset($_SESSION['success_message']);
            ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="message-error">
            <?php 
            echo $_SESSION['error_message']; 
            unset($_SESSION['error_message']);
            ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($_SESSION['cart'])): ?>
        <!-- Empty Cart State -->
        <div class="empty-state">
            <div class="empty-state-icon">🛒</div>
            <div class="empty-state-message">Your cart is empty</div>
            <p class="text-muted">Start browsing services to add them to your cart</p>
            <a href="browse-services.php" class="btn btn-primary" style="margin-top: 20px;">Browse Services</a>
        </div>
        
        <?php
        // Show recently viewed services if available
        if (isset($_COOKIE['recently_viewed'])) {
            $recentIds = explode(',', $_COOKIE['recently_viewed']);
            $recentIds = array_filter($recentIds);
            
            if (!empty($recentIds)) {
                $placeholders = str_repeat('?,', count($recentIds) - 1) . '?';
                $stmt = $pdo->prepare("
                    SELECT s.*, CONCAT(u.first_name, ' ', u.last_name) as freelancer_name, u.profile_photo
                    FROM services s
                    JOIN users u ON s.freelancer_id = u.user_id
                    WHERE s.service_id IN ($placeholders) AND s.status = 'Active'
                    LIMIT 4
                ");
                $stmt->execute($recentIds);
                $recentServices = $stmt->fetchAll();
                
                if (!empty($recentServices)):
        ?>
        <h2 class="heading-secondary" style="margin-top: 40px;">Recently Viewed</h2>
        <div class="services-grid">
            <?php foreach ($recentServices as $service): ?>
                <div class="service-card">
                    <a href="service-detail.php?id=<?php echo $service['service_id']; ?>">
                        <img src="<?php echo htmlspecialchars($service['image_1']); ?>" 
                             alt="<?php echo htmlspecialchars($service['title']); ?>"
                             onerror="this.src='uploads/placeholder.jpg'">
                    </a>
                    <div class="service-card-body">
                        <a href="service-detail.php?id=<?php echo $service['service_id']; ?>" 
                           class="service-card-title">
                            <?php echo htmlspecialchars($service['title']); ?>
                        </a>
                        <div class="freelancer-info">
                            <img src="<?php echo htmlspecialchars($service['profile_photo'] ?? 'uploads/default-avatar.jpg'); ?>" 
                                 alt="Freelancer" class="freelancer-photo"
                                 onerror="this.src='uploads/default-avatar.jpg'">
                            <span class="freelancer-name"><?php echo htmlspecialchars($service['freelancer_name']); ?></span>
                        </div>
                        <div class="service-category"><?php echo htmlspecialchars($service['category']); ?></div>
                        <div class="service-card-price">Starting at <?php echo formatPrice($service['price']); ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php 
                endif;
            }
        }
        ?>
        
    <?php else: ?>
        <!-- Cart with Items -->
        <div class="cart-layout">
            <div class="cart-main">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Freelancer</th>
                            <th>Category</th>
                            <th>Delivery</th>
                            <th>Revisions</th>
                            <th>Price</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION['cart'] as $index => $service): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <img src="<?php echo htmlspecialchars($service->getImage()); ?>" 
                                             alt="Service" class="cart-thumbnail"
                                             onerror="this.src='uploads/placeholder.jpg'">
                                        <a href="service-detail.php?id=<?php echo $service->getServiceId(); ?>" 
                                           class="cart-item-title">
                                            <?php echo htmlspecialchars($service->getTitle()); ?>
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-muted">
                                        <?php echo htmlspecialchars($service->getFreelancerName()); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-muted" style="font-size: 13px;">
                                        <?php echo htmlspecialchars($service->getCategory()); ?>
                                    </span>
                                </td>
                                <td><?php echo $service->getDeliveryTime(); ?> days</td>
                                <td>
                                    <?php 
                                    if ($service->getRevisionsIncluded() == 999) {
                                        echo 'Unlimited';
                                    } else {
                                        echo $service->getRevisionsIncluded();
                                    }
                                    ?>
                                </td>
                                <td>
                                    <strong><?php echo $service->getFormattedPrice(); ?></strong>
                                </td>
                                <td>
                                    <a href="cart.php?remove=<?php echo $index; ?>" 
                                       class="remove-btn" 
                                       onclick="return confirm('Remove this service from cart?')">
                                        ×
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="cart-sidebar">
                <div class="order-summary-card">
                    <h3 style="margin-bottom: 20px;">Order Summary</h3>
                    
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Service Fee (5%):</span>
                        <span><?php echo formatPrice($serviceFee); ?></span>
                    </div>
                    
                    <div class="summary-row summary-total">
                        <span>Total:</span>
                        <span><?php echo formatPrice($total); ?></span>
                    </div>
                    
                    <a href="checkout.php" class="btn btn-success" style="width: 100%; margin-top: 20px; font-size: 16px;">
                        Proceed to Checkout
                    </a>
                    
                    <a href="browse-services.php" class="btn btn-secondary" style="width: 100%; margin-top: 10px;">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>