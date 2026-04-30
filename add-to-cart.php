<?php
require_once 'Service.php';
require_once 'db.inc.php';
require_once 'functions.php';

$pdo = createConnection();  
// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['error_message'] = 'Please login to add items to cart';
    redirect('login.php');
}

// Get service ID and action
$serviceId = cleanInput($_POST['service_id'] ?? '');
$action = cleanInput($_POST['action'] ?? 'add');

if (empty($serviceId)) {
    $_SESSION['error_message'] = 'Invalid service';
    redirect('browse-services.php');
}

// Fetch service details
$stmt = $pdo->prepare("
    SELECT s.*, CONCAT(u.first_name, ' ', u.last_name) as freelancer_name
    FROM services s
    JOIN users u ON s.freelancer_id = u.user_id
    WHERE s.service_id = :service_id AND s.status = 'Active'
");
$stmt->execute(['service_id' => $serviceId]);
$serviceData = $stmt->fetch();

if (!$serviceData) {
    $_SESSION['error_message'] = 'Service not found or inactive';
    redirect('browse-services.php');
}

// Check if user is the service owner
if ($serviceData['freelancer_id'] === $_SESSION['user_id']) {
    $_SESSION['error_message'] = 'You cannot purchase your own service';
    redirect('service-detail.php?id=' . $serviceId);
}

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Check if service already in cart
$alreadyInCart = false;
foreach ($_SESSION['cart'] as $cartItem) {
    if ($cartItem->getServiceId() === $serviceId) {
        $alreadyInCart = true;
        break;
    }
}

if ($alreadyInCart) {
    $_SESSION['error_message'] = 'Service already in cart';
    redirect('service-detail.php?id=' . $serviceId);
}

// Create Service object and add to cart
$service = new Service($serviceData);
$_SESSION['cart'][] = $service;

$_SESSION['success_message'] = 'Service added to cart successfully!';

// Redirect based on action
if ($action === 'order_now') {
    redirect('checkout.php');
} else {
    redirect('service-detail.php?id=' . $serviceId);
}
?>