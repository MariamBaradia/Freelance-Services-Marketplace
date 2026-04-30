<?php
// Navigation component
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navigation">
    <ul>
        <li><a href="index.php" class="nav-link <?php echo $currentPage == 'index.php' ? 'nav-link-active' : ''; ?>">Home</a></li>
        <li><a href="browse-services.php" class="nav-link <?php echo $currentPage == 'browse-services.php' ? 'nav-link-active' : ''; ?>">Browse Services</a></li>
        
        <?php if (!isLoggedIn()): ?>
            <li><a href="login.php" class="nav-link <?php echo $currentPage == 'login.php' ? 'nav-link-active' : ''; ?>">Login</a></li>
            <li><a href="register.php" class="nav-link <?php echo $currentPage == 'register.php' ? 'nav-link-active' : ''; ?>">Sign Up</a></li>
        <?php else: ?>
            <?php if (isClient()): ?>
                <li><a href="cart.php" class="nav-link <?php echo $currentPage == 'cart.php' ? 'nav-link-active' : ''; ?>">Shopping Cart</a></li>
                <li><a href="my-orders.php" class="nav-link <?php echo $currentPage == 'my-orders.php' ? 'nav-link-active' : ''; ?>">My Orders</a></li>
            <?php elseif (isFreelancer()): ?>
                <li><a href="my-services.php" class="nav-link <?php echo $currentPage == 'my-services.php' ? 'nav-link-active' : ''; ?>">My Services</a></li>
                <li><a href="create-service.php" class="nav-link <?php echo $currentPage == 'create-service.php' ? 'nav-link-active' : ''; ?>">Create Service</a></li>
                <li><a href="my-orders.php" class="nav-link <?php echo $currentPage == 'my-orders.php' ? 'nav-link-active' : ''; ?>">My Orders</a></li>
            <?php endif; ?>
            <li><a href="profile.php" class="nav-link <?php echo $currentPage == 'profile.php' ? 'nav-link-active' : ''; ?>">My Profile</a></li>
            <li><a href="logout.php" class="nav-link">Logout</a></li>
        <?php endif; ?>
    </ul>
</nav>
