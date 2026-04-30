<?php
require_once 'db.inc.php';
require_once 'functions.php';

$pdo = createConnection();

$pageTitle = 'Browse Services';

// Get search and filter parameters
$search = cleanInputNoHtml($_GET['search'] ?? '');
$category = cleanInputNoHtml($_GET['category'] ?? '');
$sort = cleanInputNoHtml($_GET['sort'] ?? 'newest');

// Build query
$sql = "SELECT s.*, CONCAT(u.first_name, ' ', u.last_name) as freelancer_name, u.profile_photo
        FROM services s
        JOIN users u ON s.freelancer_id = u.user_id
        WHERE s.status = 'Active'";

$params = [];

if (!empty($search)) {
    $sql .= " AND (s.title LIKE :search OR s.description LIKE :search)";
    $params['search'] = '%' . $search . '%';
}


if (!empty($category)) {
    $sql .= " AND s.category = :category";
    $params['category'] = $category;
}

// Add sorting
switch ($sort) {
    case 'oldest':
        $sql .= " ORDER BY s.created_date ASC";
        break;
    case 'price_low':
        $sql .= " ORDER BY s.price ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY s.price DESC";
        break;
    default:
        $sql .= " ORDER BY s.created_date DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

// Get featured services
$featuredStmt = $pdo->prepare("
    SELECT s.*, CONCAT(u.first_name, ' ', u.last_name) as freelancer_name, u.profile_photo
    FROM services s
    JOIN users u ON s.freelancer_id = u.user_id
    WHERE s.featured_status = 'Yes' AND s.status = 'Active'
    ORDER BY s.created_date DESC
    LIMIT 6
");
$featuredStmt->execute();
$featuredServices = $featuredStmt->fetchAll();

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <h1 class="heading-primary">Browse Services</h1>
    
    <!-- Search and Filter Bar -->
    <div class="filter-bar">
        <form method="GET" action="browse-services.php" class="filter-form">
            <input type="text" name="search" placeholder="Search services..." 
                   value="<?php echo htmlspecialchars($search); ?>" 
                   class = 'form-search-bar'>
            
            <select name="category" style="padding: 10px; border: 1px solid #dee2e6; border-radius: 4px;">
                <option value="">All Categories</option>
                <?php foreach (array_keys(getCategories()) as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                        <?php echo $cat; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <select name="sort" style="padding: 10px; border: 1px solid #dee2e6; border-radius: 4px;">
                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
            </select>
            
            <button type="submit" class="btn btn-primary">Apply</button>
            <?php if (!empty($search) || !empty($category)): ?>
                <a href="browse-services.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <!-- Results Info -->
    <?php if (!empty($search) || !empty($category)): ?>
        <div style="margin: 20px 0; padding: 15px; background-color: #f8f9fa; border-radius: 4px;">
            <?php if (!empty($search)): ?>
                <strong>Search results for "<?php echo htmlspecialchars($search); ?>"</strong>
            <?php endif; ?>
            <?php if (!empty($category)): ?>
                <strong>Category: <?php echo htmlspecialchars($category); ?></strong>
            <?php endif; ?>
            <span class="text-muted">(<?php echo count($services); ?> results)</span>
            <?php if (!empty($search) || !empty($category)): ?>
                <a href="browse-services.php" style="margin-left: 15px;">Show All Services</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <!-- Featured Services Section -->
    <?php if (empty($search) && empty($category) && count($featuredServices) > 0): ?>
        <h2 class="heading-secondary" style="margin-top: 30px; color: #ffd700;">Featured Services</h2>
        <div class="services-grid">
            <?php foreach ($featuredServices as $service): ?>
                <div class="service-card">;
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
                                 alt="Freelancer" 
                                 onerror="this.src='uploads/default-avatar.jpg'" class="freelancer-photo">
                            <span class="freelancer-name"><?php echo htmlspecialchars($service['freelancer_name']); ?></span>
                        </div>
                        <div class="service-category"><?php echo htmlspecialchars($service['category']); ?></div>
                        <div class="service-card-price">Starting at <?php echo formatPrice($service['price']); ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <h2 class="heading-secondary" style="margin-top: 40px; color: #007bff;">All Services</h2>
    <?php endif; ?>
    
    <!-- Services Grid -->
    <?php if (count($services) > 0): ?>
        <div class="services-grid">
            <?php foreach ($services as $service): ?>
                <div class="service-card">
                    <?php if ($service['featured_status'] === 'Yes'): ?>
                        <span class="featured-badge">★ Featured</span>
                    <?php endif; ?>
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
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">🔍</div>
            <div class="empty-state-message">No services found</div>
            <p class="text-muted">Try adjusting your search or filters</p>
            <?php if (!empty($search) || !empty($category)): ?>
                <a href="browse-services.php" class="btn btn-primary" style="margin-top: 20px;">Show All Services</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>