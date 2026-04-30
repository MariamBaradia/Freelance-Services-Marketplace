<?php
require_once 'db.inc.php';
require_once 'functions.php';

$pdo = createConnection();

// Get service ID
$serviceId = cleanInput($_GET['id'] ?? '');

if (empty($serviceId)) {
    redirect('browse-services.php');
}

// Fetch service details
$stmt = $pdo->prepare("
    SELECT s.*, CONCAT(u.first_name, ' ', u.last_name) as freelancer_name, 
           u.profile_photo, u.user_id as freelancer_user_id, u.registration_date,
           u.professional_title, u.bio
    FROM services s
    JOIN users u ON s.freelancer_id = u.user_id
    WHERE s.service_id = :service_id
");
$stmt->execute(['service_id' => $serviceId]);
$service = $stmt->fetch();

// Check if service exists
if (!$service) {
    $_SESSION['error_message'] = 'Service not found';
    redirect('browse-services.php');
}

// Check if service is active (unless owner is viewing)
$isOwner = isLoggedIn() && $_SESSION['user_id'] === $service['freelancer_id'];
if ($service['status'] !== 'Active' && !$isOwner) {
    $_SESSION['error_message'] = 'Service no longer available';
    redirect('browse-services.php');
}

$pageTitle = $service['title'];

// Update recently viewed cookie
$recentlyViewed = isset($_COOKIE['recently_viewed']) ? explode(',', $_COOKIE['recently_viewed']) : [];
$recentlyViewed = array_diff($recentlyViewed, [$serviceId]); // Remove if exists
$recentlyViewed[] = $serviceId; // Add to end
if (count($recentlyViewed) > 4) {
    array_shift($recentlyViewed); // Keep only 4 most recent
}
setcookie('recently_viewed', implode(',', $recentlyViewed), time() + (30 * 24 * 60 * 60), '/');

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <?php if ($service['status'] === 'Inactive' && $isOwner): ?>
        <div class="message-warning">
            This service is currently inactive and not visible to clients.
        </div>
    <?php endif; ?>
    
    <div class="service-detail-layout">
        <div class="service-detail-left">
            <!-- Image Gallery -->
            <div class="image-gallery">
                <div class="main-image-container" id="main-image-container">
                    <img src="<?php echo htmlspecialchars($service['image_1']); ?>" 
                         alt="<?php echo htmlspecialchars($service['title']); ?>" 
                         class="main-image" id="main-image"
                         onerror="this.src='uploads/placeholder.jpg'">
                </div>
                <div class="image-thumbnails">
                    <?php if (!empty($service['image_1'])): ?>
                        <img src="<?php echo htmlspecialchars($service['image_1']); ?>" 
                             alt="Image 1" class="thumbnail active" 
                             onclick="changeMainImage(this.src)"
                             onerror="this.src='uploads/placeholder.jpg'">
                    <?php endif; ?>
                    <?php if (!empty($service['image_2'])): ?>
                        <img src="<?php echo htmlspecialchars($service['image_2']); ?>" 
                             alt="Image 2" class="thumbnail" 
                             onclick="changeMainImage(this.src)"
                             onerror="this.src='uploads/placeholder.jpg'">
                    <?php endif; ?>
                    <?php if (!empty($service['image_3'])): ?>
                        <img src="<?php echo htmlspecialchars($service['image_3']); ?>" 
                             alt="Image 3" class="thumbnail" 
                             onclick="changeMainImage(this.src)"
                             onerror="this.src='uploads/placeholder.jpg'">
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Service Information -->
            <h1 class="heading-primary"><?php echo htmlspecialchars($service['title']); ?></h1>
            
            <div class="category-breadcrumb">
                <?php echo htmlspecialchars($service['category']); ?> 
                <span>></span> 
                <?php echo htmlspecialchars($service['subcategory']); ?>
            </div>
            
            <!-- Freelancer Info Card -->
            <div class="freelancer-info-card">
                <img src="<?php echo htmlspecialchars($service['profile_photo'] ?? 'uploads/default-avatar.jpg'); ?>" 
                     alt="Freelancer" class="freelancer-photo-large"
                     onerror="this.src='uploads/default-avatar.jpg'">
                <div class="freelancer-details">
                    <a href="#" class="freelancer-name-link">
                        <?php echo htmlspecialchars($service['freelancer_name']); ?>
                    </a>
                    <?php if (!empty($service['professional_title'])): ?>
                        <div class="text-muted" style="font-size: 13px;">
                            <?php echo htmlspecialchars($service['professional_title']); ?>
                        </div>
                    <?php endif; ?>
                    <div class="member-since">
                        Member since <?php echo date('F Y', strtotime($service['registration_date'])); ?>
                    </div>
                </div>
            </div>
            
            <!-- Service Description -->
            <div class="card">
                <h3 class="card-header">About This Service</h3>
                <div class="card-body">
                    <p style="white-space: pre-line; line-height: 1.8;">
                        <?php echo htmlspecialchars($service['description']); ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="service-detail-right">
            <!-- Booking Card (Sticky) -->
            <div class="booking-card-sticky">
                <div class="price-display">
                    <div class="price-label">Starting at</div>
                    <div class="price-amount"><?php echo formatPrice($service['price']); ?></div>
                </div>
                
                <div class="booking-info-item">
                    <span class="booking-info-icon">⏱️</span>
                    <span><?php echo $service['delivery_time']; ?> days delivery</span>
                </div>
                
                <div class="booking-info-item">
                    <span class="booking-info-icon">🔄</span>
                    <span>
                        <?php 
                        if ($service['revisions_included'] == 999) {
                            echo 'Unlimited revisions';
                        } else {
                            echo $service['revisions_included'] . ' revision' . ($service['revisions_included'] != 1 ? 's' : '') . ' included';
                        }
                        ?>
                    </span>
                </div>
                
                <div style="margin-top: 20px;">
                    <?php if (!isLoggedIn()): ?>
                        <!-- Guest users -->
                        <a href="login.php" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;">
                            Login to Order
                        </a>
                    <?php elseif ($isOwner): ?>
                        <!-- Service owner -->
                        <a href="edit-service.php?id=<?php echo $service['service_id']; ?>" 
                           class="btn btn-primary" style="width: 100%;">
                            Edit Service
                        </a>
                    <?php else: ?>
                        <!-- Other logged-in users (clients or other freelancers) -->
                        <form action="add-to-cart.php" method="POST" style="margin-bottom: 10px;">
                            <input type="hidden" name="service_id" value="<?php echo $service['service_id']; ?>">
                            <button type="submit" name="action" value="add" class="btn btn-primary" style="width: 100%;">
                                Add to Cart
                            </button>
                        </form>
                        
                        <form action="add-to-cart.php" method="POST">
                            <input type="hidden" name="service_id" value="<?php echo $service['service_id']; ?>">
                            <button type="submit" name="action" value="order_now" class="btn btn-success" style="width: 100%;">
                                Order Now
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function changeMainImage(src) {
    document.getElementById('main-image').src = src;
    
    // Update active thumbnail
    const thumbnails = document.querySelectorAll('.thumbnail');
    thumbnails.forEach(thumb => {
        thumb.classList.remove('active');
        if (thumb.src === src) {
            thumb.classList.add('active');
        }
    });
}
</script>

<?php include 'footer.php'; ?>