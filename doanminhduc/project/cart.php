<?php
require_once 'config.php';

$page_title = 'Shopping Cart';
$success = '';
$error = '';

// Initialize session ID for cart
if (!isset($_SESSION['cart_session'])) {
    $_SESSION['cart_session'] = session_id();
}

$pdo = getDBConnection();

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $car_id = (int)$_POST['car_id'];
        $quantity = (int)($_POST['quantity'] ?? 1);
        
        // Check if car exists and in stock
        $stmt = $pdo->prepare("SELECT * FROM car_models WHERE id = ? AND stock_quantity >= ?");
        $stmt->execute([$car_id, $quantity]);
        $car = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($car) {
            // Check if item already in cart
            $stmt = $pdo->prepare("SELECT * FROM cart_items WHERE session_id = ? AND car_model_id = ?");
            $stmt->execute([$_SESSION['cart_session'], $car_id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                // Update quantity
                $new_quantity = $existing['quantity'] + $quantity;
                if ($new_quantity <= $car['stock_quantity']) {
                    $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
                    $stmt->execute([$new_quantity, $existing['id']]);
                    $success = 'Cart updated.';
                } else {
                    $error = 'Not enough stock';
                }
            } else {
                // Add new item
                $user_id = isLoggedIn() ? $_SESSION['user_id'] : null;
                $stmt = $pdo->prepare("INSERT INTO cart_items (session_id, user_id, car_model_id, quantity) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_SESSION['cart_session'], $user_id, $car_id, $quantity]);
                $success = 'Added to cart.';
            }
        } else {
            $error = 'Product does not exist or is out of stock.';
        }
    } elseif ($action == 'update') {
        $item_id = (int)$_POST['item_id'];
        $quantity = (int)$_POST['quantity'];
        
        if ($quantity > 0) {
            $stmt = $pdo->prepare("
                UPDATE cart_items ci
                JOIN car_models cm ON ci.car_model_id = cm.id
                SET ci.quantity = ?
                WHERE ci.id = ? AND ci.session_id = ? AND cm.stock_quantity >= ?
            ");
            if ($stmt->execute([$quantity, $item_id, $_SESSION['cart_session'], $quantity])) {
                $success = 'Cart updated.';
            } else {
                $error = 'Not enough stock';
            }
        }
    } elseif ($action == 'remove') {
        $item_id = (int)$_POST['item_id'];
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND session_id = ?");
        $stmt->execute([$item_id, $_SESSION['cart_session']]);
        $success = 'Removed from cart.';
    } elseif ($action == 'checkout' && isLoggedIn()) {
        // Process checkout
        $customer_name = trim($_POST['customer_name']);
        $customer_email = trim($_POST['customer_email']);
        $customer_phone = trim($_POST['customer_phone']);
        $delivery_address = trim($_POST['delivery_address']);
        
        if (empty($customer_name) || empty($customer_email) || empty($customer_phone) || empty($delivery_address)) {
            $error = 'Please enter complete shipping information.';
        } else {
            // Get cart items
            $stmt = $pdo->prepare("
                SELECT ci.*, cm.model_name, cm.price, cm.stock_quantity
                FROM cart_items ci 
                JOIN car_models cm ON ci.car_model_id = cm.id 
                WHERE ci.session_id = ?
            ");
            $stmt->execute([$_SESSION['cart_session']]);
            $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($cart_items)) {
                // Calculate total
                $total = 0;
                foreach ($cart_items as $item) {
                    $total += $item['price'] * $item['quantity'];
                }
                
                // Create order
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, customer_name, customer_email, customer_phone, delivery_address) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $total, $customer_name, $customer_email, $customer_phone, $delivery_address]);
                    $order_id = $pdo->lastInsertId();
                    
                    // Add order items
                    foreach ($cart_items as $item) {
                        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, car_model_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$order_id, $item['car_model_id'], $item['quantity'], $item['price']]);
                        
                        // Update stock
                        $stmt = $pdo->prepare("UPDATE car_models SET stock_quantity = stock_quantity - ? WHERE id = ?");
                        $stmt->execute([$item['quantity'], $item['car_model_id']]);
                    }
                    
                    // Clear cart
                    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE session_id = ?");
                    $stmt->execute([$_SESSION['cart_session']]);
                    
                    $pdo->commit();
                    $success = 'Order successful! We will contact you soon.';
                    
                } catch (Exception $e) {
                    $pdo->rollback();
                    $error = 'An error occurred while placing your order. Please try again.';
                }
            }
        }
    }
}

// Get cart items
$stmt = $pdo->prepare("
    SELECT ci.*, cm.model_name, cm.price, cm.image_url, cm.stock_quantity
    FROM cart_items ci 
    JOIN car_models cm ON ci.car_model_id = cm.id 
    WHERE ci.session_id = ?
    ORDER BY ci.created_at DESC
");
$stmt->execute([$_SESSION['cart_session']]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_amount = 0;
$total_items = 0;
foreach ($cart_items as $item) {
    $total_amount += $item['price'] * $item['quantity'];
    $total_items += $item['quantity'];
}

include 'includes/header.php';
?>

<div class="container mt-5 pt-5">
    <div class="row">
        <div class="col-12 mb-4">
            <h2><i class="fas fa-shopping-cart me-2"></i>Your cart</h2>
        </div>
    </div>
    
    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (empty($cart_items)): ?>
    <div class="text-center py-5">
        <i class="fas fa-shopping-cart fa-5x text-muted mb-4"></i>
        <h4>Cart is empty</h4>
        <p class="text-muted mb-4">You have not added any products to your cart.</p>
        <a href="cars.php" class="btn btn-primary btn-lg">
            <i class="fas fa-car me-2"></i>View VinFast cars
        </a>
    </div>
    <?php else: ?>
    
    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Sản phẩm trong giỏ hàng (<?php echo $total_items; ?> car)</h5>
                </div>
                <div class="card-body p-0">
                    <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item">
                        <div class="row align-items-center">
                            <div class="col-md-2">
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['model_name']); ?>" 
                                     class="cart-item-image">
                            </div>
                            <div class="col-md-4">
                                <h6 class="mb-1"><?php echo htmlspecialchars($item['model_name']); ?></h6>
                                <p class="text-muted small mb-0">Còn <?php echo $item['stock_quantity']; ?> xe</p>
                            </div>
                            <div class="col-md-2">
                                <div class="price-text"><?php echo formatPrice($item['price']); ?></div>
                            </div>
                            <div class="col-md-2">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                           min="1" max="<?php echo $item['stock_quantity']; ?>" class="form-control form-control-sm quantity-input"
                                           onchange="this.form.submit()">
                                </form>
                            </div>
                            <div class="col-md-1">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" 
                                            onclick="return confirm('Are you sure you want to delete this product?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card checkout-card">
                <div class="card-header">
                    <h5 class="mb-0">Order information</h5>
                </div>
                <div class="card-body">
                    <div class="order-summary">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total car price:</span>
                            <span class="fw-bold"><?php echo formatPrice($total_amount); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="fw-bold">Total payment:</span>
                            <span class="fw-bold text-primary fs-5"><?php echo formatPrice($total_amount); ?></span>
                        </div>
                    </div>
                    
                    <?php if (isLoggedIn()): ?>
                    <button class="btn btn-primary w-100 mb-3" data-bs-toggle="modal" data-bs-target="#checkoutModal">
                        <i class="fas fa-credit-card me-2"></i>Order now
                    </button>
                    <?php else: ?>
                    <a href="login.php" class="btn btn-primary w-100 mb-3">
                        <i class="fas fa-sign-in-alt me-2"></i>Login to order
                    </a>
                    <?php endif; ?>
                    
                    <a href="index.php" class="btn btn-outline-primary w-100">
                        <i class="fas fa-arrow-left me-2"></i>Continue shopping
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Checkout Modal -->
    <?php if (isLoggedIn()): ?>
    <div class="modal fade" id="checkoutModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delivery information</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="checkout">
                        
                        <?php $user = getCurrentUser(); ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="customer_name" class="form-label">Full name *</label>
                                <input type="text" class="form-control" id="customer_name" name="customer_name" 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="customer_email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="customer_email" name="customer_email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="customer_phone" class="form-label">phone number *</label>
                                <input type="tel" class="form-control" id="customer_phone" name="customer_phone" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="delivery_address" class="form-label">Vehicle delivery address *</label>
                            <textarea class="form-control" id="delivery_address" name="delivery_address" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            We will contact you to confirm your order and arrange delivery.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check me-2"></i>Order Confirmation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>