<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    // Jika sudah login dan adalah admin, redirect ke dashboard
    if (is_admin()) {
        redirect('admin/');
    } else {
        redirect('index.php');
    }
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        show_notification('Username dan password harus diisi', 'error');
    } else {
        $sql = "SELECT * FROM users WHERE username = '$username'";
        $result = mysqli_query($conn, $sql);
        
        if ($user = mysqli_fetch_assoc($result)) {
            if (verify_password($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                
                // Log activity
                log_activity($user['id'], 'login', 'User logged in');
                
                // --- PERUBAAN UTAMA ---
                // Cek role user setelah login
                if ($user['role'] === 'admin') {
                    show_notification('Login berhasil! Selamat datang di Admin Panel', 'success');
                    redirect('admin/'); // Redirect ke dashboard admin
                } else {
                    show_notification('Login berhasil! Selamat datang kembali', 'success');
                    $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
                    redirect($redirect);
                }
                
            } else {
                show_notification('Password salah', 'error');
            }
        } else {
            show_notification('Username tidak ditemukan', 'error');
        }
    }
}

 $page_title = 'Login - Fashion Store';
?>

<?php include 'includes/header.php'; ?>

<!-- Login Section -->
<section class="auth-section">
    <div class="auth-container">
        <div class="auth-header">
            <h2 class="auth-title">Selamat Datang Kembali</h2>
            <p class="auth-subtitle">Login untuk melanjutkan belanja</p>
        </div>
        
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required 
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       placeholder="Masukkan username">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Masukkan password">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                    <input type="checkbox" name="remember" style="width: auto;">
                    <span style="color: #666; font-size: 14px;">Ingat saya</span>
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
        </form>
        
        <div class="auth-link">
            <p>Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
            <p style="margin-top: 10px;"><a href="reset_admin.php" style="color: #666; font-size: 14px;">Reset Admin</a></p>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>