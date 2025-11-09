<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

 $page_title = 'Fashion Store - Toko Fashion Online Terpercaya';

// Get featured products
 $featured_products = get_products(8);

// Get categories for filter
 $categories = get_categories();
?>

<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <div class="hero-content">
            <h1>TEMUKAN GAYA FASHION AUTENTIK ANDA</h1>
            <p>Koleksi pilihan dengan desain modern dan kualitas premium untuk menunjang gaya hidup Anda.</p>
            <a href="products.php" class="btn btn-primary btn-lg">Jelajahi Koleksi</a>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section class="products-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Produk Unggulan</h2>
            <p class="section-subtitle">Koleksi pilihan dengan kualitas terbaik</p>
        </div>
        
        <div class="product-grid">
            <?php if (!empty($featured_products)): ?>
                <?php foreach ($featured_products as $product): ?>
                    <?php echo generate_product_card($product); ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Belum ada produk tersedia</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="text-center">
            <a href="products.php" class="btn btn-primary">Lihat Semua Produk</a>
        </div>
    </div>
</section>

<!-- Categories Section -->
<?php if (!empty($categories)): ?>
<section class="products-section" style="background: #4B6382;"> <!-- Background Medium Blue -->
    <div class="container">
        <div class="section-header">
            <h2 class="section-title" style="color: #CDD5DB;">Kategori</h2> <!-- Judul Very Light Blue -->
            <p class="section-subtitle" style="color: #E3C39D;">Jelajahi berbagai kategori fashion</p> <!-- Subtitle Light Brown -->
        </div>
        
        <div class="product-grid">
            <?php foreach ($categories as $category): ?>
                <div class="product-card" style="cursor: pointer; background: #CDD5DB;" onclick="window.location.href='products.php?category=<?php echo urlencode($category); ?>'"> <!-- Kartu Very Light Blue -->
                    <div class="product-image" style="height: 200px; background: #A4B5C4; display: flex; align-items: center; justify-content: center;"> <!-- Background Light Blue -->
                        <h3 style="color: #071739; font-size: 24px; text-transform: capitalize;"><?php echo htmlspecialchars($category); ?></h3> <!-- Teks Dark Blue -->
                    </div>
                    <div class="product-info" style="text-align: center;">
                        <p style="color: #071739;">Lihat koleksi <?php echo htmlspecialchars($category); ?></p> <!-- Teks Dark Blue -->
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Features Section -->
<section class="products-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Mengapa Memilih Kami?</h2>
            <p class="section-subtitle">Keunggulan yang kami tawarkan untuk Anda</p>
        </div>
        
        <div class="product-grid">
            <div class="product-card" style="text-align: center;">
                <div class="product-image" style="height: 150px; background: #E3C39D; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-truck" style="font-size: 48px; color: #4B6382;"></i>
                </div>
                <div class="product-info">
                    <h3>Pengiriman Cepat</h3>
                    <p>Pengiriman dengan waktu dibawah satu Minggu</p>
                </div>
            </div>
            
            <div class="product-card" style="text-align: center;">
                <div class="product-image" style="height: 150px; background: #E3C39D; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-shield-alt" style="font-size: 48px; color: #4B6382;"></i>
                </div>
                <div class="product-info">
                    <h3>100% Aman</h3>
                    <p>Transaksi aman dengan sistem pembayaran terpercaya</p>
                </div>
            </div>
            
            <div class="product-card" style="text-align: center;">
                <div class="product-image" style="height: 150px; background: #E3C39D; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-headset" style="font-size: 48px; color: #4B6382;"></i>
                </div>
                <div class="product-info">
                    <h3>Support 24/7</h3>
                    <p>Tim customer service siap membantu Anda kapan saja</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>