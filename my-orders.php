<?php
require_once 'db.inc.php';
require_once 'functions.php';
$pdo = createConnection();
// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$pageTitle = 'My Orders';

// Get filter
$statusFilter = cleanInput($_GET['status'] ?? '');

// Build query based on role
if (isClient()) {
    $sql = "SELECT o.*, CONCAT(u.first_name, ' ', u.last_name) as other_party_name
            FROM orders o
            JOIN users u ON o.freelancer_id = u.user_id
            WHERE o.client_id = :user_id";
} else {
    $sql = "SELECT o.*, CONCAT(u.first_name, ' ', u.last_name) as other_party_name
            FROM orders o
            JOIN users u ON o.client_id = u.user_id
            WHERE o.freelancer_id = :user_id";
}

$params = ['user_id' => $_SESSION['user_id']];

if (!empty($statusFilter)) {
    $sql .= " AND o.status = :status";
    $params['status'] = $statusFilter;
}

$sql .= " ORDER BY o.order_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <h1 class="heading-primary">My Orders</h1>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="message-success">
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>
    
    <!-- Filter Bar -->
    <div class="filter-bar">
        <form method="GET" action="" style="display: flex; gap: 15px; align-items: center;">
            <label>Filter by Status:</label>
            <select name="status" class="form-select" style="width: 200px;">
                <option value="">All Orders</option>
                <option value="Pending" <?php echo $statusFilter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="In Progress" <?php echo $statusFilter === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                <option value="Delivered" <?php echo $statusFilter === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                <option value="Completed" <?php echo $statusFilter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="Cancelled" <?php echo $statusFilter === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                <option value="Revision Requested" <?php echo $statusFilter === 'Revision Requested' ? 'selected' : ''; ?>>Revision Requested</option>
            </select>
            <button type="submit" class="btn btn-primary">Apply Filter</button>
            <?php if (!empty($statusFilter)): ?>
                <a href="my-orders.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <!-- Orders Table -->
    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📦</div>
            <div class="empty-state-message">No orders found</div>
            <p class="text-muted">
                <?php if (isClient()): ?>
                    Start browsing services to place your first order
                <?php else: ?>
                    You haven't received any orders yet
                <?php endif; ?>
            </p>
            <?php if (isClient()): ?>
                <a href="browse-services.php" class="btn btn-primary" style="margin-top: 20px;">Browse Services</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Service</th>
                    <th><?php echo isClient() ? 'Freelancer' : 'Client'; ?></th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Order Date</th>
                    <th>Expected Delivery</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>
                            <a href="order-details.php?id=<?php echo $order['order_id']; ?>" 
                               style="color: #007bff; font-weight: 600;">
                                #<?php echo htmlspecialchars($order['order_id']); ?>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($order['service_title']); ?></td>
                        <td><?php echo htmlspecialchars($order['other_party_name']); ?></td>
                        <td><strong><?php echo formatPrice($order['price']); ?></strong></td>
                        <td>
                            <?php
                            $statusClass = 'status-pending';
                            switch ($order['status']) {
                                case 'In Progress': $statusClass = 'status-in-progress'; break;
                                case 'Delivered': $statusClass = 'status-active'; break;
                                case 'Completed': $statusClass = 'status-completed'; break;
                                case 'Cancelled': $statusClass = 'status-cancelled'; break;
                            }
                            ?>
                            <span class="badge <?php echo $statusClass; ?>">
                                <?php echo htmlspecialchars($order['status']); ?>
                            </span>
                        </td>
                        <td><?php echo formatDate($order['order_date']); ?></td>
                        <td><?php echo formatDate($order['expected_delivery']); ?></td>
                        <td>
                            <a href="order-details.php?id=<?php echo $order['order_id']; ?>" 
                               class="btn btn-sm btn-primary">View Details</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>