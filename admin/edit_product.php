<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

// pengecekan apakah login sebagai admin
if (!is_admin()) {
    redirect('../login.php');
}

// Mendapatkan ID produk dari parameter URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    redirect('products.php');
}

// Mendapatkan data produk
$sql = "SELECT * FROM produk WHERE id = $product_id";
$result = mysqli_query($conn, $sql);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    show_notification('Produk tidak ditemukan', 'error');
    redirect('products.php');
}

// Mendapatkan gambar produk 
$sql = "SELECT * FROM produk_images WHERE product_id = $product_id ORDER BY is_primary DESC";
$result = mysqli_query($conn, $sql);
$images = [];

while ($row = mysqli_fetch_assoc($result)) {
    $images[] = $row;
}

//  Proses melakukan update produk yang dipilih
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_produk = clean_input($_POST['nama_produk']);
    $harga = (float)$_POST['harga'];
    $deskripsi = clean_input($_POST['deskripsi']);
    $collection = clean_input($_POST['collection']);
    
    // Validasi data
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
        // Update produk di database
        $sql = "UPDATE produk SET 
                nama_produk = '$nama_produk', 
                harga = $harga, 
                deskripsi = '$deskripsi', 
                collection = " . ($collection ? "'$collection'" : "NULL") . " 
                WHERE id = $product_id";
        
        if (mysqli_query($conn, $sql)) {
            // proses upload gambar baru jika ada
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
                            $is_primary = (count($images) == 0 && $key == 0) ? 1 : 0;
                            $sql = "INSERT INTO produk_images (product_id, image_path, is_primary) 
                                    VALUES ($product_id, '$filename', $is_primary)";
                            mysqli_query($conn, $sql);
                        }
                    }
                }
            }
            
            show_notification('Produk berhasil diperbarui', 'success');
            redirect('products.php');
        } else {
            show_notification('Gagal memperbarui produk', 'error');
        }
    } else {
        foreach ($errors as $error) {
            show_notification($error, 'error');
        }
    }
}

// Handle image deletion
if (isset($_GET['delete_image']) && is_numeric($_GET['delete_image'])) {
    $image_id = (int)$_GET['delete_image'];
    
    // Get image path
    $sql = "SELECT image_path FROM produk_images WHERE id = $image_id AND product_id = $product_id";
    $result = mysqli_query($conn, $sql);
    $image = mysqli_fetch_assoc($result);
    
    if ($image) {
        // Delete file
        delete_image($image['image_path'], '../assets/img/');
        
        // Delete from database
        $sql = "DELETE FROM produk_images WHERE id = $image_id";
        mysqli_query($conn, $sql);
        
        // If this was primary image, set another as primary
        $sql = "SELECT id FROM produk_images WHERE product_id = $product_id ORDER BY id LIMIT 1";
        $result = mysqli_query($conn, $sql);
        if ($row = mysqli_fetch_assoc($result)) {
            $sql = "UPDATE produk_images SET is_primary = 1 WHERE id = {$row['id']}";
            mysqli_query($conn, $sql);
        }
        
        show_notification('Gambar berhasil dihapus', 'success');
        redirect("edit_product.php?id=$product_id");
    }
}

// Handle setting primary image
if (isset($_GET['set_primary']) && is_numeric($_GET['set_primary'])) {
    $image_id = (int)$_GET['set_primary'];
    
    // Remove primary from all images
    $sql = "UPDATE produk_images SET is_primary = 0 WHERE product_id = $product_id";
    mysqli_query($conn, $sql);
    
    // Set new primary
    $sql = "UPDATE produk_images SET is_primary = 1 WHERE id = $image_id AND product_id = $product_id";
    mysqli_query($conn, $sql);
    
    show_notification('Gambar utama berhasil diubah', 'success');
    redirect("edit_product.php?id=$product_id");
}

$page_title = 'Edit Produk - Admin Fashion Store';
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
                <div class="admin-title">Edit Produk</div>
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
            
            <!-- Edit Product Form -->
            <div class="admin-form">
                <h2 class="form-title">Edit Produk</h2>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nama_produk">Nama Produk *</label>
                            <input type="text" id="nama_produk" name="nama_produk" required 
                                   value="<?php echo htmlspecialchars($product['nama_produk']); ?>"
                                   placeholder="Masukkan nama produk">
                        </div>
                        
                        <div class="form-group">
                            <label for="harga">Harga *</label>
                            <input type="number" id="harga" name="harga" required 
                                   value="<?php echo $product['harga']; ?>"
                                   placeholder="0" min="0" step="0.01">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="collection">Kategori</label>
                        <input type="text" id="collection" name="collection" 
                               value="<?php echo htmlspecialchars($product['collection']); ?>"
                               placeholder="Contoh: Dress, Kemeja, Celana">
                    </div>
                    
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi *</label>
                        <textarea id="deskripsi" name="deskripsi" required rows="6" 
                                  placeholder="Deskripsikan produk secara detail..."><?php echo htmlspecialchars($product['deskripsi']); ?></textarea>
                    </div>
                    
                    <!-- Current Images -->
                    <?php if (!empty($images)): ?>
                    <div class="form-group">
                        <label>Gambar Saat Ini</label>
                        <div class="image-preview">
                            <?php foreach ($images as $image): ?>
                                <div class="preview-item">
                                    <img src="../assets/img/<?php echo htmlspecialchars($image['image_path']); ?>" alt="Product Image">
                                    <div style="position: absolute; top: 5px; right: 5px; display: flex; gap: 5px;">
                                        <?php if (!$image['is_primary']): ?>
                                            <a href="edit_product.php?id=<?php echo $product_id; ?>&set_primary=<?php echo $image['id']; ?>" 
                                               class="remove-image" style="background: #3498db;" title="Jadikan Gambar Utama">
                                                <i class="fas fa-star"></i>
                                            </a>
                                        <?php else: ?>
                                            <span style="background: #2ecc71; color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px;">UTAMA</span>
                                        <?php endif; ?>
                                        <a href="edit_product.php?id=<?php echo $product_id; ?>&delete_image=<?php echo $image['id']; ?>" 
                                           class="remove-image" onclick="return confirm('Hapus gambar ini?')" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label>Tambah Gambar Baru</label>
                        <div class="image-upload" onclick="document.getElementById('images').click()">
                            <div class="upload-icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <div class="upload-text">Klik untuk upload gambar</div>
                            <div class="upload-hint">Maksimal 5MB per gambar. Format: JPG, PNG, GIF</div>
                        </div>
                        <input type="file" id="images" name="images[]" multiple accept="image/*" style="display: none;" onchange="previewNewImages(event)">
                        
                        <div id="newImagePreview" class="image-preview"></div>
                    </div>
                    
                    <div class="form-actions">
                        <a href="products.php" class="btn-cancel">Batal</a>
                        <button type="submit" class="btn-submit">Update Produk</button>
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
        
        function previewNewImages(event) {
            const files = event.target.files;
            const preview = document.getElementById('newImagePreview');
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
                            <button type="button" class="remove-image" onclick="removeNewImage(this)">
                                <i class="fas fa-times"></i>
                            </button>
                        `;
                        preview.appendChild(previewItem);
                    };
                    
                    reader.readAsDataURL(file);
                }
            }
        }
        
        function removeNewImage(button) {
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