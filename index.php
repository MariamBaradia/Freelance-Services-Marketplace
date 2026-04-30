<?php
require_once 'db.inc.php';
require_once 'functions.php';

$pageTitle = 'Home';
include 'header.php';
$pdo = createConnection();
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <h1 class="heading-primary">Welcome to Freelance Marketplace</h1>
    
    <?php if (isLoggedIn()): ?>
        <div class="message-info">
            Welcome back, <?php echo htmlspecialchars($_SESSION['first_name']); ?>! Browse our services to get started.
        </div>
    <?php endif; ?>
    
    <p style="margin-bottom: 30px;">Connect with talented freelancers offering professional services across multiple categories. Find the perfect service for your needs.</p>
    
    <?php
    // Fetch featured services
    $stmt = $pdo->prepare("
        SELECT s.*, CONCAT(u.first_name, ' ', u.last_name) as freelancer_name, u.profile_photo
        FROM services s
        JOIN users u ON s.freelancer_id = u.user_id
        WHERE s.featured_status = 'Yes' AND s.status = 'Active'
        ORDER BY s.created_date DESC
        LIMIT 6
    ");
    $stmt->execute();
    $featuredServices = $stmt->fetchAll();
    ?>
    
    <?php if (count($featuredServices) > 0): ?>
        <h2 class="heading-secondary">Featured Services</h2>
        <div class="services-grid">
            <?php foreach ($featuredServices as $service): ?>
                <div class="service-card">
                    <span class="featured-badge">★ Featured</span>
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
    <?php endif; ?>
    
    <div style="text-align: center; margin-top: 40px;">
        <a href="browse-services.php" class="btn btn-primary" style="padding: 15px 40px; font-size: 16px;">Browse All Services</a>
    </div>
</main>

<?php include 'footer.php'; ?>