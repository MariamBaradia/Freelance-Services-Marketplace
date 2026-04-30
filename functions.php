<?php
/**
 * Helper Functions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session timeout - only for logged-in users
$timeout = 86400; // 24 hours

if (isset($_SESSION['user_id'])) {
    // User is logged in - check inactivity
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        // Session expired
        session_destroy();
        header("Location: login.php?message=Session expired. Please login again.");
        exit();
    }
    // Update last activity time
    $_SESSION['last_activity'] = time();
}

//keep track of session timeout
// Set session timeout to 1 hour
$timeout = 3600;

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_destroy();
    redirect('login.php');
} else {
    $_SESSION['last_activity'] = time();
}

/**
 * Generate unique 10-digit ID
 */
function generateUniqueId() {
    return str_pad(rand(0, 9999999999), 10, '0', STR_PAD_RIGHT);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is client
 */
function isClient() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Client';
}

/**
 * Check if user is freelancer
 */
function isFreelancer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Freelancer';
}

/*
  Redirect to a page
 */
function redirect($page) {
    header("Location: $page");
    exit();
}

/**
 * Sanitize input
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    return $data;
}

function cleanInputNoHtml($data) {
    $data = trim($data);
    $data = stripslashes($data);
    return $data;
}

/**
 * Validate email format
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate password complexity
 */
function validatePassword($password) {
    // Min 8 chars, 1 upper, 1 lower, 1 number, 1 special char
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&_-])[A-Za-z\d@$!%*?&_-]{8,}$/', $password);
}

/**
 * Format price
 */
function formatPrice($price) {
    return '$' . number_format($price, 2);
}

/**
 * Format date
 */
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function formatDateTime($dateTime) {
    return date('Y-M-d H:i:s', strtotime($dateTime));
}

/**
 * Calculate service fee (5%)
 */
function calculateServiceFee($price) {
    return $price * 0.05;
}

/**
 * Get cart count
 */
function getCartCount() {
    return isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
}

/**
 * Upload file
 */
function uploadFile($file, $uploadDir, $allowedTypes = [], $maxSize = 5242880) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    // Check file size
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File too large'];
    }
    
    // Check file type
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!empty($allowedTypes) && !in_array($fileExt, $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    // Create directory if not exists
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Generate unique filename
    $fileName = uniqid() . '_' . basename($file['name']);
    $filePath = $uploadDir . '/' . $fileName;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        return ['success' => true, 'path' => $filePath, 'filename' => $fileName];
    }
    
    return ['success' => false, 'message' => 'Failed to save file'];
}

/**
 * Get order statistics for freelancer
 */
function getFreelancerStats($pdo, $freelancerId) {
    $stats = [
        'total_services' => 0,
        'active_services' => 0,
        'featured_services' => 0,
        'total_orders' => 0
    ];
    
    // Total services
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM services WHERE freelancer_id = :freelancer_id");
    $stmt->execute(['freelancer_id' => $freelancerId]);
    $stats['total_services'] = $stmt->fetch()['count'];
    
    // Active services
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM services WHERE freelancer_id = :freelancer_id AND status = 'Active'");
    $stmt->execute(['freelancer_id' => $freelancerId]);
    $stats['active_services'] = $stmt->fetch()['count'];
    
    // Featured services
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM services WHERE freelancer_id = :freelancer_id AND featured_status = 'Yes'");
    $stmt->execute(['freelancer_id' => $freelancerId]);
    $stats['featured_services'] = $stmt->fetch()['count'];
    
    // Total completed orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE freelancer_id = :freelancer_id AND status = 'Completed'");
    $stmt->execute(['freelancer_id' => $freelancerId]);
    $stats['total_orders'] = $stmt->fetch()['count'];
    
    return $stats;
}

/**
 * Get all categories
 */
function getCategories() {
    return [
        'Programming & Tech' => [
            'Web Development ',
            'Mobile App Development ',
            'WordPress',
            'E-commerce Development',
            'Bug Fixes'
        ],
        'Design & Creative' => [
            'Logo Design',
            'Brand Identity',
            'Web Design',
            'Graphic Design',
            'Illustration',
            'UI/UX Design'
        ],
        'Writing & Translation' => [
            'Article Writing',
            'Copywriting',
            'Proofreading',
            'Translation',
            'Technical Writing'
        ],
        'Digital Marketing' => [
            'SEO',
            'Social Media Marketing',
            'Email Marketing',
            'Content Marketing',
            'PPC Advertising'
        ],
        'Video & Animation' => [
            'Video Editing',
            'Animation',
            'Whiteboard Animation',
            'Video Production'
        ]
    ];
}

/**
 * Get countries list
 */
function getCountries() {
    return [
        'United States', 'Canada', 'United Kingdom', 'Australia', 
        'Germany', 'France', 'Spain', 'Italy', 'Netherlands',
        'India', 'Pakistan', 'Bangladesh', 'China', 'Japan',
        'Brazil', 'Mexico', 'Argentina','Palestine', 'South Africa',
        'Jordan', 'Egypt', 'UAE', 'Saudi Arabia','Kuwait', 'Qatar', 
        'Bahrain','Syria', 'Lebanon', 'Oman', 'Iraq', 'Morocco', 
        'Tunisia', 'Algeria',  'libya', 'Sudan', 'Yemen'
    ];
}

?>