<?php
require_once 'db.inc.php';
require_once 'functions.php';
$pdo = createConnection();
// Check if user is freelancer
if (!isLoggedIn() || !isFreelancer()) {
    $_SESSION['error_message'] = 'Access denied. Freelancers only.';
    redirect('index.php');
}

$pageTitle = 'My Services';

// Handle status change
if (isset($_POST['change_status'])) {
    $serviceId = cleanInput($_POST['service_id'] ?? '');
    $newStatus = cleanInput($_POST['status'] ?? '');
    
    if (in_array($newStatus, ['Active', 'Inactive'])) {
        $updateSql = "UPDATE services SET status = :status";
        
        // If setting to Inactive, remove Featured status
        if ($newStatus === 'Inactive') {
            $updateSql .= ", featured_status = 'No'";
        }
        
        $updateSql .= " WHERE service_id = :service_id AND freelancer_id = :freelancer_id";
        
        $stmt = $pdo->prepare($updateSql);
        $stmt->execute([
            'status' => $newStatus,
            'service_id' => $serviceId,
            'freelancer_id' => $_SESSION['user_id']
        ]);
        
        $_SESSION['success_message'] = 'Service updated successfully';
        redirect('my-services.php');
    }
}

// Handle featured status toggle
if (isset($_POST['toggle_featured'])) {
    $serviceId = cleanInput($_POST['service_id'] ?? '');
    
    // Check current featured count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM services WHERE freelancer_id = :freelancer_id AND featured_status = 'Yes'");
    $stmt->execute(['freelancer_id' => $_SESSION['user_id']]);
    $featuredCount = $stmt->fetch()['count'];
    
    // Check if service is active and current status
    $stmt = $pdo->prepare("SELECT status, featured_status FROM services WHERE service_id = :service_id AND freelancer_id = :freelancer_id");
    $stmt->execute(['service_id' => $serviceId, 'freelancer_id' => $_SESSION['user_id']]);
    $service = $stmt->fetch();
    
    if ($service['status'] !== 'Active') {
        $_SESSION['error_message'] = 'Only active services can be featured';
    } elseif ($service['featured_status'] === 'No' && $featuredCount >= 3) {
        $_SESSION['error_message'] = 'Maximum 3 featured services allowed';
    } else {
        $newFeaturedStatus = $service['featured_status'] === 'Yes' ? 'No' : 'Yes';
        $stmt = $pdo->prepare("UPDATE services SET featured_status = :featured_status WHERE service_id = :service_id");
        $stmt->execute(['featured_status' => $newFeaturedStatus, 'service_id' => $serviceId]);
        $_SESSION['success_message'] = 'Featured status updated';
    }
    
    redirect('my-services.php');
}

// Fetch all services for this freelancer
$stmt = $pdo->prepare("
    SELECT * FROM services 
    WHERE freelancer_id = :freelancer_id 
    ORDER BY created_date DESC
");
$stmt->execute(['freelancer_id' => $_SESSION['user_id']]);
$services = $stmt->fetchAll();

// Get statistics
$stats = getFreelancerStats($pdo, $_SESSION['user_id']);

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 class="heading-primary" style="margin: 0;">My Services</h1>
        <a href="create-service.php" class="btn btn-primary">Create New Service</a>
    </div>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="message-success">
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="message-error">
            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Card -->
    <div class="card" style="margin-bottom: 30px;">
        <div class="statistics-card">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total_services']; ?></div>
                <div class="stat-label">Total Services</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #28a745;"><?php echo $stats['active_services']; ?></div>
                <div class="stat-label">Active Services</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: <?php echo $stats['featured_services'] >= 3 ? '#ffd700' : '#007bff'; ?>;">
                    <?php echo $stats['featured_services']; ?>/3
                </div>
                <div class="stat-label">Featured Services</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total_orders']; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
        </div>
    </div>
    
    <!-- Services Table -->
    <?php if (empty($services)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📋</div>
            <div class="empty-state-message">No services yet</div>
            <p class="text-muted">Create your first service to start receiving orders</p>
            <a href="create-service.php" class="btn btn-primary" style="margin-top: 20px;">Create Service</a>
        </div>
    <?php else: ?>
        <div class="services-table-container">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Service Title</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Featured</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $service): ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($service['image_1']); ?>" 
                                     alt="Service" style="width: 80px; height: 60px; object-fit: cover; border-radius: 4px;"
                                     onerror="this.src='uploads/placeholder.jpg'">
                            </td>
                            <td>
                                <a href="service-detail.php?id=<?php echo $service['service_id']; ?>" 
                                   style="color: #007bff; text-decoration: none; font-weight: 600;">
                                    <?php echo htmlspecialchars($service['title']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($service['category']); ?></td>
                            <td><strong><?php echo formatPrice($service['price']); ?></strong></td>
                            <td>
                                <span class="badge <?php echo $service['status'] === 'Active' ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $service['status']; ?>
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($service['featured_status'] === 'Yes'): ?>
                                    <span style="color: #ffd700; font-size: 18px;">★</span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?php echo formatDate($service['created_date']); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit-service.php?id=<?php echo $service['service_id']; ?>" 
                                       class="btn btn-sm btn-primary">Edit</a>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="service_id" value="<?php echo $service['service_id']; ?>">
                                        <input type="hidden" name="status" value="<?php echo $service['status'] === 'Active' ? 'Inactive' : 'Active'; ?>">
                                        <button type="submit" name="change_status" 
                                                class="btn btn-sm <?php echo $service['status'] === 'Active' ? 'btn-secondary' : 'btn-success'; ?>">
                                            <?php echo $service['status'] === 'Active' ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>