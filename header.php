<?php
// Header component for all pages
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Freelance Marketplace</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="styles1.css">
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">Freelance Marketplace</a>
            
            <div class="search-bar">
                <form action="browse-services.php" method="GET">
                    <input type="text" name="search" placeholder="Search services..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button type="submit">Search</button>
                </form>
            </div>
            
            <div class="auth-controls">
                <?php if (isLoggedIn()): ?>
                    <a href="profile.php" class="profile-card <?php echo isClient() ? 'profile-card-client' : 'profile-card-freelancer'; ?>">
                        <img src="<?php echo $_SESSION['profile_photo'] ?? 'uploads/default-avatar.jpg'; ?>" 
                             alt="Profile" class="profile-photo" onerror="this.src='uploads/default-avatar.jpg'">
                        <div class="profile-info">
                            <span class="profile-name"><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></span>
                            <span class="role-badge <?php echo isClient() ? 'role-badge-client' : 'role-badge-freelancer'; ?>">
                                <?php echo htmlspecialchars($_SESSION['role']); ?>
                            </span>
                        </div>
                    </a>
                    
                    <?php if (isClient() || isFreelancer()): ?>
                        <a href="cart.php" class="cart-icon-container">
                            <svg class="cart-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <?php if (getCartCount() > 0): ?>
                                <span class="cart-badge"><?php echo getCartCount(); ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                    
                    <a href="logout.php" class="auth-link">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="auth-link">Login</a>
                    <a href="register.php" class="auth-link">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    
    <div class="page-wrapper">