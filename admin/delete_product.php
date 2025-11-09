<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!is_admin()) {
    redirect('../login.php');
}

// Get product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    redirect('products.php');
}

// Get product data
$sql = "SELECT * FROM produk WHERE id = $product_id";
$result = mysqli_query($conn, $sql);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    show_notification('Produk tidak ditemukan', 'error');
    redirect('products.php');
}

// Handle confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Get and delete product images
        $sql = "SELECT image_path FROM produk_images WHERE product_id = $product_id";
        $result = mysqli_query($conn, $sql);
        
        while ($row = mysqli_fetch_assoc($result)) {
            delete_image($row['image_path'], '../assets/img/');
        }
        
        // Delete product images from database
        $sql = "DELETE FROM produk_images WHERE product_id = $product_id";
        mysqli_query($conn, $sql);
        
        // Delete product
        $sql = "DELETE FROM produk WHERE id = $product_id";
        mysqli_query($conn, $sql);
        
        // Commit transaction
        mysqli_commit($conn);
        
        show_notification('Produk berhasil dihapus', 'success');
        redirect('products.php');
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        show_notification('Gagal menghapus produk', 'error');
        redirect('products.php');
    }
}

$page_title = 'Hapus Produk - Admin Fashion Store';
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
                <div class="admin-title">Hapus Produk</div>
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
            
            <!-- Delete Confirmation -->
            <div class="admin-form">
                <div class="alert alert-error" style="margin-bottom: 30px;">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Perhatian!</strong> Tindakan ini tidak dapat dibatalkan.
                </div>
                
                <h2 class="form-title">Konfirmasi Hapus Produk</h2>
                
                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                    <h3 style="margin-bottom: 15px; color: #333;"><?php echo htmlspecialchars($product['nama_produk']); ?></h3>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px;">
                        <div>
                            <strong>Harga:</strong> <?php echo format_rupiah($product['harga']); ?>
                        </div>
                        <div>
                            <strong>Kategori:</strong> <?php echo $product['collection'] ? htmlspecialchars($product['collection']) : '-'; ?>
                        </div>
                        <div>
                            <strong>Dibuat:</strong> <?php echo format_date($product['created_at']); ?>
                        </div>
                    </div>
                    
                    <div>
                        <strong>Deskripsi:</strong><br>
                        <?php echo nl2br(htmlspecialchars(substr($product['deskripsi'], 0, 200)) . '...'); ?>
                    </div>
                </div>
                
                <form method="POST">
                    <div style="margin-bottom: 20px;">
                        <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer;">
                            <input type="checkbox" name="confirm_delete" required style="width: auto; margin-top: 4px;">
                            <span style="color: #666;">
                                Saya understand bahwa menghapus produk ini akan menghapus semua data terkait 
                                dan tindakan ini tidak dapat dibatalkan.
                            </span>
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <a href="products.php" class="btn-cancel">Batal</a>
                        <button type="submit" class="btn-submit" style="background: #e74c3c;">
                            <i class="fas fa-trash"></i> Hapus Produk
                        </button>
                    </div>
                </form>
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
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const checkbox = document.querySelector('input[name="confirm_delete"]');
            
            if (!checkbox.checked) {
                e.preventDefault();
                alert('Anda harus menyetujui konfirmasi penghapusan');
                return false;
            }
            
            if (!confirm('Apakah Anda yakin ingin menghapus produk ini? Tindakan ini tidak dapat dibatalkan.')) {
                e.preventDefault();
                return false;
            }
        });
    </script>
</body>
</html>