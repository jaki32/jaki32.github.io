<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!is_admin()) {
    redirect('../login.php');
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $product_id = (int)$_GET['delete'];
    
    // Get product images to delete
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
    
    if (mysqli_query($conn, $sql)) {
        show_notification('Produk berhasil dihapus', 'success');
    } else {
        show_notification('Gagal menghapus produk', 'error');
    }
    
    redirect('products.php');
}

// Pagination
 $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
 $limit = 10;
 $offset = ($page - 1) * $limit;

// Search and filter
 $search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
 $category = isset($_GET['category']) ? clean_input($_GET['category']) : '';

// Build query
 $where_clause = "WHERE 1=1";
if ($search) {
    $where_clause .= " AND (nama_produk LIKE '%$search%' OR deskripsi LIKE '%$search%')";
}
if ($category) {
    $where_clause .= " AND collection = '$category'";
}

// Get total products
 $sql = "SELECT COUNT(*) as total FROM produk $where_clause";
 $result = mysqli_query($conn, $sql);
 $row = mysqli_fetch_assoc($result);
 $total_products = $row['total'];
 $total_pages = ceil($total_products / $limit);

// Get products
 $sql = "SELECT p.*, i.image_path as primary_image 
        FROM produk p 
        LEFT JOIN produk_images i ON p.id = i.product_id AND i.is_primary = 1 
        $where_clause 
        ORDER BY p.created_at DESC 
        LIMIT $limit OFFSET $offset";
 $result = mysqli_query($conn, $sql);
 $products = [];

while ($row = mysqli_fetch_assoc($result)) {
    $products[] = $row;
}

// Get categories for filter
 $sql = "SELECT DISTINCT collection FROM produk WHERE collection IS NOT NULL AND collection != ''";
 $result = mysqli_query($conn, $sql);
 $categories = [];

while ($row = mysqli_fetch_assoc($result)) {
    $categories[] = $row['collection'];
}

 $page_title = 'Kelola Produk - Admin Fashion Store';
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
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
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
                        <a href="products.php" class="active">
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
                <div class="admin-title">Kelola Produk</div>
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

            <!-- Notification -->
            <?php 
            $notification = get_notification();
            if ($notification): 
            ?>
            <div class="notification notification-<?php echo $notification['type']; ?>" id="notification">
                <i class="fas <?php echo $notification['type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <span><?php echo $notification['message']; ?></span>
                <button class="notification-close" onclick="closeNotification()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <?php endif; ?>
            
            <!-- Filters -->
            <div class="admin-filters">
                <div class="filter-group">
                    <label for="search">Cari Produk:</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Nama atau deskripsi produk">
                </div>
                
                <div class="filter-group">
                    <label for="category">Kategori:</label>
                    <select id="category" name="category">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category == $cat ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(ucfirst($cat)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button class="btn-filter" onclick="filterProducts()">Filter</button>
                <a href="products.php" class="btn-filter" style="background: #95a5a6;">Reset</a>
            </div>
            
            <!-- Products Table -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">Daftar Produk</h3>
                    <a href="add_product.php" class="btn-add">
                        <i class="fas fa-plus"></i> Tambah Produk
                    </a>
                </div>
                <div class="admin-card-body">
                    <?php if (!empty($products)): ?>
                        <div class="admin-table-wrapper">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Gambar</th>
                                        <th>Nama Produk</th>
                                        <th>Harga</th>
                                        <th>Kategori</th>
                                        <th>Stok</th>
                                        <th>Tanggal Dibuat</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td>
                                                <?php if ($product['primary_image']): ?>
                                                    <img src="../assets/img/<?php echo htmlspecialchars($product['primary_image']); ?>" 
                                                         alt="<?php echo htmlspecialchars($product['nama_produk']); ?>"
                                                         style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px;">
                                                <?php else: ?>
                                                    <div style="width: 50px; height: 50px; background: #f8f9fa; border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                                                        <i class="fas fa-image" style="color: #ddd;"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="font-weight: 600;"><?php echo htmlspecialchars($product['nama_produk']); ?></div>
                                                <div style="font-size: 12px; color: #666; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                    <?php echo htmlspecialchars(substr($product['deskripsi'], 0, 50)) . '...'; ?>
                                                </div>
                                            </td>
                                            <td><?php echo format_rupiah($product['harga']); ?></td>
                                            <td><?php echo $product['collection'] ? htmlspecialchars($product['collection']) : '-'; ?></td>
                                            <td>
                                                <span style="color: #2ecc71;">Tersedia</span>
                                            </td>
                                            <td><?php echo format_date($product['created_at']); ?></td>
                                            <td>
                                                <div class="table-actions">
                                                    <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn-edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="products.php?delete=<?php echo $product['id']; ?>" class="btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="admin-pagination">
                            <?php if ($total_pages > 1): ?>
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="pagination-link">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="pagination-link active"><?php echo $i; ?></span>
                                    <?php elseif ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="pagination-link">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                        <span class="pagination-dots">...</span>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="pagination-link">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div style="margin-top: 20px; color: #666; font-size: 14px;">
                            Menampilkan <?php echo count($products); ?> dari <?php echo $total_products; ?> produk
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-box"></i>
                            </div>
                            <h3>Belum Ada Produk</h3>
                            <p>Belum ada produk yang ditambahkan</p>
                            <a href="add_product.php" class="btn-add">Tambah Produk Pertama</a>
                        </div>
                    <?php endif; ?>
                </div>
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

    function filterProducts() {
        const search = document.getElementById('search').value;
        const category = document.getElementById('category').value;
        
        let url = 'products.php?';
        const params = [];
        
        if (search) params.push('search=' + encodeURIComponent(search));
        if (category) params.push('category=' + encodeURIComponent(category));
        
        url += params.join('&');
        window.location.href = url;
    }

    function closeNotification() {
        const notification = document.getElementById('notification');
        if (notification) {
            notification.remove();
        }
    }

    // Handle Enter key in search input
    document.getElementById('search').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            filterProducts();
        }
    });

    // Handle change in category select
    document.getElementById('category').addEventListener('change', function() {
        filterProducts();
    });

    // Close mobile menu when clicking outside
    document.addEventListener('click', function(e) {
        const sidebar = document.querySelector('.admin-sidebar');
        const toggle = document.querySelector('.mobile-menu-toggle');
        
        if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
            sidebar.classList.remove('active');
        }
    });
    </script>
</body>
</html>