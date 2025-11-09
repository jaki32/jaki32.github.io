<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username harus diisi';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username minimal 3 karakter';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username hanya boleh mengandung huruf, angka, dan underscore';
    }
    
    if (empty($email)) {
        $errors[] = 'Email harus diisi';
    } elseif (!validate_email($email)) {
        $errors[] = 'Format email tidak valid';
    }
    
    if (empty($password)) {
        $errors[] = 'Password harus diisi';
    } elseif (!validate_password($password)) {
        $errors[] = 'Password minimal 6 karakter';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Password dan konfirmasi password tidak cocok';
    }
    
    // Check if username already exists
    $sql = "SELECT id FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $sql);
    if (mysqli_num_rows($result) > 0) {
        $errors[] = 'Username sudah digunakan';
    }
    
    // Check if email already exists
    $sql = "SELECT id FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $sql);
    if (mysqli_num_rows($result) > 0) {
        $errors[] = 'Email sudah digunakan';
    }
    
    if (empty($errors)) {
        // Hash password
        $hashed_password = hash_password($password);
        
        // Insert user
        $sql = "INSERT INTO users (username, email, password, role, created_at) 
                VALUES ('$username', '$email', '$hashed_password', 'user', NOW())";
        
        if (mysqli_query($conn, $sql)) {
            show_notification('Registrasi berhasil! Silakan login', 'success');
            redirect('login.php');
        } else {
            show_notification('Registrasi gagal. Silakan coba lagi', 'error');
        }
    } else {
        foreach ($errors as $error) {
            show_notification($error, 'error');
        }
    }
}

$page_title = 'Register - Fashion Store';
?>

<?php include 'includes/header.php'; ?>

<!-- Register Section -->
<section class="auth-section">
    <div class="auth-container">
        <div class="auth-header">
            <h2 class="auth-title">Buat Akun Baru</h2>
            <p class="auth-subtitle">Daftar untuk mulai berbelanja</p>
        </div>
        
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required 
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       placeholder="Masukkan username">
                <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                    Minimal 3 karakter, hanya huruf, angka, dan underscore
                </small>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       placeholder="Masukkan email">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Masukkan password">
                <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                    Minimal 6 karakter
                </small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required placeholder="Masukkan kembali password">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer;">
                    <input type="checkbox" name="terms" required style="width: auto; margin-top: 4px;">
                    <span style="color: #666; font-size: 14px;">
                        Saya setuju dengan <a href="#" style="color: #000;">Syarat & Ketentuan</a> 
                        dan <a href="#" style="color: #000;">Kebijakan Privasi</a>
                    </span>
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Daftar</button>
        </form>
        
        <div class="auth-link">
            <p>Sudah punya akun? <a href="login.php">Login sekarang</a></p>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>