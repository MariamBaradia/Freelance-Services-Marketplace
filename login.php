<?php
require_once 'db.inc.php';
require_once 'functions.php';
$pdo = createConnection();

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Login';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInputNoHtml($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $errors[] = 'Please enter both email and password';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email AND status = 'Active'");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['profile_photo'] = $user['profile_photo'];
            
            // Redirect based on role
            if ($user['role'] === 'Client') {
                redirect('browse-services.php');
            } else {
                redirect('my-services.php');
            }
        } else {
            $errors[] = 'Invalid email or password';
        }
    }
}

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <div class="form-container" style="max-width: 400px;">
        <h1 class="heading-primary text-center">Login to Your Account</h1>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="message-success">
                <?php 
                echo $_SESSION['success_message']; 
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['message'])): ?>
            <div class="message-error">
                <?php 
                echo $_GET['message']; 
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="message-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="email" class="form-label required">Email</label>
                <input type="email" id="email" name="email" class="form-input" 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label required">Password</label>
                <input type="password" id="password" name="password" class="form-input" required>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" name="remember_me" class="form-checkbox">
                    Remember Me (Placeholder)
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 20px;">Login</button>
        </form>
        
        <p class="text-center" style="margin-top: 20px;">
            <a href="#">Forgot password?</a>
        </p>
        
        <p class="text-center" style="margin-top: 10px;">
            Don't have an account? <a href="register.php">Sign up</a>
        </p>
        
        <div style="margin-top: 30px; padding: 15px; background-color: #f8f9fa; border-radius: 4px;">
            <strong>Test Accounts:</strong><br>
            <small>Client: alice.client@example.com / Client@123<br>
            Freelancer: omar.design@example.com / Freelancer@123</small>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>