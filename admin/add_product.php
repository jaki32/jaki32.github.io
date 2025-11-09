<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!is_admin()) {
    redirect('../login.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_produk = clean_input($_POST['nama_produk']);
    $harga = (float)$_POST['harga'];
    $deskripsi = clean_input($_POST['deskripsi']);
    $collection = clean_input($_POST['collection']);
    
    // Validation
    $errors = [];
    
    if (empty($nama_produk)) {
        $errors[] = 'Nama produk harus diisi';
    }
    
    if ($harga <= 0) {
        $errors[] = 'Harga harus lebih dari 0';
    }
    
    if (empty($deskripsi)) {
        $errors[] = 'Deskripsi harus diisi';
    }
    
    if (empty($errors)) {
        // Insert product
        $sql = "INSERT INTO produk (nama_produk, harga, deskripsi, collection, created_at) 
                VALUES ('$nama_produk', $harga, '$deskripsi', " . ($collection ? "'$collection'" : "NULL") . ", NOW())";
        
        if (mysqli_query($conn, $sql)) {
            $product_id = mysqli_insert_id($conn);
            
            // Handle image uploads
            if (!empty($_FILES['images']['name'][0])) {
                $upload_dir = '../assets/img/';
                
                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    if (is_uploaded_file($tmp_name)) {
                        $file_info = [
                            'name' => $_FILES['images']['name'][$key],
                            'tmp_name' => $tmp_name,
                            'error' => $_FILES['images']['error'][$key],
                            'size' => $_FILES['images']['size'][$key]
                        ];
                        
                        $filename = upload_image($file_info, $upload_dir);
                        
                        if ($filename) {
                            $is_primary = ($key == 0) ? 1 : 0;
                            $sql = "INSERT INTO produk_images (product_id, image_path, is_primary) 
                                    VALUES ($product_id, '$filename', $is_primary)";
                            mysqli_query($conn, $sql);
                        }
                    }
                }
            }
            
            show_notification('Produk berhasil ditambahkan', 'success');
            redirect('products.php');
        } else {
            show_notification('Gagal menambahkan produk', 'error');
        }
    } else {
        foreach ($errors as $error) {
            show_notification($error, 'error');
        }
    }
}

$page_title = 'Tambah Produk - Admin Fashion Store';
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
                        <a href="add_product.php" class="active">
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
                <div class="admin-title">Tambah Produk</div>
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
            
            <!-- Add Product Form -->
            <div class="admin-form">
                <h2 class="form-title">Tambah Produk Baru</h2>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nama_produk">Nama Produk *</label>
                            <input type="text" id="nama_produk" name="nama_produk" required 
                                   value="<?php echo isset($_POST['nama_produk']) ? htmlspecialchars($_POST['nama_produk']) : ''; ?>"
                                   placeholder="Masukkan nama produk">
                        </div>
                        
                        <div class="form-group">
                            <label for="harga">Harga *</label>
                            <input type="number" id="harga" name="harga" required 
                                   value="<?php echo isset($_POST['harga']) ? htmlspecialchars($_POST['harga']) : ''; ?>"
                                   placeholder="0" min="0" step="0.01">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="collection">Kategori</label>
                        <input type="text" id="collection" name="collection" 
                               value="<?php echo isset($_POST['collection']) ? htmlspecialchars($_POST['collection']) : ''; ?>"
                               placeholder="Contoh: Dress, Kemeja, Celana">
                    </div>
                    
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi *</label>
                        <textarea id="deskripsi" name="deskripsi" required rows="6" 
                                  placeholder="Deskripsikan produk secara detail..."><?php echo isset($_POST['deskripsi']) ? htmlspecialchars($_POST['deskripsi']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Gambar Produk</label>
                        <div class="image-upload" onclick="document.getElementById('images').click()">
                            <div class="upload-icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <div class="upload-text">Klik untuk upload gambar</div>
                            <div class="upload-hint">Maksimal 5MB per gambar. Format: JPG, PNG, GIF</div>
                        </div>
                        <input type="file" id="images" name="images[]" multiple accept="image/*" style="display: none;" onchange="previewImages(event)">
                        
                        <div id="imagePreview" class="image-preview"></div>
                    </div>
                    
                    <div class="form-actions">
                        <a href="products.php" class="btn-cancel">Batal</a>
                        <button type="submit" class="btn-submit">Tambah Produk</button>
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
        
        function previewImages(event) {
            const files = event.target.files;
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        const previewItem = document.createElement('div');
                        previewItem.className = 'preview-item';
                        previewItem.innerHTML = `
                            <img src="${e.target.result}" alt="Preview">
                            <button type="button" class="remove-image" onclick="removeImage(this)">
                                <i class="fas fa-times"></i>
                            </button>
                        `;
                        preview.appendChild(previewItem);
                    };
                    
                    reader.readAsDataURL(file);
                }
            }
        }
        
        function removeImage(button) {
            button.parentElement.remove();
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
            const harga = parseFloat(document.getElementById('harga').value);
            
            if (harga <= 0) {
                e.preventDefault();
                alert('Harga harus lebih dari 0');
                document.getElementById('harga').focus();
                return false;
            }
        });
    </script>
</body>
</html>