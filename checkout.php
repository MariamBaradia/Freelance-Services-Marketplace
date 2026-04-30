<?php
require_once 'Service.php';
require_once 'db.inc.php';
require_once 'functions.php';
$pdo = createConnection();

// Check if user is logged in and cart has items
if (!isLoggedIn()) {
    $_SESSION['error_message'] = 'Please login to checkout';
    redirect('login.php');
}

if (empty($_SESSION['cart'])) {
    $_SESSION['error_message'] = 'Your cart is empty';
    redirect('cart.php');
}

$pageTitle = 'Checkout';

// Initialize checkout session
if (!isset($_SESSION['checkout'])) {
    $_SESSION['checkout'] = [
        'step' => 1,
        'requirements' => [],
        'payment' => []
    ];
}

$currentStep = $_SESSION['checkout']['step'];
$errors = [];

// Validate all services are still active
$invalidServices = [];
foreach ($_SESSION['cart'] as $index => $service) {
    $stmt = $pdo->prepare("SELECT status FROM services WHERE service_id = :service_id");
    $stmt->execute(['service_id' => $service->getServiceId()]);
    $result = $stmt->fetch();
    
    if (!$result || $result['status'] !== 'Active') {
        $invalidServices[] = $service->getTitle();
        unset($_SESSION['cart'][$index]);
    }
}

if (!empty($invalidServices)) {
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    $_SESSION['error_message'] = 'Some services are no longer available: ' . implode(', ', $invalidServices);
    if (empty($_SESSION['cart'])) {
        redirect('browse-services.php');
    }
}

// Handle Step 1: Service Requirements
if (isset($_POST['step1_submit'])) {
    $allRequirementsFilled = true;
    
    foreach ($_SESSION['cart'] as $index => $service) {
        $serviceId = $service->getServiceId();
        $requirements = cleanInput($_POST["requirements_$serviceId"] ?? '');
        $instructions = cleanInput($_POST["instructions_$serviceId"] ?? '');
        $deadline = cleanInput($_POST["deadline_$serviceId"] ?? '');
        
        // Validate requirements
        if (empty($requirements) || strlen($requirements) < 50 || strlen($requirements) > 1000) {
            $errors["requirements_$serviceId"] = 'Requirements must be 50-1000 characters';
            $allRequirementsFilled = false;
        }
        
        if (!empty($instructions) && strlen($instructions) > 500) {
            $errors["instructions_$serviceId"] = 'Instructions max 500 characters';
            $allRequirementsFilled = false;
        }
        
        if (!empty($deadline)) {
            $deadlineDate = strtotime($deadline);
            $minDate = strtotime('+' . $service->getDeliveryTime() . ' days');
            if ($deadlineDate < $minDate) {
                $errors["deadline_$serviceId"] = 'Deadline must be at least ' . $service->getDeliveryTime() . ' days from now';
                $allRequirementsFilled = false;
            }
        }
        
        // Handle file uploads (up to 3 files)
        $uploadedFiles = [];
        for ($i = 1; $i <= 3; $i++) {
            $fileKey = "file_{$i}_{$serviceId}";
            if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'zip'];
                $maxSize = 10 * 1024 * 1024; // 10MB
                
                $fileExt = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
                $fileSize = $_FILES[$fileKey]['size'];
                $fileName = $_FILES[$fileKey]['name'];
                
                if (!in_array($fileExt, $allowedTypes)) {
                    $errors["file_$serviceId"] = "File $i: Only PDF, DOC, DOCX, TXT, JPG, PNG, ZIP allowed";
                    $allRequirementsFilled = false;
                } elseif ($fileSize > $maxSize) {
                    $errors["file_$serviceId"] = "File $i: Maximum size 10MB";
                    $allRequirementsFilled = false;
                } else {
                    // Temporarily store in session directory
                    $tempDir = 'uploads/temp_checkout_' . session_id();
                    if (!file_exists($tempDir)) {
                        mkdir($tempDir, 0777, true);
                    }
                    
                    $tempPath = $tempDir . '/' . time() . '_' . $i . '_' . basename($fileName);
                    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $tempPath)) {
                        $uploadedFiles[] = [
                            'temp_path' => $tempPath,
                            'original_name' => $fileName,
                            'size' => $fileSize,
                        ];
                    }
                }
            }
        }
        
        // Store in session
        $_SESSION['checkout']['requirements'][$serviceId] = [
            'requirements' => $requirements,
            'instructions' => $instructions,
            'deadline' => $deadline,
            'files' => $uploadedFiles
        ];
    }
    
    if ($allRequirementsFilled && empty($errors)) {
        $_SESSION['checkout']['step'] = 2;
        $currentStep = 2;
    }
}

// Handle Step 2: Payment Information
if (isset($_POST['step2_submit'])) {
    $payment = [
        'payment_method' => cleanInput($_POST['payment_method'] ?? 'Credit Card'),
        'card_number' => cleanInput($_POST['card_number'] ?? ''),
        'cardholder_name' => cleanInput($_POST['cardholder_name'] ?? ''),
        'expiry_date' => cleanInput($_POST['expiry_date'] ?? ''),
        'cvv' => cleanInput($_POST['cvv'] ?? ''),
        'address_line1' => cleanInput($_POST['address_line1'] ?? ''),
        'address_line2' => cleanInput($_POST['address_line2'] ?? ''),
        'city' => cleanInput($_POST['city'] ?? ''),
        'state' => cleanInput($_POST['state'] ?? ''),
        'postal_code' => cleanInput($_POST['postal_code'] ?? ''),
        'country' => cleanInput($_POST['country'] ?? '')
    ];
    
    // Validate payment method
    if (!in_array($payment['payment_method'], ['Credit Card', 'PayPal', 'Bank Transfer'])) {
        $errors['payment_method'] = 'Invalid payment method';
    }
    
    // Validate credit card details only if Credit Card is selected
    if ($payment['payment_method'] === 'Credit Card') {
        if (empty($payment['card_number']) || !preg_match('/^\d{16}$/', $payment['card_number'])) {
            $errors['card_number'] = 'Card number must be 16 digits';
        }
        
        if (empty($payment['cardholder_name']) || strlen($payment['cardholder_name']) < 2) {
            $errors['cardholder_name'] = 'Cardholder name required';
        }
        
        if (empty($payment['cvv']) || !preg_match('/^\d{3}$/', $payment['cvv'])) {
            $errors['cvv'] = 'CVV must be 3 digits';
        }
    }
    
    // Billing address required for all payment methods
    if (empty($payment['address_line1']) || empty($payment['city']) || empty($payment['country'])) {
        $errors['address'] = 'Complete billing address required';
    }
    
    if (empty($errors)) {
        $_SESSION['checkout']['payment'] = $payment;
        $_SESSION['checkout']['step'] = 3;
        $currentStep = 3;
    }
}

// Handle Step 3: Place Order
if (isset($_POST['place_order']) && isset($_POST['terms_agree'])) {
    $transactionId = 'TXN' . time() . rand(1000, 9999);
    $createdOrders = [];
    
    try {
        $pdo->beginTransaction();
        
        foreach ($_SESSION['cart'] as $service) {
            $orderId = generateUniqueId();
            $serviceId = $service->getServiceId();
            $requirements = $_SESSION['checkout']['requirements'][$serviceId];
            
            // Calculate dates
            $expectedDelivery = date('Y-m-d', strtotime('+' . $service->getDeliveryTime() . ' days'));
            
            // Insert order
            $stmt = $pdo->prepare("
                INSERT INTO orders (
                    order_id, client_id, freelancer_id, service_id,
                    service_title, price, delivery_time, revisions_included,
                    requirements, deliverable_notes, 
                    status, payment_method,  order_date, expected_delivery
                ) VALUES (
                    :order_id, :client_id, :freelancer_id, :service_id,
                    :service_title, :price, :delivery_time, :revisions_included,
                    :requirements, :deliverable_notes, 
                    'Pending', :payment_method, NOW(), :expected_delivery
                )
            ");
            
            $billingAddress = implode(', ', array_filter([
                $_SESSION['checkout']['payment']['address_line1'],
                $_SESSION['checkout']['payment']['address_line2'],
                $_SESSION['checkout']['payment']['city'],
                $_SESSION['checkout']['payment']['state'],
                $_SESSION['checkout']['payment']['postal_code'],
                $_SESSION['checkout']['payment']['country']
            ]));
            
            $totalAmount = $service->getTotalWithFee();
            
            $stmt->execute([
                'order_id' => $orderId,
                'client_id' => $_SESSION['user_id'],
                'freelancer_id' => $service->getFreelancerId(),
                'service_id' => $serviceId,
                'service_title' => $service->getTitle(),
                'price' => $totalAmount,  // Store total in 'price' column
                'delivery_time' => $service->getDeliveryTime(),
                'revisions_included' => $service->getRevisionsIncluded(),
                'requirements' => $requirements['requirements'],
                'deliverable_notes' => $requirements['instructions'],
                'payment_method' => $_SESSION['checkout']['payment']['payment_method'],
                'expected_delivery' => $expectedDelivery
            ]);
            
            // Handle file uploads
            if (!empty($requirements['files'])) {
                $orderDir = 'uploads/orders/' . $orderId . '/requirements';
                if (!file_exists($orderDir)) {
                    mkdir($orderDir, 0777, true);
                }
                
                foreach ($requirements['files'] as $fileInfo) {
                    // Move file to permanent location
                    $permanentPath = $orderDir . '/' . basename($fileInfo['temp_path']);
                    if (rename($fileInfo['temp_path'], $permanentPath)) {
                        // Insert file record
                        $stmt = $pdo->prepare("
                            INSERT INTO file_attachments 
                            (order_id, file_path, original_filename, file_size, file_type, upload_timestamp)
                            VALUES (:order_id, :file_path, :original_filename, :file_size, 'requirement', NOW())
                        ");
                        $stmt->execute([
                            'order_id' => $orderId,
                            'file_path' => $permanentPath,
                            'original_filename' => $fileInfo['original_name'],
                            'file_size' => $fileInfo['size']
                        ]);
                    }
                }
            }
            
            $createdOrders[] = $orderId;
        }
        
        // Clean up temp directory
        $tempDir = 'uploads/temp_checkout_' . session_id();
        if (file_exists($tempDir)) {
            array_map('unlink', glob("$tempDir/*"));
            rmdir($tempDir);
        }
        
        $pdo->commit();
        
        // Clear cart and checkout session
        unset($_SESSION['cart']);
        unset($_SESSION['checkout']);
        
        // Redirect to success page
        $_SESSION['order_success'] = $createdOrders;
        redirect('order-success.php');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $errors['order'] = 'Failed to create orders. Please try again.';
    }
}

// Calculate totals
$subtotal = 0;
$serviceFee = 0;
foreach ($_SESSION['cart'] as $service) {
    $subtotal += $service->getPrice();
    $serviceFee += $service->calculateServiceFee();
}
$total = $subtotal + $serviceFee;

include 'header.php';
?>

<?php include 'nav.php'; ?>

<main class="main-content">
    <h1 class="heading-primary">Checkout</h1>
    
    <!-- Progress Indicator -->
    <div class="checkout-progress">
        <div class="checkout-step">
            <div class="step-circle <?php echo $currentStep >= 1 ? ($currentStep == 1 ? 'step-circle-active' : 'step-circle-completed') : 'step-circle-pending'; ?>">
                <?php echo $currentStep > 1 ? '' : '1'; ?>
            </div>
            <div class="step-label <?php echo $currentStep == 1 ? 'step-label-active' : ($currentStep > 1 ? 'step-label-completed' : 'step-label-pending'); ?>">
                Service Requirements
            </div>
            <div class="step-connector <?php echo $currentStep > 1 ? 'step-connector-completed' : ''; ?>"></div>
        </div>
        
        <div class="checkout-step">
            <div class="step-circle <?php echo $currentStep >= 2 ? ($currentStep == 2 ? 'step-circle-active' : 'step-circle-completed') : 'step-circle-pending'; ?>">
                <?php echo $currentStep > 2 ? '' : '2'; ?>
            </div>
            <div class="step-label <?php echo $currentStep == 2 ? 'step-label-active' : ($currentStep > 2 ? 'step-label-completed' : 'step-label-pending'); ?>">
                Payment Information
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
            <strong>Please correct the following:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if ($currentStep == 1): ?>
        <!-- Step 1: Service Requirements -->
        <form method="POST" action="" enctype="multipart/form-data">
            <h2 class="heading-secondary">Provide Requirements for Each Service</h2>
            
            <?php foreach ($_SESSION['cart'] as $service): ?>
                <div class="service-requirement-card">
                    <div class="service-requirement-header">
                        <div>
                            <h3 class="requirement-service-title"><?php echo htmlspecialchars($service->getTitle()); ?></h3>
                            <p class="text-muted">Freelancer: <?php echo htmlspecialchars($service->getFreelancerName()); ?> | 
                               Price: <?php echo $service->getFormattedPrice(); ?> | 
                               Delivery: <?php echo $service->getFormattedDelivery(); ?></p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">Service Requirements</label>
                        <textarea name="requirements_<?php echo $service->getServiceId(); ?>" 
                                  class="form-input" rows="5" required><?php echo htmlspecialchars($_SESSION['checkout']['requirements'][$service->getServiceId()]['requirements'] ?? ''); ?></textarea>
                        <small class="text-muted">50-1000 characters - Be specific about what you need</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Special Instructions (Optional)</label>
                        <textarea name="instructions_<?php echo $service->getServiceId(); ?>" 
                                  class="form-input" rows="3"><?php echo htmlspecialchars($_SESSION['checkout']['requirements'][$service->getServiceId()]['instructions'] ?? ''); ?></textarea>
                        <small class="text-muted">Max 500 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Preferred Deadline (Optional)</label>
                        <input type="date" name="deadline_<?php echo $service->getServiceId(); ?>" 
                               class="form-input" 
                               min="<?php echo date('Y-m-d', strtotime('+' . $service->getDeliveryTime() . ' days')); ?>"
                               value="<?php echo htmlspecialchars($_SESSION['checkout']['requirements'][$service->getServiceId()]['deadline'] ?? ''); ?>">
                        <small class="text-muted">Must be at least <?php echo $service->getDeliveryTime(); ?> days from today</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Upload Requirements Files (Optional - Up to 3 files)</label>
                        <div class="file-upload-area">
                            <p style="margin-bottom: 15px;">📎 Upload relevant documents, images, or files</p>
                            
                            <div class="form-group">
                                <label for="file_1_<?php echo $service->getServiceId(); ?>" style="font-size: 14px;">File 1:</label>
                                <input type="file" id="file_1_<?php echo $service->getServiceId(); ?>" 
                                       name="file_1_<?php echo $service->getServiceId(); ?>" 
                                       class="form-input" 
                                       accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.zip">
                            </div>
                            
                            <div class="form-group">
                                <label for="file_2_<?php echo $service->getServiceId(); ?>" style="font-size: 14px;">File 2:</label>
                                <input type="file" id="file_2_<?php echo $service->getServiceId(); ?>" 
                                       name="file_2_<?php echo $service->getServiceId(); ?>" 
                                       class="form-input" 
                                       accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.zip">
                            </div>
                            
                            <div class="form-group">
                                <label for="file_3_<?php echo $service->getServiceId(); ?>" style="font-size: 14px;">File 3:</label>
                                <input type="file" id="file_3_<?php echo $service->getServiceId(); ?>" 
                                       name="file_3_<?php echo $service->getServiceId(); ?>" 
                                       class="form-input" 
                                       accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.zip">
                            </div>
                            
                            <small class="text-muted">Allowed: PDF, DOC, DOCX, TXT, JPG, PNG, ZIP (Max 10MB each)</small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="form-actions">
                <a href="cart.php" class="btn btn-secondary">Back to Cart</a>
                <button type="submit" name="step1_submit" class="btn btn-primary">Continue to Payment</button>
            </div>
        </form>
        
    <?php elseif ($currentStep == 2): ?>
        <!-- Step 2: Payment Information -->
        <form method="POST" action="">
            <h2 class="heading-secondary">Payment Information</h2>
            <p class="text-muted" style="margin-bottom: 20px;">This is a simulated payment for educational purposes only.</p>
            
            <div class="form-section">
                <h3>Payment Method</h3>
                <div class="payment-method-options">
                    <label class="payment-method-option <?php echo ($_SESSION['checkout']['payment']['payment_method'] ?? 'Credit Card') === 'Credit Card' ? 'selected' : ''; ?>" onclick="selectPaymentMethod('credit_card')">
                        <input type="radio" name="payment_method" value="Credit Card" id="payment_credit_card" 
                               <?php echo ($_SESSION['checkout']['payment']['payment_method'] ?? 'Credit Card') === 'Credit Card' ? 'checked' : ''; ?>>
                        <div class="payment-icon">💳</div>
                        <div>Credit Card</div>
                    </label>
                    
                    <label class="payment-method-option <?php echo ($_SESSION['checkout']['payment']['payment_method'] ?? '') === 'PayPal' ? 'selected' : ''; ?>" onclick="selectPaymentMethod('paypal')">
                        <input type="radio" name="payment_method" value="PayPal" id="payment_paypal"
                               <?php echo ($_SESSION['checkout']['payment']['payment_method'] ?? '') === 'PayPal' ? 'checked' : ''; ?>>
                        <div class="payment-icon">💰</div>
                        <div>PayPal</div>
                    </label>
                    
                    <label class="payment-method-option <?php echo ($_SESSION['checkout']['payment']['payment_method'] ?? '') === 'Bank Transfer' ? 'selected' : ''; ?>" onclick="selectPaymentMethod('bank_transfer')">
                        <input type="radio" name="payment_method" value="Bank Transfer" id="payment_bank_transfer"
                               <?php echo ($_SESSION['checkout']['payment']['payment_method'] ?? '') === 'Bank Transfer' ? 'checked' : ''; ?>>
                        <div class="payment-icon">🏦</div>
                        <div>Bank Transfer</div>
                    </label>
                </div>
            </div>
            
            <div id="credit_card_form" style="display: <?php echo ($_SESSION['checkout']['payment']['payment_method'] ?? 'Credit Card') === 'Credit Card' ? 'block' : 'none'; ?>;">
                <div class="form-section">
                    <h3>Card Information</h3>
                    
                    <div class="form-group">
                        <label class="form-label required">Card Number</label>
                        <input type="text" name="card_number" class="form-input" 
                               placeholder="1234 5678 9012 3456" maxlength="16" 
                               value="<?php echo htmlspecialchars($_SESSION['checkout']['payment']['card_number'] ?? ''); ?>">
                        <small class="text-muted">16 digits</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">Cardholder Name</label>
                        <input type="text" name="cardholder_name" class="form-input"
                               value="<?php echo htmlspecialchars($_SESSION['checkout']['payment']['cardholder_name'] ?? ''); ?>">
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label class="form-label required">Expiration Date</label>
                            <input type="text" name="expiry_date" class="form-input" 
                                   placeholder="MM/YY" maxlength="5"
                                   value="<?php echo htmlspecialchars($_SESSION['checkout']['payment']['expiry_date'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">CVV</label>
                            <input type="text" name="cvv" class="form-input" 
                                   placeholder="123" maxlength="3"
                                   value="<?php echo htmlspecialchars($_SESSION['checkout']['payment']['cvv'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <div id="paypal_info" style="display: <?php echo ($_SESSION['checkout']['payment']['payment_method'] ?? '') === 'PayPal' ? 'block' : 'none'; ?>;">
                <div class="form-section">
                    <div class="message-info">
                        <strong>PayPal Payment</strong>
                        <p style="margin-top: 10px;">You will be redirected to PayPal to complete your payment after placing the order. Please ensure you have sufficient funds in your PayPal account.</p>
                    </div>
                </div>
            </div>
            
            <div id="bank_transfer_info" style="display: <?php echo ($_SESSION['checkout']['payment']['payment_method'] ?? '') === 'Bank Transfer' ? 'block' : 'none'; ?>;">
                <div class="form-section">
                    <div class="message-info">
                        <strong>Bank Transfer Instructions</strong>
                        <p style="margin-top: 10px;">After placing your order, you will receive bank transfer details via email. Please complete the transfer within 24 hours to avoid order cancellation.</p>
                        <p style="margin-top: 10px;"><strong>Bank Details:</strong></p>
                        <ul style="margin-left: 20px; margin-top: 5px;">
                            <li>Bank Name: Freelance Marketplace Bank</li>
                            <li>Account Number: Will be provided after order</li>
                            <li>Reference: Order ID</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h3>Billing Address</h3>
                
                <div class="form-group">
                    <label class="form-label required">Address Line 1</label>
                    <input type="text" name="address_line1" class="form-input" required
                           value="<?php echo htmlspecialchars($_SESSION['checkout']['payment']['address_line1'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Address Line 2</label>
                    <input type="text" name="address_line2" class="form-input"
                           value="<?php echo htmlspecialchars($_SESSION['checkout']['payment']['address_line2'] ?? ''); ?>">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label required">City</label>
                        <input type="text" name="city" class="form-input" required
                               value="<?php echo htmlspecialchars($_SESSION['checkout']['payment']['city'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">State/Province</label>
                        <input type="text" name="state" class="form-input" required
                               value="<?php echo htmlspecialchars($_SESSION['checkout']['payment']['state'] ?? ''); ?>">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label required">Postal Code</label>
                        <input type="text" name="postal_code" class="form-input" required
                               value="<?php echo htmlspecialchars($_SESSION['checkout']['payment']['postal_code'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">Country</label>
                        <select name="country" class="form-select" required>
                            <option value="">Select Country</option>
                            <?php 
                            $selectedCountry = $_SESSION['checkout']['payment']['country'] ?? '';
                            foreach (getCountries() as $country): 
                            ?>
                                <option value="<?php echo $country; ?>" <?php echo $selectedCountry === $country ? 'selected' : ''; ?>>
                                    <?php echo $country; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="step2_submit" class="btn btn-primary">Continue to Review</button>
            </div>
        </form>
        
        <script>
        function selectPaymentMethod(method) {
            // Hide all forms
            document.getElementById('credit_card_form').style.display = 'none';
            document.getElementById('paypal_info').style.display = 'none';
            document.getElementById('bank_transfer_info').style.display = 'none';
            
            // Remove selected class from all options
            document.querySelectorAll('.payment-method-option').forEach(opt => opt.classList.remove('selected'));
            
            // Show selected form and add selected class
            if (method === 'credit_card') {
                document.getElementById('credit_card_form').style.display = 'block';
                document.querySelectorAll('.payment-method-option')[0].classList.add('selected');
                // Make card fields required
                document.querySelector('input[name="card_number"]').required = true;
                document.querySelector('input[name="cardholder_name"]').required = true;
                document.querySelector('input[name="cvv"]').required = true;
            } else if (method === 'paypal') {
                document.getElementById('paypal_info').style.display = 'block';
                document.querySelectorAll('.payment-method-option')[1].classList.add('selected');
                // Remove required from card fields
                document.querySelector('input[name="card_number"]').required = false;
                document.querySelector('input[name="cardholder_name"]').required = false;
                document.querySelector('input[name="cvv"]').required = false;
            } else if (method === 'bank_transfer') {
                document.getElementById('bank_transfer_info').style.display = 'block';
                document.querySelectorAll('.payment-method-option')[2].classList.add('selected');
                // Remove required from card fields
                document.querySelector('input[name="card_number"]').required = false;
                document.querySelector('input[name="cardholder_name"]').required = false;
                document.querySelector('input[name="cvv"]').required = false;
            }
        }
        </script>
        
    <?php elseif ($currentStep == 3): ?>
        <!-- Step 3: Review & Confirm -->
        <div style="display: grid; grid-template-columns: 1fr 350px; gap: 30px;">
            <div>
                <h2 class="heading-secondary">Review Your Order</h2>
                
                <?php foreach ($_SESSION['cart'] as $service): ?>
                    <?php $serviceId = $service->getServiceId(); ?>
                    <div class="card" style="margin-bottom: 20px;">
                        <h3><?php echo htmlspecialchars($service->getTitle()); ?></h3>
                        <p><strong>Freelancer:</strong> <?php echo htmlspecialchars($service->getFreelancerName()); ?></p>
                        <p><strong>Price:</strong> <?php echo $service->getFormattedPrice(); ?></p>
                        <p><strong>Fees:</strong> <?php echo formatPrice($service->calculateServiceFee()); ?></p>
                        <p><strong>Total Amount:</strong> <span style="color: #28a745; font-size: 18px; font-weight: bold;"><?php echo formatPrice($service->getTotalWithFee()); ?></span></p>
                        
                        <h4 style="margin-top: 20px;">Requirements:</h4>
                        <p style="white-space: pre-line;"><?php echo htmlspecialchars($_SESSION['checkout']['requirements'][$serviceId]['requirements']); ?></p>
                        
                        <?php if (!empty($_SESSION['checkout']['requirements'][$serviceId]['instructions'])): ?>
                            <h4>Special Instructions:</h4>
                            <p><?php echo htmlspecialchars($_SESSION['checkout']['requirements'][$serviceId]['instructions']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (!empty($_SESSION['checkout']['requirements'][$serviceId]['files'])): ?>
                            <h4>Uploaded Files:</h4>
                            <ul style="margin-left: 20px;">
                                <?php foreach ($_SESSION['checkout']['requirements'][$serviceId]['files'] as $file): ?>
                                    <li><?php echo htmlspecialchars($file['original_name']); ?> (<?php echo number_format($file['size'] / 1024, 2); ?> KB)</li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                
                <div class="card">
                    <h3>Payment Method</h3>
                    <p><?php echo htmlspecialchars($_SESSION['checkout']['payment']['payment_method']); ?></p>
                    <?php if ($_SESSION['checkout']['payment']['payment_method'] === 'Credit Card'): ?>
                        <p>Card ending in <?php echo substr($_SESSION['checkout']['payment']['card_number'], -4); ?></p>
                    <?php elseif ($_SESSION['checkout']['payment']['payment_method'] === 'PayPal'): ?>
                        <p>Payment will be processed via PayPal</p>
                    <?php elseif ($_SESSION['checkout']['payment']['payment_method'] === 'Bank Transfer'): ?>
                        <p>Bank transfer details will be sent via email</p>
                    <?php endif; ?>
                </div>
                
                <form method="POST" action="" style="margin-top: 30px;">
                    <div class="form-group">
                        <label style="display: flex; align-items: center;">
                            <input type="checkbox" name="terms_agree" required>
                            <span style="margin-left: 10px;">I agree to the <a href="terms.php">Terms of Service</a> and <a href="privacy.php">Privacy Policy</a></span>
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="place_order" class="btn btn-success" style="font-size: 18px; padding: 15px 40px;">
                            Place Order
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Order Summary Sidebar -->
            <div>
                <div class="order-summary-card">
                    <h3>Order Summary</h3>
                    <p style="margin: 15px 0;"><strong>You will place <?php echo count($_SESSION['cart']); ?> order(s)</strong></p>
                    <p><strong>Subtotal:</strong> <?php echo formatPrice($subtotal); ?></p>
                    <p><strong>Total Fees:</strong> <?php echo formatPrice($serviceFee); ?></p>
                    <div class="summary-row summary-total">
                        <span>Total Amount:</span>
                        <span><?php echo formatPrice($total); ?></span>
                    </div>
                    <small class="text-muted" style="display: block; margin-top: 10px;">Includes 5% service fee</small>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>