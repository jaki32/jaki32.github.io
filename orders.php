<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Redirect if not logged in
if (!is_logged_in()) {
    show_notification('Silakan login terlebih dahulu', 'error');
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

// Pagination
 $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
 $limit = 10;
 $offset = ($page - 1) * $limit;

// Get orders
 $orders = get_orders_paginated($_SESSION['user_id'], $page, $limit);
 $total_orders = count_total_orders($_SESSION['user_id']);
 $total_pages = ceil($total_orders / $limit);

// Handle order cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $order_id = (int)$_POST['order_id'];
    
    // Check if order belongs to user and can be cancelled
    $sql = "SELECT * FROM orders WHERE id = $order_id AND user_id = {$_SESSION['user_id']} AND status = 'pending'";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        $sql = "UPDATE orders SET status = 'cancelled' WHERE id = $order_id";
        if (mysqli_query($conn, $sql)) {
            log_activity($_SESSION['user_id'], 'cancel_order', "Cancelled order ID: $order_id");
            show_notification('Pesanan berhasil dibatalkan', 'success');
        } else {
            show_notification('Gagal membatalkan pesanan', 'error');
        }
    } else {
        show_notification('Pesanan tidak dapat dibatalkan', 'error');
    }
    
    redirect('orders.php');
}

 $page_title = 'Pesanan Saya - Fashion Store';

// Generate breadcrumb
 $breadcrumb_items = [
    ['name' => 'Home', 'url' => 'index.php'],
    ['name' => 'Pesanan Saya', 'url' => 'orders.php']
];
?>

<?php include 'includes/header.php'; ?>

<!-- Breadcrumb -->
<?php echo generate_breadcrumb($breadcrumb_items); ?>

<!-- Orders Section -->
<section class="orders-section-new">
    <div class="container">
        <div class="orders-header-new">
            <h1 class="page-title">Pesanan Saya</h1>
            <p class="orders-subtitle">Total <?php echo $total_orders; ?> pesanan</p>
        </div>
        
        <div class="orders-container-new">
            <?php if (!empty($orders)): ?>
                <div class="orders-list-new">
                    <?php foreach ($orders as $order): ?>
                        <?php 
                        $order_details = get_order_details($order['id']);
                        $item_count = count($order_details);
                        $first_item = $order_details[0] ?? null;
                        ?>
                        <div class="order-card-new">
                            <div class="order-header-new">
                                <div class="order-info">
                                    <span class="order-id">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
                                    <span class="order-date"><?php echo format_date($order['order_date']); ?></span>
                                </div>
                                <div class="order-status-new">
                                    <?php echo get_status_badge($order['status']); ?>
                                </div>
                            </div>
                            
                            <div class="order-body-new">
                                <div class="order-items-summary">
                                    <?php if ($first_item): ?>
                                        <div class="item-preview">
                                            <!-- PERBAIKAN: Gunakan 'primary_image' dan path yang benar -->
                                            <img src="<?php echo $first_item['primary_image'] ? 'assets/img/' . $first_item['primary_image'] : 'assets/img/placeholder.jpg'; ?>" 
                                                 alt="<?php echo htmlspecialchars($first_item['nama_produk']); ?>">
                                            <div class="item-details">
                                                <p class="item-name"><?php echo htmlspecialchars($first_item['nama_produk']); ?></p>
                                                <?php if ($item_count > 1): ?>
                                                    <p class="item-count">dan <?php echo $item_count - 1; ?> produk lainnya</p>
                                                <?php else: ?>
                                                    <p class="item-count">Qty: <?php echo $first_item['quantity']; ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="order-total-new">
                                    <span class="total-label">Total</span>
                                    <span class="total-value"><?php echo format_rupiah($order['total_price']); ?></span>
                                </div>
                            </div>
                            
                            <div class="order-footer-new">
                                <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn-view-details">
                                    <i class="fas fa-eye"></i> Lihat Detail
                                </a>
                                
                                <?php if ($order['status'] === 'pending'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <input type="hidden" name="cancel_order" value="1">
                                        <button type="submit" class="btn-cancel-order" onclick="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                                            <i class="fas fa-times"></i> Batalkan
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if ($order['status'] === 'completed' || $order['status'] === 'delivered'): ?>
                                    <button class="btn-reorder" onclick="reorderItems(<?php echo $order['id']; ?>)">
                                        <i class="fas fa-redo"></i> Beli Lagi
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php echo generate_pagination($page, $total_pages, 'orders.php'); ?>
                
            <?php else: ?>
                <div class="empty-orders-new">
                    <div class="empty-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <h3>Belum Ada Pesanan</h3>
                    <p>Anda belum memiliki pesanan apapun. Mulai belanja sekarang!</p>
                    <a href="products.php" class="btn-primary">
                        <i class="fas fa-shopping-bag"></i> Mulai Belanja
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Order Status Guide -->
        <div class="status-guide-new">
            <h3 class="guide-title">Panduan Status Pesanan</h3>
            <div class="guide-grid">
                <div class="guide-item">
                    <div class="guide-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h4>Pending</h4>
                    <p>Menunggu konfirmasi pembayaran</p>
                </div>
                <div class="guide-item">
                    <div class="guide-icon processing">
                        <i class="fas fa-box"></i>
                    </div>
                    <h4>Processing</h4>
                    <p>Sedang diproses</p>
                </div>
                <div class="guide-item">
                    <div class="guide-icon shipped">
                        <i class="fas fa-truck"></i>
                    </div>
                    <h4>Shipped</h4>
                    <p>Sedang dalam pengiriman</p>
                </div>
                <div class="guide-item">
                    <div class="guide-icon completed">
                        <i class="fas fa-check"></i>
                    </div>
                    <h4>Completed</h4>
                    <p>Pesanan selesai</p>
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