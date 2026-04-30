<?php
require_once 'db.inc.php';
require_once 'functions.php';

$pdo= createConnection();

// Check if user is freelancer
if (!isLoggedIn() || !isFreelancer()) {
    redirect('index.php');
}

$serviceId = cleanInput($_GET['id'] ?? '');

// Fetch service
$stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = :service_id AND freelancer_id = :freelancer_id");
$stmt->execute(['service_id' => $serviceId, 'freelancer_id' => $_SESSION['user_id']]);
$service = $stmt->fetch();

if (!$service) {
    $_SESSION['error_message'] = 'Service not found';
    redirect('my-services.php');
}

$pageTitle = 'Edit Service';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'title' => cleanInput($_POST['title'] ?? ''),
        'category' => cleanInput($_POST['category'] ?? ''),
        'subcategory' => cleanInput($_POST['subcategory'] ?? ''),
        'description' => cleanInput($_POST['description'] ?? ''),
        'delivery_time' => cleanInput($_POST['delivery_time'] ?? ''),
        'revisions_included' => cleanInput($_POST['revisions_included'] ?? ''),
        'price' => cleanInput($_POST['price'] ?? ''),
        'status' => cleanInput($_POST['status'] ?? 'Active'),
        'featured_status' => isset($_POST['featured_status']) ? 'Yes' : 'No'
    ];
    
    // Validate featured status
    if ($data['featured_status'] === 'Yes' && $data['status'] === 'Active') {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM services WHERE freelancer_id = :freelancer_id AND featured_status = 'Yes' AND service_id != :service_id");
        $stmt->execute(['freelancer_id' => $_SESSION['user_id'], 'service_id' => $serviceId]);
        if ($stmt->fetch()['count'] >= 3) {
            $errors['featured'] = 'Maximum 3 featured services allowed';
            $data['featured_status'] = 'No';
        }
    }
    
    // Basic validation
    if (strlen($data['title']) < 10 || strlen($data['title']) > 100) {
        $errors['title'] = 'Title must be 10-100 characters';
    }
    
    if (empty($errors)) {
        // Update service
        $stmt = $pdo->prepare("
            UPDATE services SET 
                title = :title,
                category = :category,
                subcategory = :subcategory,
                description = :description,
                price = :price,
                delivery_time = :delivery_time,
                revisions_included = :revisions_included,
                status = :status,
                featured_status = :featured_status
            WHERE service_id = :service_id AND freelancer_id = :freelancer_id
        ");
        
        $stmt->execute([
            'title' => $data['title'],
            'category' => $data['category'],
            'subcategory' => $data['subcategory'],
            'description' => $data['description'],
            'price' => $data['price'],
            'delivery_time' => $data['delivery_time'],
            'revisions_included' => $data['revisions_included'],
            'status' => $data['status'],
            'featured_status' => $data['featured_status'],
            'service_id' => $serviceId,
            'freelancer_id' => $_SESSION['user_id']
        ]);
        
        $_SESSION['success_message'] = 'Service updated successfully';
        redirect('my-services.php');
    }
    
    // Update service data for re-display
    $service = array_merge($service, $data);
}

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <h1 class="heading-primary">Edit Service</h1>
    
    <?php if (!empty($errors)): ?>
        <div class="message-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="service-form-layout">
        <form method="POST" action="">
            <div class="form-section">
                <h3>Service Details</h3>
                
                <div class="form-group">
                    <label for="title" class="form-label required">Service Title</label>
                    <input type="text" id="title" name="title" class="form-input" 
                           value="<?php echo htmlspecialchars($service['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="category" class="form-label required">Category</label>
                    <select id="category" name="category" class="form-select" required>
                        <?php foreach (array_keys(getCategories()) as $cat): ?>
                            <option value="<?php echo $cat; ?>" <?php echo $service['category'] === $cat ? 'selected' : ''; ?>>
                                <?php echo $cat; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="subcategory" class="form-label required">Subcategory</label>
                    <select id="subcategory" name="subcategory" class="form-select" required>
                        <?php 
                        foreach (getCategories() as $cat => $subs): 
                            echo "<optgroup label='$cat'>";
                            foreach ($subs as $sub):
                                $selected = $service['subcategory'] === $sub ? 'selected' : '';
                                echo "<option value='$sub' $selected>$sub</option>";
                            endforeach;
                            echo "</optgroup>";
                        endforeach;
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="description" class="form-label required">Description</label>
                    <textarea id="description" name="description" class="form-input" rows="6" required><?php echo htmlspecialchars($service['description']); ?></textarea>
                </div>
            </div>
            
            <div class="form-section">
                <h3>Pricing & Delivery</h3>
                
                <div class="form-group">
                    <label for="price" class="form-label required">Price (USD)</label>
                    <input type="number" id="price" name="price" class="form-input" min="5" max="10000" step="0.01"
                           value="<?php echo $service['price']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="delivery_time" class="form-label required">Delivery Time (days)</label>
                    <input type="number" id="delivery_time" name="delivery_time" class="form-input" min="1" max="90"
                           value="<?php echo $service['delivery_time']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="revisions_included" class="form-label required">Revisions Included</label>
                    <input type="number" id="revisions_included" name="revisions_included" class="form-input" min="0" max="999"
                           value="<?php echo $service['revisions_included']; ?>" required>
                </div>
            </div>
            
            <div class="form-section">
                <h3>Status</h3>
                
                <div class="form-group">
                    <label class="form-label">Service Status</label>
                    <div>
                        <label><input type="radio" name="status" value="Active" <?php echo $service['status'] === 'Active' ? 'checked' : ''; ?>> Active</label>
                        <label style="margin-left: 20px;"><input type="radio" name="status" value="Inactive" <?php echo $service['status'] === 'Inactive' ? 'checked' : ''; ?>> Inactive</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="featured_status" <?php echo $service['featured_status'] === 'Yes' ? 'checked' : ''; ?>>
                        Feature this service (Max 3, Active only)
                    </label>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="my-services.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Service</button>
            </div>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>