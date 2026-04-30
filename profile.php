<?php
require_once 'db.inc.php';
require_once 'functions.php';

$pdo = createConnection();

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$pageTitle = 'My Profile';
$errors = [];
$success = '';

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :user_id");
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$user = $stmt->fetch();

// Get freelancer statistics if user is freelancer
$stats = [];
if (isFreelancer()) {
    $stats = getFreelancerStats($pdo, $_SESSION['user_id']);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = cleanInput($_POST['first_name'] ?? '');
    $lastName = cleanInput($_POST['last_name'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $phone = cleanInput($_POST['phone'] ?? '');
    $country = cleanInput($_POST['country'] ?? '');
    $city = cleanInput($_POST['city'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Freelancer-specific fields
    $professionalTitle = cleanInput($_POST['professional_title'] ?? '');
    $bio = cleanInput($_POST['bio'] ?? '');
    $skills = cleanInput($_POST['skills'] ?? '');
    $yearsExperience = cleanInput($_POST['years_of_experience'] ?? '');
    
    // Validation
    if (empty($firstName) || strlen($firstName) < 2 || strlen($firstName) > 50) {
        $errors['first_name'] = 'First name must be 2-50 characters';
    }
    
    if (empty($lastName) || strlen($lastName) < 2 || strlen($lastName) > 50) {
        $errors['last_name'] = 'Last name must be 2-50 characters';
    }
    
    if (empty($email) || !validateEmail($email)) {
        $errors['email'] = 'Please enter a valid email address';
    } elseif ($email !== $user['email']) {
        // Check if new email already exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email AND user_id != :user_id");
        $stmt->execute(['email' => $email, 'user_id' => $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Email already in use';
        }
    }
    
    if (empty($phone) || !preg_match('/^\d{10}$/', $phone)) {
        $errors['phone'] = 'Phone number must be exactly 10 digits';
    }
    
    // Password change validation
    if (!empty($newPassword)) {
        if (empty($currentPassword)) {
            $errors['current_password'] = 'Current password required to set new password';
        } elseif (!password_verify($currentPassword, $user['password'])) {
            $errors['current_password'] = 'Current password is incorrect';
        } elseif (!validatePassword($newPassword)) {
            $errors['new_password'] = 'Password must be at least 8 characters with 1 uppercase, 1 lowercase, 1 number, and 1 special character';
        } elseif ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match';
        }
    }
    
    // Freelancer validations
    if (isFreelancer()) {
        if (empty($professionalTitle) || strlen($professionalTitle) < 10 || strlen($professionalTitle) > 100) {
            $errors['professional_title'] = 'Professional title must be 10-100 characters';
        }
        
        if (empty($bio) || strlen($bio) < 50 || strlen($bio) > 500) {
            $errors['bio'] = 'Bio must be 50-500 characters';
        }
        
        if (!empty($skills) && strlen($skills) > 200) {
            $errors['skills'] = 'Skills must be max 200 characters';
        }
        
        if (!empty($yearsExperience) && (!is_numeric($yearsExperience) || $yearsExperience < 0 || $yearsExperience > 50)) {
            $errors['years_of_experience'] = 'Years of experience must be 0-50';
        }
    }
    
    // Handle profile photo upload
    $photoPath = $user['profile_photo'];
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['jpg', 'jpeg', 'png'];
        $maxSize = 2 * 1024 * 1024; // 2MB
        
        $fileExt = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
        $fileSize = $_FILES['profile_photo']['size'];
        
        if (!in_array($fileExt, $allowedTypes)) {
            $errors['profile_photo'] = 'Only JPG, JPEG, and PNG files allowed';
        } elseif ($fileSize > $maxSize) {
            $errors['profile_photo'] = 'File size must not exceed 2MB';
        } else {
            $uploadDir = 'uploads/profiles/' . $_SESSION['user_id'];
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $photoPath = $uploadDir . '/profile_photo.' . $fileExt;
            
            // Delete old photo if exists
            if (!empty($user['profile_photo']) && file_exists($user['profile_photo'])) {
                unlink($user['profile_photo']);
            }
            
            if (!move_uploaded_file($_FILES['profile_photo']['tmp_name'], $photoPath)) {
                $errors['profile_photo'] = 'Failed to upload photo';
            }
        }
    }
    
    // If no errors, update database
    if (empty($errors)) {
        $updateSql = "UPDATE users SET 
                      first_name = :first_name,
                      last_name = :last_name,
                      email = :email,
                      phone = :phone,
                      country = :country,
                      city = :city,
                      profile_photo = :profile_photo";
        
        $params = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'country' => $country,
            'city' => $city,
            'profile_photo' => $photoPath
        ];
        
        // Add freelancer fields
        if (isFreelancer()) {
            $updateSql .= ", professional_title = :professional_title,
                           bio = :bio,
                           skills = :skills,
                           years_of_experience = :years_of_experience";
            $params['professional_title'] = $professionalTitle;
            $params['bio'] = $bio;
            $params['skills'] = $skills;
            $params['years_of_experience'] = $yearsExperience ?: null;
        }
        
        // Update password if provided
        if (!empty($newPassword)) {
            $updateSql .= ", password = :password";
            $params['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }
        
        $updateSql .= " WHERE user_id = :user_id";
        $params['user_id'] = $_SESSION['user_id'];
        
        $stmt = $pdo->prepare($updateSql);
        $stmt->execute($params);
        
        // Update session data
        $_SESSION['first_name'] = $firstName;
        $_SESSION['last_name'] = $lastName;
        $_SESSION['email'] = $email;
        $_SESSION['profile_photo'] = $photoPath;
        
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        $success = 'Profile updated successfully!';
    }
}

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <h1 class="heading-primary">My Profile</h1>
    
    <?php if (!empty($success)): ?>
        <div class="message-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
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
    
    <div class="profile-page-layout">
        <div class="profile-left-column">
            <!-- Profile Card -->
            <div class="profile-card-large">
                <img src="<?php echo htmlspecialchars($user['profile_photo'] ?? 'uploads/default-avatar.jpg'); ?>" 
                     alt="Profile Photo" class="profile-photo-large"
                     onerror="this.src='uploads/default-avatar.jpg'">
                
                <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                <div><?php echo htmlspecialchars($user['email']); ?></div>
                
                <span class="role-badge <?php echo isClient() ? 'role-badge-client' : 'role-badge-freelancer'; ?>" 
                      style="margin-top: 10px; display: inline-block;">
                    <?php echo htmlspecialchars($user['role']); ?>
                </span>
                
                <div class="member-since">
                    Member since <?php echo formatDate($user['registration_date']); ?>
                </div>
            </div>
            
            <!-- Statistics Card (Freelancers Only) -->
            <?php if (isFreelancer()): ?>
                <div class="card">
                    <h3 class="card-header">Statistics</h3>
                    <div class="statistics-card" style="padding: 15px;">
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
            <?php endif; ?>
        </div>
        
        <div class="profile-right-column">
            <form method="POST" enctype="multipart/form-data">
                <!-- Account Information -->
                <div class="form-section">
                    <h3>Account Information</h3>
                    
                    <div class="form-group">
                        <label for="email" class="form-label required">Email</label>
                        <input type="email" id="email" name="email" class="form-input" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-input">
                        <small class="text-muted">Required if changing password</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-input">
                        <small class="text-muted">Min 8 chars: 1 upper, 1 lower, 1 number, 1 special char</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input">
                    </div>
                </div>
                
                <!-- Personal Information -->
                <div class="form-section">
                    <h3>Personal Information</h3>
                    
                    <div class="form-group">
                        <label for="first_name" class="form-label required">First Name</label>
                        <input type="text" id="first_name" name="first_name" class="form-input" 
                               value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name" class="form-label required">Last Name</label>
                        <input type="text" id="last_name" name="last_name" class="form-input" 
                               value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone" class="form-label required">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-input" 
                               value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="country" class="form-label required">Country</label>
                        <select id="country" name="country" class="form-select" required>
                            <?php foreach (getCountries() as $country): ?>
                                <option value="<?php echo $country; ?>" 
                                        <?php echo $user['country'] === $country ? 'selected' : ''; ?>>
                                    <?php echo $country; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="city" class="form-label required">City</label>
                        <input type="text" id="city" name="city" class="form-input" 
                               value="<?php echo htmlspecialchars($user['city']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="profile_photo" class="form-label">Profile Photo</label>
                        <input type="file" id="profile_photo" name="profile_photo" class="form-input" 
                               accept=".jpg,.jpeg,.png">
                        <small class="text-muted">JPG, JPEG, or PNG, max 2MB, min 300x300px</small>
                    </div>
                </div>
                
                <!-- Professional Information (Freelancers Only) -->
                <?php if (isFreelancer()): ?>
                    <div class="form-section">
                        <h3>Professional Information</h3>
                        
                        <div class="form-group">
                            <label for="professional_title" class="form-label required">Professional Title</label>
                            <input type="text" id="professional_title" name="professional_title" class="form-input" 
                                   value="<?php echo htmlspecialchars($user['professional_title'] ?? ''); ?>" 
                                   placeholder="e.g., Full Stack Web Developer" required>
                            <small class="text-muted">10-100 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="bio" class="form-label required">Bio / Description</label>
                            <textarea id="bio" name="bio" class="form-input" rows="5" required><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            <small class="text-muted">50-500 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="skills" class="form-label">Skills</label>
                            <input type="text" id="skills" name="skills" class="form-input" 
                                   value="<?php echo htmlspecialchars($user['skills'] ?? ''); ?>" 
                                   placeholder="PHP, MySQL, JavaScript, HTML, CSS">
                            <small class="text-muted">Comma-separated, max 200 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="years_experience" class="form-label">Years of Experience</label>
                            <input type="number" id="years_experience" name="years_of_experience" class="form-input" 
                                   value="<?php echo htmlspecialchars($user['years_of_experience'] ?? ''); ?>" 
                                   min="0" max="50">
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>