<?php
require_once 'db.inc.php';
require_once 'functions.php';

$pdo = createConnection();

// Check if user is freelancer
if (!isLoggedIn() || !isFreelancer()) {
    $_SESSION['error_message'] = 'Access denied. Freelancers only.';
    redirect('index.php');
}

$pageTitle = 'Create Service';
$errors = [];

// Initialize session variables for multi-step form
if (!isset($_SESSION['service_creation'])) {
    $_SESSION['service_creation'] = [
        'step' => 1,
        'data' => []
    ];
}

$currentStep = $_SESSION['service_creation']['step'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Step 1: Basic Information
    if (isset($_POST['step1'])) {
        $data = [
            'title' => cleanInput($_POST['title'] ?? ''),
            'category' => cleanInput($_POST['category'] ?? ''),
            'subcategory' => cleanInput($_POST['subcategory'] ?? ''),
            'description' => cleanInput($_POST['description'] ?? ''),
            'delivery_time' => cleanInput($_POST['delivery_time'] ?? ''),
            'revisions_included' => cleanInput($_POST['revisions_included'] ?? ''),
            'price' => cleanInput($_POST['price'] ?? '')
        ];
        
        // Save data to session so form keeps values on error
        $_SESSION['service_creation']['data'] = array_merge($_SESSION['service_creation']['data'], $data);
        
        // Validation
        if (empty($data['title']) || strlen($data['title']) < 10 || strlen($data['title']) > 100) {
            $errors['title'] = 'Title must be 10-100 characters';
        }
        
        if (empty($data['category'])) {
            $errors['category'] = 'Category is required';
        }
        
        if (empty($data['subcategory'])) {
            $errors['subcategory'] = 'Subcategory is required';
        }
        
        if (empty($data['description']) || strlen($data['description']) < 100 || strlen($data['description']) > 2000) {
            $errors['description'] = 'Description must be 100-2000 characters';
        }
        
        if (empty($data['delivery_time']) || $data['delivery_time'] < 1 || $data['delivery_time'] > 90) {
            $errors['delivery_time'] = 'Delivery time must be 1-90 days';
        }
        
        if (!is_numeric($data['revisions_included']) || $data['revisions_included'] < 0 || $data['revisions_included'] > 999) {
            $errors['revisions_included'] = 'Revisions must be 0-999';
        }
        
        if (empty($data['price']) || $data['price'] < 5 || $data['price'] > 10000) {
            $errors['price'] = 'Price must be between $5 and $10,000';
        }
        
        if (empty($errors)) {
            $_SESSION['service_creation']['step'] = 2;
            $currentStep = 2;
        }
    }
    
    // Step 2: Upload Images
    if (isset($_POST['step2'])) {
        $uploadedImages = [];
        $uploadErrors = [];
        
        // Handle image uploads
        for ($i = 1; $i <= 3; $i++) {
            if (isset($_FILES["image_$i"]) && $_FILES["image_$i"]['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['jpg', 'jpeg', 'png'];
                $maxSize = 5 * 1024 * 1024; // 5MB
                
                $fileExt = strtolower(pathinfo($_FILES["image_$i"]['name'], PATHINFO_EXTENSION));
                $fileSize = $_FILES["image_$i"]['size'];
                
                if (!in_array($fileExt, $allowedTypes)) {
                    $uploadErrors[] = "Image $i: Only JPG, JPEG, PNG allowed";
                } elseif ($fileSize > $maxSize) {
                    $uploadErrors[] = "Image $i: File too large (max 5MB)";
                } else {
                    // Temporarily store in temp directory
                    $tempDir = 'uploads/temp/' . session_id();
                    if (!file_exists($tempDir)) {
                        mkdir($tempDir, 0777, true);
                    }
                    
                    $tempPath = $tempDir . "/image_$i." . $fileExt;
                    if (move_uploaded_file($_FILES["image_$i"]['tmp_name'], $tempPath)) {
                        $uploadedImages["image_$i"] = $tempPath;
                    }
                }
            }
        }
        
        if (empty($uploadedImages)) {
            $errors['images'] = 'At least one image is required';
        }
        
        if (!empty($uploadErrors)) {
            $errors['images'] = implode(', ', $uploadErrors);
        }

        $mainImage = $_POST['main_image'] ?? 'image_1';
        if (!isset($uploadedImages[$mainImage])) {
            $errors['main_image'] = 'Selected main image was not uploaded';
        }
        
        if (empty($errors)) {
            $_SESSION['service_creation']['data']['images'] = $uploadedImages;
            $_SESSION['service_creation']['data']['main_image'] = $_POST['main_image'] ?? 'image_1';
            $_SESSION['service_creation']['step'] = 3;
            $currentStep = 3;
        }
    }
    
    // Step 3: Confirm and Create
    if (isset($_POST['step3_confirm'])) {
        $data = $_SESSION['service_creation']['data'];
        
        // Generate service ID
        $serviceId = generateUniqueId();
        
        // Create permanent directory
        $serviceDir = 'uploads/services/' . $serviceId;
        if (!file_exists($serviceDir)) {
            mkdir($serviceDir, 0777, true);
        }
        
        // Move images to permanent location
        $imagePaths = [];
        $imageCount = 1;
        foreach ($data['images'] as $key => $tempPath) {
            if (file_exists($tempPath)) {
                $ext = pathinfo($tempPath, PATHINFO_EXTENSION);
                $permanentPath = $serviceDir . "/image_0$imageCount.$ext";
                rename($tempPath, $permanentPath);
                $imagePaths["image_$imageCount"] = $permanentPath;
                $imageCount++;
            }
        }
        
        // Clean up temp directory
        $tempDir = 'uploads/temp_' . session_id();
        if (file_exists($tempDir)) {
            rmdir($tempDir);
        }
        
        // Insert into database
        $stmt = $pdo->prepare("
            INSERT INTO services (service_id, freelancer_id, title, category, subcategory, description, 
                                  price, delivery_time, revisions_included, image_1, image_2, image_3, 
                                  status, featured_status, created_date)
            VALUES (:service_id, :freelancer_id, :title, :category, :subcategory, :description, 
                    :price, :delivery_time, :revisions_included, :image_1, :image_2, :image_3, 
                    'Active', 'No', NOW())
        ");
        
        $stmt->execute([
            'service_id' => $serviceId,
            'freelancer_id' => $_SESSION['user_id'],
            'title' => $data['title'],
            'category' => $data['category'],
            'subcategory' => $data['subcategory'],
            'description' => $data['description'],
            'price' => $data['price'],
            'delivery_time' => $data['delivery_time'],
            'revisions_included' => $data['revisions_included'],
            'image_1' => $imagePaths['image_1'] ?? null,
            'image_2' => $imagePaths['image_2'] ?? null,
            'image_3' => $imagePaths['image_3'] ?? null
        ]);
        
        // Clear session
        unset($_SESSION['service_creation']);
        
        $_SESSION['success_message'] = 'Service created successfully!';
        redirect('my-services.php');
    }
}


include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <h1 class="heading-primary">Create New Service</h1>
    
    <!-- Progress Indicator -->
    <div class="checkout-progress">
        <div class="checkout-step">
            <div class="step-circle <?php echo $currentStep >= 1 ? ($currentStep == 1 ? 'step-circle-active' : 'step-circle-completed') : 'step-circle-pending'; ?>">
                <?php echo $currentStep > 1 ? '' : '1'; ?>
            </div>
            <div class="step-label <?php echo $currentStep == 1 ? 'step-label-active' : ($currentStep > 1 ? 'step-label-completed' : 'step-label-pending'); ?>">
                Basic Information
            </div>
            <div class="step-connector <?php echo $currentStep > 1 ? 'step-connector-completed' : ''; ?>"></div>
        </div>
        
        <div class="checkout-step">
            <div class="step-circle <?php echo $currentStep >= 2 ? ($currentStep == 2 ? 'step-circle-active' : 'step-circle-completed') : 'step-circle-pending'; ?>">
                <?php echo $currentStep > 2 ? '' : '2'; ?>
            </div>
            <div class="step-label <?php echo $currentStep == 2 ? 'step-label-active' : ($currentStep > 2 ? 'step-label-completed' : 'step-label-pending'); ?>">
                Upload Images
            </div>
            <div class="step-connector <?php echo $currentStep > 2 ? 'step-connector-completed' : ''; ?>"></div>
        </div>
        
        <div class="checkout-step">
            <div class="step-circle <?php echo $currentStep == 3 ? 'step-circle-active' : 'step-circle-pending'; ?>">3</div>
            <div class="step-label <?php echo $currentStep == 3 ? 'step-label-active' : 'step-label-pending'; ?>">
                Review & Confirm
            </div>
        </div>
    </div>
    
    <?php if (!empty($errors)): ?>
        <div class="message-error">
            <strong>Please correct the following errors:</strong>
            <ul style="margin-top: 10px; margin-left: 20px;">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="service-form-layout">
        <?php if ($currentStep == 1): ?>
            <!-- Step 1: Basic Information -->
            <form method="POST" action="">
                <div class="form-section">
                    <h3>Service Details</h3>
                    
                    <div class="form-group">
                        <label for="title" class="form-label required">Service Title</label>
                        <input type="text" id="title" name="title" class="form-input" 
                               value="<?php echo htmlspecialchars($_SESSION['service_creation']['data']['title'] ?? ''); ?>" required>
                        <small class="text-muted">10-100 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="category" class="form-label required">Category</label>
                        <select id="category" name="category" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach (array_keys(getCategories()) as $cat): ?>
                                <option value="<?php echo $cat; ?>" 
                                        <?php echo ($_SESSION['service_creation']['data']['category'] ?? '') === $cat ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="subcategory" class="form-label required">Subcategory</label>
                        <select id="subcategory" name="subcategory" class="form-select" required>
                            <option value="">Select Subcategory</option>
                            <?php 
                            foreach (getCategories() as $cat => $subs): 
                                echo "<optgroup label='$cat'>";
                                foreach ($subs as $sub):
                                    $selected = ($_SESSION['service_creation']['data']['subcategory'] ?? '') === $sub ? 'selected' : '';
                                    echo "<option value='$sub' $selected>$sub</option>";
                                endforeach;
                                echo "</optgroup>";
                            endforeach;
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="description" class="form-label required">Description</label>
                        <textarea id="description" name="description" class="form-input" rows="6" required><?php echo htmlspecialchars($_SESSION['service_creation']['data']['description'] ?? ''); ?></textarea>
                        <small class="text-muted">100-2000 characters</small>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Pricing & Delivery</h3>
                    
                    <div class="form-group">
                        <label for="price" class="form-label required">Price (USD)</label>
                        <input type="number" id="price" name="price" class="form-input" min="5" max="10000" step="0.01"
                               value="<?php echo htmlspecialchars($_SESSION['service_creation']['data']['price'] ?? ''); ?>" required>
                        <small class="text-muted">$5 - $10,000</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="delivery_time" class="form-label required">Delivery Time (days)</label>
                        <input type="number" id="delivery_time" name="delivery_time" class="form-input" min="1" max="90"
                               value="<?php echo htmlspecialchars($_SESSION['service_creation']['data']['delivery_time'] ?? ''); ?>" required>
                        <small class="text-muted">1-90 days</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="revisions_included" class="form-label required">Revisions Included</label>
                        <input type="number" id="revisions_included" name="revisions_included" class="form-input" min="0" max="999"
                               value="<?php echo htmlspecialchars($_SESSION['service_creation']['data']['revisions_included'] ?? ''); ?>" required>
                        <small class="text-muted">0-999 (999 = unlimited)</small>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="step1" class="btn btn-primary">Continue to Images</button>
                </div>
            </form>
            
        <?php elseif ($currentStep == 2): ?>
            <!-- Step 2: Upload Images -->
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-section">
                    <h3>Service Images</h3>
                    <p class="text-muted">Upload 1-3 images (JPG, JPEG, PNG, max 5MB each)</p>
                    
                    <div class="image-upload-container">
                        <div class="form-group">
                            <label for="image_1" class="form-label required">Image 1 (Required)</label>
                            <input type="file" id="image_1" name="image_1" class="form-input" accept=".jpg,.jpeg,.png" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="image_2" class="form-label">Image 2 (Optional)</label>
                            <input type="file" id="image_2" name="image_2" class="form-input" accept=".jpg,.jpeg,.png">
                        </div>
                        
                        <div class="form-group">
                            <label for="image_3" class="form-label">Image 3 (Optional)</label>
                            <input type="file" id="image_3" name="image_3" class="form-input" accept=".jpg,.jpeg,.png">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Main Image</label>
                            <div>
                                <label><input type="radio" name="main_image" value="image_1" checked> Image 1</label>
                                <label style="margin-left: 20px;"><input type="radio" name="main_image" value="image_2"> Image 2</label>
                                <label style="margin-left: 20px;"><input type="radio" name="main_image" value="image_3"> Image 3</label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="?reset=1" class="btn btn-secondary" onclick="return confirm('Go back? Images will be lost.')">Back</a>
                    <button type="submit" name="step2" class="btn btn-primary">Continue to Review</button>
                </div>
            </form>
            
        <?php elseif ($currentStep == 3): ?>
            <!-- Step 3: Review & Confirm -->
            <div class="card">
                <h3 class="card-header">Review Your Service</h3>
                <div class="card-body">
                    <?php $data = $_SESSION['service_creation']['data']; ?>
                    
                    <p><strong>Title:</strong> <?php echo htmlspecialchars($data['title']); ?></p>
                    <p><strong>Category:</strong> <?php echo htmlspecialchars($data['category']); ?> > <?php echo htmlspecialchars($data['subcategory']); ?></p>
                    <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($data['description'])); ?></p>
                    <p><strong>Price:</strong> <?php echo formatPrice($data['price']); ?></p>
                    <p><strong>Delivery Time:</strong> <?php echo $data['delivery_time']; ?> days</p>
                    <p><strong>Revisions:</strong> <?php echo $data['revisions_included'] == 999 ? 'Unlimited' : $data['revisions_included']; ?></p>
                    <p><strong>Images Uploaded:</strong> <?php echo count($data['images']); ?></p>
                </div>
            </div>
            
            <form method="POST" action="">
                <div class="form-actions">
                    <a href="?reset=1" class="btn btn-secondary" onclick="return confirm('Start over? All data will be lost.')">Start Over</a>
                    <button type="submit" name="step3_confirm" class="btn btn-success">Publish Service</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>

<?php 
// Handle reset
if (isset($_GET['reset'])) {
    unset($_SESSION['service_creation']);
    redirect('create-service.php');
}

include 'footer.php'; 
?>