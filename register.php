<?php
require_once 'db.inc.php';
require_once 'functions.php';

$pdo = createConnection();

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Register';
$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $formData['first_name'] = cleanInput($_POST['first_name'] ?? '');
    $formData['last_name'] = cleanInput($_POST['last_name'] ?? '');
    $formData['email'] = cleanInput($_POST['email'] ?? '');
    $formData['phone'] = cleanInput($_POST['phone'] ?? '');
    $formData['country'] = cleanInput($_POST['country'] ?? '');
    $formData['city'] = cleanInput($_POST['city'] ?? '');
    $formData['role'] = cleanInput($_POST['role'] ?? '');
    $formData['bio'] = cleanInput($_POST['bio'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $ageVerification = isset($_POST['age_verification']);
    
    // Validation
    if (empty($formData['first_name']) || strlen($formData['first_name']) < 2 || strlen($formData['first_name']) > 50) {
        $errors['first_name'] = 'First name must be 2-50 characters';
    }
    
    if (empty($formData['last_name']) || strlen($formData['last_name']) < 2 || strlen($formData['last_name']) > 50) {
        $errors['last_name'] = 'Last name must be 2-50 characters';
    }
    
    if (empty($formData['email']) || !validateEmail($formData['email'])) {
        $errors['email'] = 'Please enter a valid email address';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email");
        $stmt->execute(['email' => $formData['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Email already registered';
        }
    }
    
    if (empty($password) || !validatePassword($password)) {
        $errors['password'] = 'Password must be at least 8 characters with 1 uppercase, 1 lowercase, 1 number, and 1 special character';
    }
    
    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match';
    }
    
    if (empty($formData['phone']) || !preg_match('/^\d{10}$/', $formData['phone'])) {
        $errors['phone'] = 'Phone number must be exactly 10 digits';
    }
    
    if (empty($formData['country'])) {
        $errors['country'] = 'Please select a country';
    }
    
    if (empty($formData['city'])) {
        $errors['city'] = 'City is required';
    }
    
    if (empty($formData['role']) || !in_array($formData['role'], ['Client', 'Freelancer'])) {
        $errors['role'] = 'Please select an account type';
    }
    
    if ($formData['role'] === 'Freelancer' && (empty($formData['bio']) || strlen($formData['bio']) > 500)) {
        $errors['bio'] = 'Bio is required for freelancers (max 500 characters)';
    }
    
    if (!$ageVerification) {
        $errors['age_verification'] = 'You must confirm you are 18+ years old';
    }
    
    // If no errors, create account
    if (empty($errors)) {
        $userId = generateUniqueId();
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (user_id, first_name, last_name, email, password, phone, country, city, role, bio, status, registration_date)
            VALUES (:user_id, :first_name, :last_name, :email, :password, :phone, :country, :city, :role, :bio, 'Active', NOW())
        ");
        
        $stmt->execute([
            'user_id' => $userId,
            'first_name' => $formData['first_name'],
            'last_name' => $formData['last_name'],
            'email' => $formData['email'],
            'password' => $hashedPassword,
            'phone' => $formData['phone'],
            'country' => $formData['country'],
            'city' => $formData['city'],
            'role' => $formData['role'],
            'bio' => $formData['bio']
        ]);
        
        $_SESSION['success_message'] = 'Account created successfully! Please login.';
        redirect('login.php');
    }
}

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <div class="form-container">
        <h1 class="heading-primary text-center">Create Your Account</h1>
        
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
        
        <form method="POST" action="">
            <div class="form-section">
                <h3>Personal Information</h3>
                
                <div class="form-group">
                    <label for="first_name" class="form-label required">First Name</label>
                    <input type="text" id="first_name" name="first_name" class="form-input <?php echo isset($errors['first_name']) ? 'error' : ''; ?>" 
                           value="<?php echo htmlspecialchars($formData['first_name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="last_name" class="form-label required">Last Name</label>
                    <input type="text" id="last_name" name="last_name" class="form-input <?php echo isset($errors['last_name']) ? 'error' : ''; ?>" 
                           value="<?php echo htmlspecialchars($formData['last_name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label required">Email</label>
                    <input type="email" id="email" name="email" class="form-input <?php echo isset($errors['email']) ? 'error' : ''; ?>" 
                           value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="phone" class="form-label required">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-input <?php echo isset($errors['phone']) ? 'error' : ''; ?>" 
                           value="<?php echo htmlspecialchars($formData['phone'] ?? ''); ?>" placeholder="10 digits" required>
                </div>
                
                <div class="form-group">
                    <label for="country" class="form-label required">Country</label>
                    <select id="country" name="country" class="form-select <?php echo isset($errors['country']) ? 'error' : ''; ?>" required>
                        <option value="">Select Country</option>
                        <?php foreach (getCountries() as $country): ?>
                            <option value="<?php echo $country; ?>" <?php echo ($formData['country'] ?? '') === $country ? 'selected' : ''; ?>>
                                <?php echo $country; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="city" class="form-label required">City</label>
                    <input type="text" id="city" name="city" class="form-input <?php echo isset($errors['city']) ? 'error' : ''; ?>" 
                           value="<?php echo htmlspecialchars($formData['city'] ?? ''); ?>" required>
                </div>
            </div>
            
            <div class="form-section">
                <h3>Account Security</h3>
                
                <div class="form-group">
                    <label for="password" class="form-label required">Password</label>
                    <input type="password" id="password" name="password" class="form-input <?php echo isset($errors['password']) ? 'error' : ''; ?>" required>
                    <small class="text-muted">Min 8 characters, 1 uppercase, 1 lowercase, 1 number, 1 special character</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="form-label required">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input <?php echo isset($errors['confirm_password']) ? 'error' : ''; ?>" required>
                </div>
            </div>
            
            <div class="form-section">
                <h3>Account Type</h3>
                
                <div class="form-group">
                    <label class="form-label required">I want to:</label>
                    <div style="margin-top: 10px;">
                        <label style="display: block; margin-bottom: 10px;">
                            <input type="radio" name="role" value="Client" class="form-radio" 
                                   <?php echo ($formData['role'] ?? '') === 'Client' ? 'checked' : ''; ?>> 
                            Hire freelancers (Client)
                        </label>
                        <label style="display: block;">
                            <input type="radio" name="role" value="Freelancer" class="form-radio" 
                                   <?php echo ($formData['role'] ?? '') === 'Freelancer' ? 'checked' : ''; ?>> 
                            Offer my services (Freelancer)
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="bio" class="form-label">Bio / About (<?php echo ($formData['role'] ?? '') === 'Freelancer' ? 'Required for Freelancers' : 'Optional'; ?>)</label>
                    <textarea id="bio" name="bio" class="form-input <?php echo isset($errors['bio']) ? 'error' : ''; ?>" 
                              rows="4" maxlength="500"><?php echo htmlspecialchars($formData['bio'] ?? ''); ?></textarea>
                    <small class="text-muted">Max 500 characters</small>
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center;">
                        <input type="checkbox" name="age_verification" class="form-checkbox" 
                               <?php echo isset($_POST['age_verification']) ? 'checked' : ''; ?>>
                        <span class="required">I am 18+ years old</span>
                    </label>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Create Account</button>
            </div>
        </form>
        
        <p class="text-center" style="margin-top: 20px;">
            Already have an account? <a href="login.php">Login here</a>
        </p>
    </div>
</main>

<?php include 'footer.php'; ?>