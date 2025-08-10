<?php
require_once 'config.php';

$page_title = 'Home';

// Get car models
$pdo = getDBConnection();
$stmt = $pdo->query("SELECT * FROM car_models WHERE stock_quantity > 0 ORDER BY price ASC");
$cars = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="hero-overlay">
        <div class="container">
            <div class="row align-items-center min-vh-100"></div>
        </div>
    </div>
</section>

<!-- Cars Section -->
<section id="cars" class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="section-title">VinFast Electric Vehicle</h2>
                <p class="section-subtitle">Discover VinFast electric car models with modern design and advanced technology</p>
            </div>
        </div>
        
        <div class="row">
            <?php foreach ($cars as $car): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="car-card">
                    <div class="car-image">
                        <img src="<?php echo htmlspecialchars($car['image_url']); ?>" alt="<?php echo htmlspecialchars($car['model_name']); ?>">
                        <div class="car-overlay">
                            <button class="btn btn-primary btn-add-cart" data-car-id="<?php echo $car['id']; ?>">
                                <i class="fas fa-cart-plus me-2"></i>Add to cart
                            </button>
                        </div>
                    </div>
                    <div class="car-info">
                        <h5 class="car-model"><?php echo htmlspecialchars($car['model_name']); ?></h5>
                        <p class="car-description"><?php echo htmlspecialchars($car['description']); ?></p>
                        
                        <?php 
                        $specs = json_decode($car['specifications'], true);
                        if ($specs): ?>
                        <div class="car-specs">
                            <small class="text-muted">
                                <i class="fas fa-battery-three-quarters me-1"></i><?php echo $specs['battery']; ?>
                                <span class="mx-2">|</span>
                                <i class="fas fa-road me-1"></i><?php echo $specs['range']; ?>
                            </small>
                        </div>
                        <?php endif; ?>
                        
                        <div class="car-price-section">
                            <span class="car-price"><?php echo formatPrice($car['price']); ?></span>
                            <span class="car-stock">Still <?php echo $car['stock_quantity']; ?> car</span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features-section py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="section-title">VinFast Duc</h2>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="feature-card text-center">
                    <div class="feature-icon">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <h5>Authorized dealer</h5>
                    <p>Official dealer of VinFast with commitment to the best quality and service.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="feature-card text-center">
                    <div class="feature-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h5>Comprehensive warranty</h5>
                    <p>Genuine warranty and professional, dedicated after-sales service.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="feature-card text-center">
                    <div class="feature-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h5>Car delivery</h5>
                    <p>Car delivery service and quick paperwork support.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>