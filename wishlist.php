<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Redirect if not logged in
if (!is_logged_in()) {
    show_notification('Silakan login terlebih dahulu', 'error');
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

// Get wishlist items
 $wishlist_items = get_wishlist_items($_SESSION['user_id']);

 $page_title = 'Wishlist - Fashion Store';

// Generate breadcrumb
 $breadcrumb_items = [
    ['name' => 'Home', 'url' => 'index.php'],
    ['name' => 'Wishlist', 'url' => 'wishlist.php']
];
?>

<?php include 'includes/header.php'; ?>

<!-- Breadcrumb -->
<?php echo generate_breadcrumb($breadcrumb_items); ?>

<!-- Wishlist Section -->
<section class="wishlist-section-new">
    <div class="container">
        <div class="wishlist-header-new">
            <h1 class="page-title">Wishlist Saya</h1>
            <p class="wishlist-subtitle"><?php echo count($wishlist_items); ?> produk di wishlist Anda</p>
        </div>
        
        <?php if (!empty($wishlist_items)): ?>
            <div class="wishlist-grid-new">
                <?php foreach ($wishlist_items as $item): ?>
                    <div class="wishlist-item-card">
                        <div class="item-image-wrapper">
                            <a href="product_detail.php?id=<?php echo $item['id']; ?>">
                                <img src="<?php echo $item['primary_image'] ? 'assets/img/' . $item['primary_image'] : 'assets/img/placeholder.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($item['nama_produk']); ?>">
                            </a>
                        </div>
                        
                        <div class="item-details">
                            <h3 class="item-name">
                                <a href="product_detail.php?id=<?php echo $item['id']; ?>">
                                    <?php echo htmlspecialchars($item['nama_produk']); ?>
                                </a>
                            </h3>
                            
                            <p class="item-price"><?php echo format_rupiah($item['harga']); ?></p>
                            
                            <p class="item-date-added">
                                Ditambahkan pada <?php echo format_date($item['created_at']); ?>
                            </p>
                        </div>
                        
                        <div class="item-actions">
                            <button class="btn-add-to-cart" onclick="moveToCart(<?php echo $item['id']; ?>)">
                                <i class="fas fa-shopping-bag"></i> Add to Cart
                            </button>
                            <button class="btn-remove-item" onclick="removeFromWishlist(<?php echo $item['id']; ?>)" title="Hapus">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="wishlist-footer-actions">
                <a href="products.php" class="btn-continue-shopping">
                    <i class="fas fa-arrow-left"></i> Lanjut Belanja
                </a>
                <button onclick="clearWishlist()" class="btn-clear-wishlist">
                    <i class="fas fa-trash"></i> Kosongkan Wishlist
                </button>
            </div>
        <?php else: ?>
            <div class="empty-wishlist-new">
                <div class="empty-icon">
                    <i class="far fa-heart"></i>
                </div>
                <h3>Wishlist Kosong</h3>
                <p>Belum ada produk di wishlist Anda. Simpan produk yang Anda suka di sini!</p>
                <a href="products.php" class="btn-primary">
                    <i class="fas fa-search"></i> Jelajahi Produk
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

<script>
function removeFromWishlist(productId) {
    if (confirm('Apakah Anda yakin ingin menghapus produk ini dari wishlist?')) {
        showLoading();
        
        fetch('wishlist_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=remove&product_id=${productId}`
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                showNotification(data.message, 'success');
                location.reload();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
        });
    }
}

function moveToCart(productId) {
    showLoading();
    
    fetch('wishlist_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=move_to_cart&product_id=${productId}&quantity=1`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            showNotification(data.message, 'success');
            location.reload();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
    });
}

function clearWishlist() {
    if (confirm('Apakah Anda yakin ingin mengosongkan seluruh wishlist?')) {
        showLoading();
        
        // Get all product IDs from wishlist
        const productIds = [];
        document.querySelectorAll('.wishlist-item-card').forEach(item => {
            const onclick = item.querySelector('.btn-remove-item').getAttribute('onclick');
            const productId = onclick.match(/\d+/)[0];
            productIds.push(productId);
        });
        
        // Remove all items
        let removedCount = 0;
        const totalItems = productIds.length;
        
        productIds.forEach(productId => {
            fetch('wishlist_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=remove&product_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                removedCount++;
                
                if (removedCount === totalItems) {
                    hideLoading();
                    showNotification('Wishlist berhasil dikosongkan', 'success');
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error removing item:', error);
                removedCount++;
                
                if (removedCount === totalItems) {
                    hideLoading();
                    showNotification('Wishlist berhasil dikosongkan', 'success');
                    location.reload();
                }
            });
        });
    }
}
</script>