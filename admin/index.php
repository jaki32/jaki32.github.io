<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

// --- LOGIKA PENGECEKAN SESSION (GATEKEEPER) ---

// Cek apakah user sudah login
if (!is_logged_in()) {
    // Jika belum login, arahkan ke halaman login user
    redirect('../login.php?redirect=admin/');
}

// Cek apakah user adalah admin
if (!is_admin()) {
    // Jika bukan admin, tampilkan halaman error atau arahkan kembali
    show_notification('Anda tidak memiliki izin untuk mengakses halaman admin', 'error');
    redirect('../index.php');
}

// --- JIKA SUDAH LOGIN DAN ADMIN, TAMPILKAN DASHBOARD ---

 $page_title = 'Dashboard Admin - Fashion Store';

// Handle reset request (dipindahkan dari bawah ke atas)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_admin'])) {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username harus diisi';
    }
    
    if (empty($password)) {
        $errors[] = 'Password harus diisi';
    } elseif (!validate_password($password)) {
        $errors[] = 'Password minimal 6 karakter';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Password dan konfirmasi password tidak cocok';
    }
    
    if (empty($errors)) {
        // Hash password
        $hashed_password = hash_password($password);
        
        // Check if admin exists
        $sql = "SELECT id FROM users WHERE username = '$username' AND role = 'admin'";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) > 0) {
            // Update existing admin
            $admin_id = mysqli_fetch_assoc($result)['id'];
            $sql = "UPDATE users SET password = '$hashed_password' WHERE id = $admin_id";
            
            if (mysqli_query($conn, $sql)) {
                show_notification('Password admin berhasil direset', 'success');
            } else {
                show_notification('Gagal mereset password admin', 'error');
            }
        } else {
            // Create new admin
            $sql = "INSERT INTO users (username, password, role, created_at) 
                    VALUES ('$username', '$hashed_password', 'admin', NOW())";
            
            if (mysqli_query($conn, $sql)) {
                show_notification('Admin baru berhasil dibuat', 'success');
            } else {
                show_notification('Gagal membuat admin baru', 'error');
            }
        }
    } else {
        foreach ($errors as $error) {
            show_notification($error, 'error');
        }
    }
}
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
                        <a href="index.php" class="active">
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
                <div class="admin-title">Dashboard</div>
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

            <!-- Dashboard Stats -->
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-value">
                        <?php 
                        $sql = "SELECT COUNT(*) as total FROM produk";
                        $result = mysqli_query($conn, $sql);
                        $row = mysqli_fetch_assoc($result);
                        echo number_format($row['total']);
                        ?>
                    </div>
                    <div class="stat-label">Total Produk</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-value">
                        <?php 
                        $sql = "SELECT COUNT(*) as total FROM orders";
                        $result = mysqli_query($conn, $sql);
                        $row = mysqli_fetch_assoc($result);
                        echo number_format($row['total']);
                        ?>
                    </div>
                    <div class="stat-label">Total Pesanan</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value">
                        <?php 
                        $sql = "SELECT COUNT(*) as total FROM users WHERE role = 'user'";
                        $result = mysqli_query($conn, $sql);
                        $row = mysqli_fetch_assoc($result);
                        echo number_format($row['total']);
                        ?>
                    </div>
                    <div class="stat-label">Total Pelanggan</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon red">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-value">
                        <?php 
                        $sql = "SELECT COUNT(*) as total FROM reviews";
                        $result = mysqli_query($conn, $sql);
                        $row = mysqli_fetch_assoc($result);
                        echo number_format($row['total']);
                        ?>
                    </div>
                    <div class="stat-label">Total Review</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">Aksi Cepat</h3>
                </div>
                <div class="admin-card-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <a href="products.php" class="btn btn-primary" style="text-decoration: none; text-align: center;">
                        <i class="fas fa-box"></i> Kelola Produk
                    </a>
                    <a href="orders.php" class="btn btn-primary" style="text-decoration: none; text-align: center;">
                        <i class="fas fa-shopping-cart"></i> Kelola Pesanan
                    </a>
                    <a href="add_product.php" class="btn btn-secondary" style="text-decoration: none; text-align: center;">
                        <i class="fas fa-plus"></i> Tambah Produk
                    </a>
                    <a href="../index.php" target="_blank" class="btn btn-secondary" style="text-decoration: none; text-align: center;">
                        <i class="fas fa-store"></i> Lihat Toko
                    </a>
                </div>
                </div>
            </div>

            <!-- Admin Management Section (Fitur Reset Admin) -->
            <div class="admin-card" style="margin-top: 20px;">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">Manajemen Admin</h3>
                </div>
                <div class="admin-card-body">
                    <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                        <h4 style="color: #856404; margin-bottom: 10px;">
                            <i class="fas fa-exclamation-triangle"></i> Perhatian
                        </h4>
                        <p style="color: #856404; margin: 0; font-size: 14px;">
                            Formulir ini digunakan untuk mereset password admin atau membuat akun admin baru. 
                            Gunakan dengan hati-hati.
                        </p>
                    </div>
                    
                    <form method="POST" class="admin-form">
                        <input type="hidden" name="reset_admin" value="1">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="username">Username Admin</label>
                                <input type="text" id="username" name="username" required 
                                       value="admin"
                                       placeholder="Masukkan username admin">
                            </div>
                            
                            <div class="form-group">
                                <label for="password">Password Baru</label>
                                <input type="password" id="password" name="password" required placeholder="Masukkan password baru">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Konfirmasi Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Masukkan kembali password">
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-submit">Reset / Buat Admin</button>
                        </div>
                    </form>
                    
                    <!-- Current Admin Info -->
                    <?php
                    $sql = "SELECT username, created_at FROM users WHERE role = 'admin' ORDER BY created_at DESC";
                    $result = mysqli_query($conn, $sql);
                    $admins = [];
                    
                    while ($row = mysqli_fetch_assoc($result)) {
                        $admins[] = $row;
                    }
                    
                    if (!empty($admins)):
                    ?>
                    <h4 style="margin: 30px 0 15px; color: #333;">Admin Accounts</h4>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                        <?php foreach ($admins as $admin): ?>
                            <div style="padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                <div style="font-weight: 600; color: #333;"><?php echo htmlspecialchars($admin['username']); ?></div>
                                <div style="font-size: 12px; color: #666;">
                                    Dibuat: <?php echo format_datetime($admin['created_at']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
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

    function closeNotification() {
        const notification = document.getElementById('notification');
        if (notification) {
            notification.remove();
        }
    }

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