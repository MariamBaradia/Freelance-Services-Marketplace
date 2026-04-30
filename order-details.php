<?php
require_once 'db.inc.php';
require_once 'functions.php';
$pdo = createConnection();
// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$orderId = cleanInput($_GET['id'] ?? '');
$pageTitle = 'Order Details';

// Fetch order details
$stmt = $pdo->prepare("
    SELECT o.*, 
           s.category, s.image_1,
           CONCAT(client.first_name, ' ', client.last_name) as client_name,
           client.email as client_email, client.profile_photo as client_photo,
           CONCAT(freelancer.first_name, ' ', freelancer.last_name) as freelancer_name,
           freelancer.email as freelancer_email, freelancer.profile_photo as freelancer_photo
    FROM orders o
    JOIN services s ON o.service_id = s.service_id
    JOIN users client ON o.client_id = client.user_id
    JOIN users freelancer ON o.freelancer_id = freelancer.user_id
    WHERE o.order_id = :order_id
      AND (o.client_id = :user_id OR o.freelancer_id = :user_id)
");
$stmt->execute(['order_id' => $orderId, 'user_id' => $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['error_message'] = 'Order not found';
    redirect('my-orders.php');
}

$isClient = ($order['client_id'] === $_SESSION['user_id']);
$isFreelancer = ($order['freelancer_id'] === $_SESSION['user_id']);

// Handle Start Working (Freelancer: Pending → In Progress)
if (isset($_POST['start_working']) && $isFreelancer && $order['status'] === 'Pending') {
    $stmt = $pdo->prepare("UPDATE orders SET status = 'In Progress' WHERE order_id = :order_id");
    $stmt->execute(['order_id' => $orderId]);
    $_SESSION['success_message'] = 'Order status updated to In Progress';
    redirect('order-details.php?id=' . $orderId);
}

// Handle Upload Delivery (Freelancer: In Progress/Revision Requested → Delivered)
if (isset($_POST['upload_delivery']) && $isFreelancer) {
    $deliveryMessage = cleanInput($_POST['delivery_message'] ?? '');
    $errors = [];
    
    if (empty($deliveryMessage) || strlen($deliveryMessage) < 50 || strlen($deliveryMessage) > 500) {
        $errors[] = 'Delivery message must be 50-500 characters';
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE orders SET 
                status = 'Delivered',
                deliverable_notes = :notes,
                completion_date = NOW()
            WHERE order_id = :order_id
        ");
        $stmt->execute([
            'notes' => $deliveryMessage,
            'order_id' => $orderId
        ]);
        
        $_SESSION['success_message'] = 'Delivery uploaded successfully';
        redirect('order-details.php?id=' . $orderId);
    }
}

// Handle Mark as Completed (Client: Delivered → Completed)
if (isset($_POST['mark_completed']) && $isClient && $order['status'] === 'Delivered') {
    $stmt = $pdo->prepare("
        UPDATE orders SET 
            status = 'Completed',
            completion_date = NOW()
        WHERE order_id = :order_id
    ");
    $stmt->execute(['order_id' => $orderId]);
    
    $_SESSION['success_message'] = 'Order marked as completed';
    redirect('order-details.php?id=' . $orderId);
}

$usedRevisions = 0;
// Handle Request Revision (Client: Delivered → Revision Requested)
if (isset($_POST['request_revision']) && $isClient && $order['status'] === 'Delivered') {
    $revisionNotes = cleanInput($_POST['revision_notes'] ?? '');
    $errors = [];
    
    // Check if revisions available
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as used FROM revision_requests 
        WHERE order_id = :order_id 
    ");
    $stmt->execute(['order_id' => $orderId]);
    $usedRevisions = $stmt->fetch()['used'] ?? 0;
    
    if ($order['revisions_included'] != 999 && $usedRevisions >= $order['revisions_included']) {
        $errors[] = 'No revisions remaining';
    }
    
    if (empty($revisionNotes) || strlen($revisionNotes) < 50 || strlen($revisionNotes) > 500) {
        $errors[] = 'Revision notes must be 50-500 characters';
    }
    
    if (empty($errors)) {
        // Insert revision request
        $stmt = $pdo->prepare("
            INSERT INTO revision_requests (order_id, revision_notes, request_status, request_date)
            VALUES (:order_id, :notes, 'New', NOW())
        ");
        $stmt->execute([
            'order_id' => $orderId,
            'notes' => $revisionNotes
        ]);
        
        // Update order status
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Revision Requested' WHERE order_id = :order_id");
        $stmt->execute(['order_id' => $orderId]);
        
        $_SESSION['success_message'] = 'Revision request submitted';
        redirect('order-details.php?id=' . $orderId);
    }
}

// Handle Accept Revision (Freelancer)
if (isset($_POST['accept_revision']) && $isFreelancer) {
    $revisionId = cleanInput($_POST['revision_id'] ?? '');
    
    $stmt = $pdo->prepare("
        UPDATE revision_requests SET 
            request_status = 'Accepted',
            response_date = NOW()
        WHERE revision_id = :revision_id AND order_id = :order_id
    ");
    $stmt->execute(['revision_id' => $revisionId, 'order_id' => $orderId]);
    

    
    $_SESSION['success_message'] = 'Revision accepted - please upload revised work';
    redirect('order-details.php?id=' . $orderId);
}

// Handle Reject Revision (Freelancer)
if (isset($_POST['reject_revision']) && $isFreelancer) {
    $revisionId = cleanInput($_POST['revision_id'] ?? '');
    $response = cleanInput($_POST['rejection_reason'] ?? '');
    
    if (!empty($response) && strlen($response) >= 50) {
        $stmt = $pdo->prepare("
            UPDATE revision_requests SET 
                request_status = 'Rejected',
                response_date = NOW(),
                freelancer_response = :response
            WHERE revision_id = :revision_id AND order_id = :order_id
        ");
        $stmt->execute([
            'revision_id' => $revisionId,
            'response' => $response,
            'order_id' => $orderId
        ]);
        
        
        // Update order back to Delivered
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered' WHERE order_id = :order_id");
        $stmt->execute(['order_id' => $orderId]);
        
        $_SESSION['success_message'] = 'Revision rejected';
        redirect('order-details.php?id=' . $orderId);
    }
}

// Handle Cancel Order (Client: Pending only)
if (isset($_POST['cancel_order']) && $isClient && $order['status'] === 'Pending') {
    $cancellationReason = cleanInput($_POST['cancellation_reason'] ?? '');
    
    $stmt = $pdo->prepare("
        UPDATE orders SET 
            status = 'Cancelled',
            cancellation_date = NOW(),
            cancellation_reason = :reason
        WHERE order_id = :order_id
    ");
    $stmt->execute([
        'reason' => $cancellationReason,
        'order_id' => $orderId
    ]);
    
    $_SESSION['success_message'] = 'Order cancelled successfully';
    redirect('order-details.php?id=' . $orderId);
}

// Fetch revision history
$stmt = $pdo->prepare("
    SELECT * FROM revision_requests 
    WHERE order_id = :order_id 
    ORDER BY request_date DESC
");
$stmt->execute(['order_id' => $orderId]);
$revisions = $stmt->fetchAll();

// Count revision stats
$totalRequests = count($revisions);
$acceptedCount = 0;
$rejectedCount = 0;
$pendingCount = 0;

foreach ($revisions as $rev) {
    if ($rev['request_status'] === 'Accepted') $acceptedCount++;
    if ($rev['request_status'] === 'Rejected') $rejectedCount++;
    if ($rev['request_status'] === 'New') $pendingCount++;
}

$revisionsRemaining = $order['revisions_included'] == 999 ? '∞' : max(0, $order['revisions_included'] - $totalRequests);

// Refresh order data
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = :order_id");
$stmt->execute(['order_id' => $orderId]);
$order = array_merge($order, $stmt->fetch());

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <h1 class="heading-primary">Order Details</h1>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="message-success">
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($errors) && !empty($errors)): ?>
        <div class="message-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <!-- Order Header -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 style="margin: 0;">Order #<?php echo htmlspecialchars($order['order_id']); ?></h2>
                <p class="text-muted" style="margin-top: 5px;">Placed on <?php echo formatDate($order['order_date']); ?></p>
            </div>
            <div>
                <?php
                $statusClass = 'status-pending';
                switch ($order['status']) {
                    case 'In Progress': $statusClass = 'status-in-progress'; break;
                    case 'Delivered': $statusClass = 'status-active'; break;
                    case 'Completed': $statusClass = 'status-completed'; break;
                    case 'Cancelled': $statusClass = 'status-cancelled'; break;
                }
                ?>
                <span class="badge <?php echo $statusClass; ?>" style="font-size: 16px; padding: 8px 16px;">
                    <?php echo htmlspecialchars($order['status']); ?>
                </span>
            </div>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-top: 30px;">
        <!-- Left Column -->
        <div>
            <!-- Service Information -->
            <div class="card">
                <h3 class="card-header">Service Information</h3>
                <div style="display: flex; gap: 20px; align-items: start;">
                    <img src="<?php echo htmlspecialchars($order['image_1']); ?>" 
                         alt="Service" style="width: 150px; height: 110px; object-fit: cover; border-radius: 4px;"
                         onerror="this.src='uploads/placeholder.jpg'">
                    <div style="flex: 1;">
                        <h4 style="margin: 0 0 10px 0;"><?php echo htmlspecialchars($order['service_title']); ?></h4>
                        <p><strong>Category:</strong> <?php echo htmlspecialchars($order['category']); ?></p>
                        <p><strong>Delivery Time:</strong> <?php echo $order['delivery_time']; ?> days</p>
                        <p><strong>Revisions Included:</strong> 
                            <?php echo $order['revisions_included'] == 999 ? 'Unlimited' : $order['revisions_included']; ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Client/Freelancer Info -->
            <div class="card">
                <h3 class="card-header"><?php echo $isClient ? 'Freelancer' : 'Client'; ?> Information</h3>
                <div class="freelancer-info-card">
                    <img src="<?php echo htmlspecialchars($isClient ? $order['freelancer_photo'] : $order['client_photo']); ?>" 
                         alt="Profile" class="freelancer-photo-large"
                         onerror="this.src='uploads/default-avatar.jpg'">
                    <div class="freelancer-details">
                        <strong><?php echo htmlspecialchars($isClient ? $order['freelancer_name'] : $order['client_name']); ?></strong>
                        <div class="text-muted" style="font-size: 14px;">
                            <?php echo htmlspecialchars($isClient ? $order['freelancer_email'] : $order['client_email']); ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Service Requirements -->
            <div class="card">
                <h3 class="card-header">Service Requirements</h3>
                <div class="card-body">
                    <p style="white-space: pre-line;"><?php echo htmlspecialchars($order['requirements']); ?></p>
                    
                    <?php if (!empty($order['special_instructions'])): ?>
                        <h4 style="margin-top: 20px;">Special Instructions:</h4>
                        <p><?php echo htmlspecialchars($order['special_instructions']); ?></p>
                    <?php endif; ?>
                    
                    <?php if (!empty($order['preferred_deadline'])): ?>
                        <p style="margin-top: 10px;">
                            <strong>Preferred Deadline:</strong> <?php echo formatDate($order['preferred_deadline']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php
                    // Fetch requirement files
                    $stmt = $pdo->prepare("SELECT * FROM file_attachments WHERE order_id = :order_id AND file_type = 'requirement' ORDER BY upload_timestamp");
                    $stmt->execute(['order_id' => $orderId]);
                    $requirementFiles = $stmt->fetchAll();
                    ?>
                    
                    <?php if (!empty($requirementFiles)): ?>
                        <h4 style="margin-top: 20px;">Uploaded Requirement Files:</h4>
                        <?php foreach ($requirementFiles as $file): ?>
                            <div class="file-item">
                                <div class="file-icon <?php 
                                    $ext = strtolower(pathinfo($file['original_filename'], PATHINFO_EXTENSION));
                                    if (in_array($ext, ['pdf'])) echo 'file-icon-pdf';
                                    elseif (in_array($ext, ['doc', 'docx'])) echo 'file-icon-doc';
                                    elseif (in_array($ext, ['jpg', 'jpeg', 'png'])) echo 'file-icon-img';
                                    elseif (in_array($ext, ['zip'])) echo 'file-icon-zip';
                                    else echo 'file-icon-generic';
                                ?>">
                                    <?php echo strtoupper($ext); ?>
                                </div>
                                <div class="file-info">
                                    <a href="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                       class="file-name" download target="_blank">
                                        <?php echo htmlspecialchars($file['original_filename']); ?>
                                    </a>
                                    <div class="file-size">
                                        <?php echo number_format($file['file_size'] / 1024, 2); ?> KB
                                    </div>
                                    <div class="file-date">
                                        Uploaded: <?php echo formatDate($file['upload_timestamp']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Deliverables (if delivered) -->
            <?php if ($order['status'] === 'Delivered' || $order['status'] === 'Completed' || $order['status'] === 'Revision Requested'): ?>
                <div class="card">
                    <h3 class="card-header">Deliverables</h3>
                    <div class="card-body">
                        <?php if (!empty($order['deliverable_notes'])): ?>
                            <p><strong>Delivery Message:</strong></p>
                            <p style="white-space: pre-line;"><?php echo htmlspecialchars($order['deliverable_notes']); ?></p>
                            
                            <?php if (!empty($order['completion_date'])): ?>
                                <p class="text-muted" style="margin-top: 10px;">
                                    Delivered on <?php echo formatDate($order['completion_date']); ?>
                                </p>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="text-muted">No delivery message provided yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Revision History -->
            <?php if (!empty($revisions)): ?>
                <div class="revision-history-card">
                    <h3>Revision History</h3>
                    
                    <div class="revision-summary">
                        <div class="revision-stat">
                            <span class="revision-stat-number"><?php echo $totalRequests; ?></span>
                            <span class="revision-stat-label">Total Requests</span>
                        </div>
                        <div class="revision-stat revision-stat-accepted">
                            <span class="revision-stat-number"><?php echo $acceptedCount; ?></span>
                            <span class="revision-stat-label">Accepted</span>
                        </div>
                        <div class="revision-stat revision-stat-rejected">
                            <span class="revision-stat-number"><?php echo $rejectedCount; ?></span>
                            <span class="revision-stat-label">Rejected</span>
                        </div>
                        <div class="revision-stat revision-stat-pending">
                            <span class="revision-stat-number"><?php echo $pendingCount; ?></span>
                            <span class="revision-stat-label">Pending</span>
                        </div>
                        <div class="revision-stat">
                            <span class="revision-stat-number"><?php echo $revisionsRemaining; ?></span>
                            <span class="revision-stat-label">Remaining</span>
                        </div>
                    </div>
                    
                    <table style="margin-top: 20px;">
                        <thead>
                            <tr>
                                <th>Request #</th>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Response</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($revisions as $index => $rev): ?>
                                <tr>
                                    <td><?php echo count($revisions) - $index; ?></td>
                                    <td><?php echo formatDate($rev['request_date']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($rev['revision_notes'], 0, 50)) . '...'; ?></td>
                                    <td>
                                        <span class="badge <?php 
                                            echo $rev['request_status'] === 'Accepted' ? 'status-active' : 
                                                ($rev['request_status'] === 'Rejected' ? 'status-cancelled' : 'status-pending'); 
                                        ?>">
                                            <?php echo $rev['request_status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($rev['request_status'] !== 'New'): ?>
                                            <?php echo formatDate($rev['response_date']); ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
            <!-- Cancellation Info -->
            <?php if ($order['status'] === 'Cancelled'): ?>
                <div class="card">
                    <h3 class="card-header">Cancellation Information</h3>
                    <div class="card-body">
                        <p><strong>Cancelled on:</strong> <?php echo formatDate($order['cancellation_date']); ?></p>
                        <?php if (!empty($order['cancellation_reason'])): ?>
                            <p><strong>Reason:</strong></p>
                            <p><?php echo htmlspecialchars($order['cancellation_reason']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Right Column - Order Summary & Actions -->
        <div>
            <!-- Order Summary -->
            <div class="order-summary-card">
                <h3>Order Summary</h3>
                
                <div class="summary-row summary-total">
                    <span>Total Amount:</span>
                    <span><?php echo formatPrice($order['price']); ?></span>
                </div>
                <small class="text-muted" style="display: block; margin-top: 10px;">Includes 5% service fee</small>
                
                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #dee2e6;">
                    <p><strong>Expected Delivery:</strong><br>
                       <?php echo formatDate($order['expected_delivery']); ?></p>
                    
                    <?php if (!empty($order['completion_date'])): ?>
                        <p style="margin-top: 10px;"><strong>Actual Delivery:</strong><br>
                           <?php echo formatDate($order['completion_date']); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($order['status'] === 'Completed'): ?>
                        <p style="margin-top: 10px;"><strong>Completed:</strong><br>
                           <?php echo formatDate($order['completion_date']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Actions Card -->
            <div class="card" style="margin-top: 20px;">
                <h3 class="card-header">Actions</h3>
                <div class="card-body">
                    
                    <?php if ($isFreelancer && $order['status'] === 'Pending'): ?>
                        <!-- Freelancer: Start Working -->
                        <form method="POST" action="">
                            <button type="submit" name="start_working" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;">
                                Start Working
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if ($isFreelancer && ($order['status'] === 'In Progress' || $order['status'] === 'Revision Requested')): ?>
                        <!-- Freelancer: Upload Delivery -->
                        <form method="POST" action="">
                            <div class="form-group">
                                <label class="form-label required">Delivery Message</label>
                                <textarea name="delivery_message" class="form-input" rows="4" required 
                                          placeholder="Describe what you've completed..."></textarea>
                                <small class="text-muted">50-500 characters</small>
                            </div>
                            <button type="submit" name="upload_delivery" class="btn btn-success" style="width: 100%;">
                                Upload Delivery
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if ($isClient && $order['status'] === 'Delivered'): ?>
                        <!-- Client: Mark as Completed -->
                        <form method="POST" action="" onsubmit="return confirm('Mark this order as completed? This action cannot be undone.')">
                            <button type="submit" name="mark_completed" class="btn btn-success" style="width: 100%; margin-bottom: 10px;">
                                Mark as Completed
                            </button>
                        </form>
                        
                        <!-- Client: Request Revision -->
                        <?php if ($order['revisions_included'] == 999 || $usedRevisions < $order['revisions_included']): ?>
                            <details style="margin-top: 10px;">
                                <summary class="btn btn-secondary" style="width: 100%; cursor: pointer;">Request Revision</summary>
                                <form method="POST" action="" style="margin-top: 15px;">
                                    <div class="form-group">
                                        <label class="form-label required">Revision Notes</label>
                                        <textarea name="revision_notes" class="form-input" rows="4" required
                                                  placeholder="Describe what needs to be revised..."></textarea>
                                        <small class="text-muted">50-500 characters. Remaining: <?php echo $revisionsRemaining; ?></small>
                                    </div>
                                    <label style="display: block; margin-bottom: 10px;">
                                        <input type="checkbox" required>
                                        I understand this counts toward my revision limit
                                    </label>
                                    <button type="submit" name="request_revision" class="btn btn-primary" style="width: 100%;">
                                        Submit Revision Request
                                    </button>
                                </form>
                            </details>
                        <?php else: ?>
                            <p class="text-muted" style="margin-top: 10px;">No revisions remaining</p>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php if ($isFreelancer && $order['status'] === 'Revision Requested'): ?>
                        <!-- Freelancer: Respond to Revision -->
                        <?php
                        $stmt = $pdo->prepare("SELECT * FROM revision_requests WHERE order_id = :order_id AND request_status = 'New' ORDER BY request_date DESC LIMIT 1");
                        $stmt->execute(['order_id' => $orderId]);
                        $pendingRevision = $stmt->fetch();
                        ?>
                        
                        <?php if ($pendingRevision): ?>
                            <div style="background: #fff3cd; padding: 15px; border-radius: 4px; margin-bottom: 15px;">
                                <strong>Revision Requested:</strong>
                                <p style="margin-top: 10px;"><?php echo htmlspecialchars($pendingRevision['revision_notes']); ?></p>
                            </div>
                            
                            <form method="POST" action="">
                                <input type="hidden" name="revision_id" value="<?php echo $pendingRevision['revision_id']; ?>">
                                <button type="submit" name="accept_revision" class="btn btn-success" style="width: 100%; margin-bottom: 10px;">
                                    Accept & Upload Revised Work
                                </button>
                            </form>
                            
                            <details>
                                <summary class="btn btn-danger" style="width: 100%; cursor: pointer;">Reject Revision</summary>
                                <form method="POST" action="" style="margin-top: 15px;">
                                    <input type="hidden" name="revision_id" value="<?php echo $pendingRevision['revision_id']; ?>">
                                    <div class="form-group">
                                        <label class="form-label required">Rejection Reason</label>
                                        <textarea name="rejection_reason" class="form-input" rows="3" required
                                                  placeholder="Explain why this revision is unreasonable..."></textarea>
                                    </div>
                                    <button type="submit" name="reject_revision" class="btn btn-danger" style="width: 100%;">
                                        Reject Revision
                                    </button>
                                </form>
                            </details>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php if ($isClient && $order['status'] === 'Pending'): ?>
                        <!-- Client: Cancel Order -->
                        <details style="margin-top: 10px;">
                            <summary class="btn btn-danger" style="width: 100%; cursor: pointer;">Cancel Order</summary>
                            <form method="POST" action="" style="margin-top: 15px;" 
                                  onsubmit="return confirm('Cancel this order? This action cannot be undone.')">
                                <div class="form-group">
                                    <label class="form-label">Cancellation Reason (Optional)</label>
                                    <textarea name="cancellation_reason" class="form-input" rows="3"></textarea>
                                </div>
                                <button type="submit" name="cancel_order" class="btn btn-danger" style="width: 100%;">
                                    Confirm Cancellation
                                </button>
                            </form>
                        </details>
                    <?php endif; ?>
                    
                    <?php if ($order['status'] === 'Cancelled' || $order['status'] === 'Completed'): ?>
                        <p class="text-muted">No actions available for this order.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>