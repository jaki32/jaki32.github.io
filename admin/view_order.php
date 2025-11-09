<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!is_admin()) {
    redirect('../login.php');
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
        WHERE o.id = $order_id";
$result = mysqli_query($conn, $sql);
$order = mysqli_fetch_assoc($result);

if (!$order) {
    show_notification('Pesanan tidak ditemukan', 'error');
    redirect('orders.php');
}

// Get order items
$sql = "SELECT od.*, p.nama_produk, p.gambar 
        FROM order_details od 
        JOIN produk p ON od.product_id = p.id 
        WHERE od.order_id = $order_id";
$result = mysqli_query($conn, $sql);
$order_items = [];

while ($row = mysqli_fetch_assoc($result)) {
    $order_items[] = $row;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $status = clean_input($_POST['status']);
    
    $valid_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled', 'completed'];
    
    if (in_array($status, $valid_statuses)) {
        $sql = "UPDATE orders SET status = '$status' WHERE id = $order_id";
        
        if (mysqli_query($conn, $sql)) {
            show_notification('Status pesanan berhasil diperbarui', 'success');
            
            // Update order data
            $order['status'] = $status;
        } else {
            show_notification('Gagal memperbarui status pesanan', 'error');
        }
    }
}

$page_title = 'Detail Pesanan #' . str_pad($order['id'], 6, '0', STR_PAD_LEFT) . ' - Admin Fashion Store';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Admin CSS -->
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-header">
                <h1>FASHION STORE</h1>
                <small>Admin Panel</small>
            </div>
            
            <nav class="admin-nav">
                <ul>
                    <li>
                        <a href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="products.php">
                            <i class="fas fa-box"></i>
                            Produk
                        </a>
                    </li>
                    <li>
                        <a href="add_product.php">
                            <i class="fas fa-plus"></i>
                            Tambah Produk
                        </a>
                    </li>
                    <li>
                        <a href="orders.php">
                            <i class="fas fa-shopping-cart"></i>
                            Pesanan
                        </a>
                    </li>
                    <li>
                        <a href="../orders.php" target="_blank">
                            <i class="fas fa-users"></i>
                            Pelanggan
                        </a>
                    </li>
                    <li>
                        <a href="../index.php" target="_blank">
                            <i class="fas fa-store"></i>
                            Lihat Toko
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-main">
            <!-- Topbar -->
            <div class="admin-topbar">
                <div class="admin-title">Detail Pesanan #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></div>
                <div class="admin-user">
                    <div class="admin-user-info">
                        <div class="admin-user-name"><?php echo $_SESSION['username']; ?></div>
                        <div class="admin-user-role">Administrator</div>
                    </div>
                    <a href="../logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
            
            <!-- Order Details -->
            <div class="order-details">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <div>
                        <h2 style="margin: 0; color: #333;">Informasi Pesanan</h2>
                        <p style="margin: 5px 0 0 0; color: #666;">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></p>
                    </div>
                    <div>
                        <?php echo get_status_badge($order['status']); ?>
                    </div>
                </div>
                
                <div class="order-header-info">
                    <div class="info-item">
                        <span class="info-label">Tanggal Pesanan:</span>
                        <span class="info-value"><?php echo format_datetime($order['order_date']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Nama Pelanggan:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['username']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Email Pelanggan:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['email']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Alamat Pengiriman:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['shipping_address']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Total Pembayaran:</span>
                        <span class="info-value" style="font-weight: 700; color: #000; font-size: 18px;">
                            <?php echo format_rupiah($order['total_price']); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Update Status Form -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">Update Status Pesanan</h3>
                </div>
                <div class="admin-card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label for="status">Status Pesanan:</label>
                            <select name="status" id="status" required>
                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="completed" <?php echo $order['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        
                        <button type="submit" name="update_status" class="btn-submit">
                            <i class="fas fa-save"></i> Update Status
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Order Items -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">Produk yang Dipesan</h3>
                </div>
                <div class="admin-card-body">
                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Gambar</th>
                                    <th>Nama Produk</th>
                                    <th>Harga</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_items as $item): ?>
                                    <tr>
                                        <td>
                                            <?php if ($item['gambar']): ?>
                                                <img src="../assets/img/<?php echo htmlspecialchars($item['gambar']); ?>" 
                                                     alt="<?php echo htmlspecialchars($item['nama_produk']); ?>"
                                                     style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px;">
                                            <?php else: ?>
                                                <div style="width: 50px; height: 50px; background: #f8f9fa; border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-image" style="color: #ddd;"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="../product_detail.php?id=<?php echo $item['product_id']; ?>" target="_blank" style="color: #333; text-decoration: none;">
                                                <?php echo htmlspecialchars($item['nama_produk']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo format_rupiah($item['price']); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td><strong><?php echo format_rupiah($item['price'] * $item['quantity']); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="order-summary">
                        <div class="summary-item">
                            <span class="summary-label">Subtotal:</span>
                            <span class="summary-value">
                                <?php 
                                $subtotal = 0;
                                foreach ($order_items as $item) {
                                    $subtotal += $item['price'] * $item['quantity'];
                                }
                                echo format_rupiah($subtotal);
                                ?>
                            </span>
                        </div>
                        
                        <div class="summary-item">
                            <span class="summary-label">Biaya Pengiriman:</span>
                            <span class="summary-value">
                                <?php 
                                $shipping_cost = $order['total_price'] - $subtotal;
                                echo $shipping_cost > 0 ? format_rupiah($shipping_cost) : 'GRATIS';
                                ?>
                            </span>
                        </div>
                        
                        <div class="summary-item total">
                            <span class="summary-label">Total Pembayaran:</span>
                            <span class="summary-value"><?php echo format_rupiah($order['total_price']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div style="margin-top: 30px; text-align: center;">
                <a href="orders.php" class="btn-cancel">
                    <i class="fas fa-arrow-left"></i> Kembali ke Daftar Pesanan
                </a>
                
                <button class="btn btn-secondary" onclick="window.print()" style="margin-left: 15px;">
                    <i class="fas fa-print"></i> Cetak Pesanan
                </button>
                
                <a href="../order_details.php?id=<?php echo $order['id']; ?>" target="_blank" class="btn btn-primary" style="margin-left: 15px;">
                    <i class="fas fa-external-link-alt"></i> Lihat di Frontend
                </a>
            </div>
        </main>
    </div>
    
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
        <i class="fas fa-bars"></i>
    </button>
    
    <script>
        function toggleMobileMenu() {
            const sidebar = document.querySelector('.admin-sidebar');
            sidebar.classList.toggle('active');
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(e) {
            const sidebar = document.querySelector('.admin-sidebar');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        });
        
        // Auto-refresh when status changes
        document.getElementById('status').addEventListener('change', function() {
            if (confirm('Update status pesanan?')) {
                this.form.submit();
            } else {
                // Reset to original value
                this.value = '<?php echo $order['status']; ?>';
            }
        });
    </script>
    
    <style>
        @media print {
            .admin-sidebar, .admin-topbar, .admin-card-header, form, .btn, .mobile-menu-toggle {
                display: none !important;
            }
            
            .admin-main {
                margin-left: 0 !important;
            }
            
            .admin-card {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
            
            body {
                background: white !important;
            }
        }
    </style>
</body>
</html>