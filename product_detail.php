<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Get product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    redirect('products.php');
}

// Get product details
$product = get_product($product_id);
if (!$product) {
    show_notification('Produk tidak ditemukan', 'error');
    redirect('products.php');
}

// Get product images
$images = get_product_images($product_id);

// Get product reviews
$reviews = get_product_reviews($product_id);
$rating_info = get_average_rating($product_id);

// Get related products (same category if available)
$related_products = [];
if ($product['collection']) {
    $related_products = get_products(4, $product['collection']);
}

// Check if product is in wishlist
$is_in_wishlist = is_logged_in() ? is_in_wishlist($product_id, $_SESSION['user_id']) : false;

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!is_logged_in()) {
        show_notification('Silakan login terlebih dahulu untuk memberikan review', 'error');
        redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
    
    $rating = (int)$_POST['rating'];
    $comment = clean_input($_POST['comment']);
    
    if ($rating < 1 || $rating > 5) {
        show_notification('Rating harus antara 1-5', 'error');
    } elseif (empty($comment)) {
        show_notification('Komentar tidak boleh kosong', 'error');
    } else {
        $sql = "INSERT INTO reviews (product_id, user_id, rating, comment, created_at) 
                VALUES ($product_id, {$_SESSION['user_id']}, $rating, '$comment', NOW())";
        
        if (mysqli_query($conn, $sql)) {
            show_notification('Review berhasil ditambahkan', 'success');
            redirect('product_detail.php?id=' . $product_id);
        } else {
            show_notification('Gagal menambahkan review', 'error');
        }
    }
}

$page_title = $product['nama_produk'] . ' - Fashion Store';

// Generate breadcrumb
$breadcrumb_items = [
    ['name' => 'Home', 'url' => 'index.php'],
    ['name' => 'Produk', 'url' => 'products.php'],
    ['name' => $product['nama_produk'], 'url' => '#']
];
?>

<?php include 'includes/header.php'; ?>

<!-- Breadcrumb -->
<?php echo generate_breadcrumb($breadcrumb_items); ?>

<!-- Product Detail Section -->
<section class="product-detail">
    <div class="container">
        <div class="product-detail-container">
            <!-- Product Gallery -->
            <div class="product-gallery">
                <div class="main-image">
                    <img id="mainImage" src="<?php echo $images[0]['image_path'] ? 'assets/img/' . $images[0]['image_path'] : 'assets/img/placeholder.jpg'; ?>" alt="<?php echo htmlspecialchars($product['nama_produk']); ?>">
                </div>
                
                <?php if (count($images) > 1): ?>
                <div class="gallery-thumbnails">
                    <?php foreach ($images as $index => $image): ?>
                        <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" onclick="changeImage('<?php echo 'assets/img/' . $image['image_path']; ?>', this)">
                            <img src="<?php echo 'assets/img/' . $image['image_path']; ?>" alt="<?php echo htmlspecialchars($product['nama_produk']); ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Product Info -->
            <div class="product-info-detail">
                <h1 class="product-title"><?php echo htmlspecialchars($product['nama_produk']); ?></h1>
                
                <div class="product-rating-detail">
                    <div class="product-rating">
                        <?php echo generate_stars($rating_info['average']); ?>
                    </div>
                    <span class="rating-count"><?php echo $rating_info['total']; ?> Review</span>
                </div>
                
                <div class="product-price-detail">
                    <?php echo format_rupiah($product['harga']); ?>
                </div>
                
                <div class="product-description">
                    <?php echo nl2br(htmlspecialchars($product['deskripsi'])); ?>
                </div>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <span class="meta-label">Kategori:</span>
                        <span class="meta-value"><?php echo $product['collection'] ? htmlspecialchars(ucfirst($product['collection'])) : 'Tidak ada kategori'; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">SKU:</span>
                        <span class="meta-value">#<?php echo str_pad($product['id'], 6, '0', STR_PAD_LEFT); ?></span>
                    </div>
                </div>
                
                <div class="quantity-selector">
                    <label for="quantity">Jumlah:</label>
                    <div class="quantity-controls">
                        <button class="quantity-btn" onclick="decreaseQuantity()">-</button>
                        <input type="number" id="quantity" class="quantity-input" value="1" min="1" max="99">
                        <button class="quantity-btn" onclick="increaseQuantity()">+</button>
                    </div>
                </div>
                
                <div class="product-actions-detail">
                    <button class="btn-add-cart-detail" onclick="addToCart(<?php echo $product_id; ?>)">
                        <i class="fas fa-shopping-bag"></i>
                        Add to Cart
                    </button>
                    <button class="btn-wishlist-detail <?php echo $is_in_wishlist ? 'active' : ''; ?>" onclick="toggleWishlist(<?php echo $product_id; ?>)" id="wishlistBtn">
                        <i class="<?php echo $is_in_wishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                    </button>
                </div>
                
                <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                    <h4 style="margin-bottom: 15px; color: #333;">Informasi Pengiriman</h4>
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 8px; color: #666;"><i class="fas fa-check" style="color: #2ecc71; margin-right: 8px;"></i> Gratis ongkir untuk pembelian di atas Rp 500.000</li>
                        <li style="margin-bottom: 8px; color: #666;"><i class="fas fa-check" style="color: #2ecc71; margin-right: 8px;"></i> Pengiriman 1-3 hari kerja</li>
                        <li style="margin-bottom: 8px; color: #666;"><i class="fas fa-check" style="color: #2ecc71; margin-right: 8px;"></i> Bisa dikembalikan dalam 7 hari</li>
                        <li style="color: #666;"><i class="fas fa-check" style="color: #2ecc71; margin-right: 8px;"></i> Packing aman dan rapi</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Reviews Section -->
        <div class="reviews-section">
            <div class="reviews-header">
                <h2 class="reviews-title">Review Produk</h2>
                <div class="review-summary">
                    <div class="average-rating"><?php echo $rating_info['average']; ?></div>
                    <div class="product-rating">
                        <?php echo generate_stars($rating_info['average']); ?>
                    </div>
                    <span class="rating-count">(<?php echo $rating_info['total']; ?> Review)</span>
                </div>
            </div>
            
            <?php if (is_logged_in()): ?>
            <div class="review-form">
                <h3>Tulis Review Anda</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Rating:</label>
                        <div class="rating-input">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <button type="button" onclick="setRating(<?php echo $i; ?>)" id="star<?php echo $i; ?>">
                                    <i class="far fa-star"></i>
                                </button>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="rating" value="5" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="comment">Komentar:</label>
                        <textarea name="comment" id="comment" placeholder="Bagikan pengalaman Anda dengan produk ini..." required></textarea>
                    </div>
                    
                    <button type="submit" name="submit_review" class="btn btn-primary">Kirim Review</button>
                </form>
            </div>
            <?php else: ?>
            <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 12px; margin-bottom: 30px;">
                <i class="fas fa-user-circle" style="font-size: 48px; color: #ddd; margin-bottom: 15px;"></i>
                <h4>Login untuk Memberikan Review</h4>
                <p style="color: #666; margin-bottom: 20px;">Silakan login terlebih dahulu untuk memberikan review pada produk ini</p>
                <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary">Login</a>
            </div>
            <?php endif; ?>
            
            <div class="reviews-list">
                <?php if (!empty($reviews)): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <span class="review-author"><?php echo htmlspecialchars($review['username']); ?></span>
                                <span class="review-date"><?php echo format_datetime($review['created_at']); ?></span>
                            </div>
                            <div class="review-rating">
                                <?php echo generate_stars($review['rating']); ?>
                            </div>
                            <div class="review-comment">
                                <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Belum ada review untuk produk ini</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if (!empty($related_products)): ?>
        <div style="margin-top: 80px;">
            <div class="section-header">
                <h2 class="section-title">Produk Terkait</h2>
                <p class="section-subtitle">Produk serupa yang mungkin Anda suka</p>
            </div>
            
            <div class="product-grid">
                <?php foreach ($related_products as $related_product): ?>
                    <?php echo generate_product_card($related_product); ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

<script>
let selectedRating = 5;

function changeImage(imageSrc, thumbnail) {
    document.getElementById('mainImage').src = imageSrc;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
    });
    thumbnail.classList.add('active');
}

function increaseQuantity() {
    const input = document.getElementById('quantity');
    const currentValue = parseInt(input.value);
    if (currentValue < 99) {
        input.value = currentValue + 1;
    }
}

function decreaseQuantity() {
    const input = document.getElementById('quantity');
    const currentValue = parseInt(input.value);
    if (currentValue > 1) {
        input.value = currentValue - 1;
    }
}

function setRating(rating) {
    selectedRating = rating;
    document.getElementById('rating').value = rating;
    
    // Update star display
    for (let i = 1; i <= 5; i++) {
        const star = document.getElementById('star' + i);
        const icon = star.querySelector('i');
        
        if (i <= rating) {
            icon.classList.remove('far');
            icon.classList.add('fas');
            star.classList.add('active');
        } else {
            icon.classList.remove('fas');
            icon.classList.add('far');
            star.classList.remove('active');
        }
    }
}

// Initialize rating display
setRating(5);
</script>