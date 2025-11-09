<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Redirect if not logged in
if (!is_logged_in()) {
    show_notification('Silakan login terlebih dahulu', 'error');
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

// Get order ID
 $order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    redirect('orders.php');
}

// Get order details
 $sql = "SELECT o.*, u.username, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = $order_id AND o.user_id = {$_SESSION['user_id']}";
 $result = mysqli_query($conn, $sql);
 $order = mysqli_fetch_assoc($result);

if (!$order) {
    show_notification('Pesanan tidak ditemukan', 'error');
    redirect('orders.php');
}

// Get order items
 $order_items = get_order_details($order_id);

// Handle reorder functionality
if (isset($_GET['reorder']) && $_GET['reorder'] == '1') {
    header('Content-Type: application/json');
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add all items to cart
    foreach ($order_items as $item) {
        if (isset($_SESSION['cart'][$item['product_id']])) {
            $_SESSION['cart'][$item['product_id']] += $item['quantity'];
        } else {
            $_SESSION['cart'][$item['product_id']] = $item['quantity'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Produk berhasil ditambahkan ke keranjang'
    ]);
    exit;
}

 $page_title = 'Detail Pesanan #' . str_pad($order['id'], 6, '0', STR_PAD_LEFT) . ' - Fashion Store';

// Generate breadcrumb
 $breadcrumb_items = [
    ['name' => 'Home', 'url' => 'index.php'],
    ['name' => 'Pesanan Saya', 'url' => 'orders.php'],
    ['name' => 'Detail Pesanan #' . str_pad($order['id'], 6, '0', STR_PAD_LEFT), 'url' => '#']
];
?>

<?php include 'includes/header.php'; ?>

<!-- Breadcrumb -->
<?php echo generate_breadcrumb($breadcrumb_items); ?>

<!-- Order Details Section -->
<section class="order-details-section-new">
    <div class="container">
        <div class="order-details-wrapper">
            <!-- Order Header -->
            <div class="order-header-card">
                <div class="header-info">
                    <h1 class="order-title">Detail Pesanan #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h1>
                    <p class="order-date"><?php echo format_datetime($order['order_date']); ?></p>
                </div>
                <div class="header-status">
                    <?php echo get_status_badge($order['status']); ?>
                </div>
            </div>

            <div class="order-content-grid">
                <!-- Order Information -->
                <div class="order-info-card">
                    <h2 class="card-title">Informasi Pesanan</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Pemesan</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['username']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Email</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['email']); ?></span>
                        </div>
                        <div class="info-item full-width">
                            <span class="info-label">Alamat Pengiriman</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['shipping_address']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="order-items-card">
                    <h2 class="card-title">Produk yang Dipesan</h2>
                    <div class="items-list">
                        <?php foreach ($order_items as $item): ?>
                            <div class="item-detail-card">
                                <div class="item-image">
                                    <!-- PERBAIKAN: Gunakan 'primary_image' dan path yang benar -->
                                    <img src="<?php echo $item['primary_image'] ? 'assets/img/' . $item['primary_image'] : 'assets/img/placeholder.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['nama_produk']); ?>">
                                </div>
                                <div class="item-info">
                                    <h4 class="item-name">
                                        <a href="product_detail.php?id=<?php echo $item['product_id']; ?>">
                                            <?php echo htmlspecialchars($item['nama_produk']); ?>
                                        </a>
                                    </h4>
                                    <p class="item-quantity">Quantity: <?php echo $item['quantity']; ?></p>
                                </div>
                                <div class="item-price">
                                    <span class="price-label">Harga</span>
                                    <span class="price-value"><?php echo format_rupiah($item['price']); ?></span>
                                    <span class="price-subtotal"><?php echo format_rupiah($item['price'] * $item['quantity']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="order-summary-card">
                <h2 class="card-title">Ringkasan Pembayaran</h2>
                <div class="summary-details">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span><?php 
                        $subtotal = 0;
                        foreach ($order_items as $item) {
                            $subtotal += $item['price'] * $item['quantity'];
                        }
                        echo format_rupiah($subtotal);
                        ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Biaya Pengiriman:</span>
                        <span><?php 
                        $shipping_cost = $order['total_price'] - $subtotal;
                        echo $shipping_cost > 0 ? format_rupiah($shipping_cost) : 'GRATIS';
                        ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total Pembayaran:</span>
                        <span><?php echo format_rupiah($order['total_price']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Order Actions -->
            <div class="order-actions-card">
                <a href="orders.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali ke Daftar Pesanan
                </a>
                
                <?php if ($order['status'] === 'pending'): ?>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <input type="hidden" name="cancel_order" value="1">
                        <button type="submit" class="btn-cancel" onclick="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                            <i class="fas fa-times"></i> Batalkan Pesanan
                        </button>
                    </form>
                <?php endif; ?>
                
                <?php if ($order['status'] === 'completed' || $order['status'] === 'delivered'): ?>
                    <button class="btn-reorder" onclick="reorderItems(<?php echo $order['id']; ?>)">
                        <i class="fas fa-redo"></i> Beli Lagi
                    </button>
                <?php endif; ?>
                
                <button class="btn-print" onclick="window.print()">
                    <i class="fas fa-print"></i> Cetak
                </button>
            </div>

            <!-- Help Section -->
            <div class="help-card">
                <h3 class="card-title">Butuh Bantuan?</h3>
                <p>Jika Anda memiliki pertanyaan tentang pesanan Anda, jangan ragu untuk menghubungi kami.</p>
                <div class="help-links">
                    <a href="#" class="help-link"><i class="fas fa-envelope"></i> Hubungi Kami</a>
                    <a href="#" class="help-link"><i class="fas fa-phone"></i> +62 812-3456-7890</a>
                    <a href="#" class="help-link"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

<script>
function reorderItems(orderId) {
    if (confirm('Apakah Anda ingin menambahkan semua produk dari pesanan ini ke keranjang?')) {
        showLoading();
        
        fetch(`order_details.php?id=${orderId}&reorder=1`)
            .then(response => response.json())
            .then(data => {
                hideLoading();
                
                if (data.success) {
                    showNotification('Produk berhasil ditambahkan ke keranjang', 'success');
                    setTimeout(() => {
                        window.location.href = 'cart.php';
                    }, 1500);
                } else {
                    showNotification(data.message || 'Gagal menambahkan produk ke keranjang', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
            });
    }
}
</script>

<style>
@media print {
    .order-actions-card, .help-card, header, footer, .breadcrumb {
        display: none !important;
    }
    
    .order-details-wrapper {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
    
    body {
        background: white !important;
    }
}
</style>