<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Redirect if not logged in
if (!is_logged_in()) {
    show_notification('Silakan login terlebih dahulu', 'error');
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

// Check if cart is empty
if (empty($_SESSION['cart'])) {
    show_notification('Keranjang belanja kosong', 'error');
    redirect('cart.php');
}

// Get cart items
 $cart_items = [];
 $cart_total = 0;

foreach ($_SESSION['cart'] as $product_id => $quantity) {
    $product = get_product($product_id);
    if ($product) {
        $product['quantity'] = $quantity;
        $product['subtotal'] = $product['harga'] * $quantity;
        $cart_items[] = $product;
        $cart_total += $product['subtotal'];
    }
}

// Get user data
 $user = get_user_data($_SESSION['user_id']);

// Handle checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = clean_input($_POST['fullname']);
    $phone = clean_input($_POST['phone']);
    $email = clean_input($_POST['email']);
    $province = clean_input($_POST['province']);
    $city = clean_input($_POST['city']);
    $postal_code = clean_input($_POST['postal_code']);
    $shipping_address = clean_input($_POST['shipping_address']);
    $notes = clean_input($_POST['notes']);
    
    // Validation
    $errors = [];
    
    if (empty($fullname)) $errors[] = 'Nama lengkap harus diisi';
    if (empty($phone)) $errors[] = 'Nomor telepon harus diisi';
    elseif (!preg_match('/^[0-9+\-\s]+$/', $phone)) $errors[] = 'Format nomor telepon tidak valid';
    if (empty($email)) $errors[] = 'Email harus diisi';
    elseif (!validate_email($email)) $errors[] = 'Format email tidak valid';
    if (empty($province)) $errors[] = 'Provinsi harus dipilih';
    if (empty($city)) $errors[] = 'Kota harus diisi';
    if (empty($postal_code)) $errors[] = 'Kode pos harus diisi';
    if (empty($shipping_address)) $errors[] = 'Alamat lengkap harus diisi';
    
    if (empty($errors)) {
        // Calculate shipping cost
        $shipping_cost = $cart_total >= 500000 ? 0 : 15000;
        $total_amount = $cart_total + $shipping_cost;
        
        // Create order
        mysqli_begin_transaction($conn);
        
        try {
            // Combine address parts into a single string
            $full_address = "$shipping_address, $city, $province, $postal_code";
            
            // Insert order
            $sql = "INSERT INTO orders (user_id, total_price, shipping_address, order_date, status) 
                    VALUES ({$_SESSION['user_id']}, $total_amount, '$full_address', NOW(), 'pending')";
            
            if (mysqli_query($conn, $sql)) {
                $order_id = mysqli_insert_id($conn);
                
                // Insert order details
                foreach ($cart_items as $item) {
                    $sql = "INSERT INTO order_details (order_id, product_id, quantity, price) 
                            VALUES ($order_id, {$item['id']}, {$item['quantity']}, {$item['harga']})";
                    mysqli_query($conn, $sql);
                }
                
                // Commit transaction
                mysqli_commit($conn);
                
                // Clear cart
                $_SESSION['cart'] = [];
                
                // Log activity
                log_activity($_SESSION['user_id'], 'checkout', "Order created: #$order_id");
                
                show_notification('Pesanan berhasil dibuat! Order #' . str_pad($order_id, 6, '0', STR_PAD_LEFT), 'success');
                redirect('order_details.php?id=' . $order_id);
            } else {
                throw new Exception('Gagal membuat pesanan');
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            show_notification('Terjadi kesalahan. Silakan coba lagi', 'error');
        }
    } else {
        foreach ($errors as $error) {
            show_notification($error, 'error');
        }
    }
}

 $page_title = 'Checkout - Fashion Store';

// Generate breadcrumb
 $breadcrumb_items = [
    ['name' => 'Home', 'url' => 'index.php'],
    ['name' => 'Keranjang', 'url' => 'cart.php'],
    ['name' => 'Checkout', 'url' => 'checkout.php']
];

// List of all provinces in Indonesia
 $provinces = [
    "Aceh", "Sumatera Utara", "Sumatera Barat", "Riau", "Kepulauan Riau", "Jambi", 
    "Bengkulu", "Sumatera Selatan", "Lampung", "Bangka Belitung", "Banten", "DKI Jakarta", 
    "Jawa Barat", "Jawa Tengah", "DI Yogyakarta", "Jawa Timur", "Bali", "Nusa Tenggara Barat", 
    "Nusa Tenggara Timur", "Kalimantan Barat", "Kalimantan Tengah", "Kalimantan Selatan", 
    "Kalimantan Timur", "Kalimantan Utara", "Sulawesi Utara", "Gorontalo", "Sulawesi Tengah", 
    "Sulawesi Barat", "Sulawesi Selatan", "Sulawesi Tenggara", "Maluku", "Maluku Utara", 
    "Papua Barat", "Papua"
];
?>

<?php include 'includes/header.php'; ?>

<!-- Breadcrumb -->
<?php echo generate_breadcrumb($breadcrumb_items); ?>

<!-- Checkout Section -->
<section class="checkout-section-new">
    <div class="container">
        <h1 class="page-title">Checkout</h1>
        
        <div class="checkout-container-new">
            <!-- Checkout Form -->
            <div class="checkout-form-new">
                <form method="POST" id="checkout-form">
                    <!-- Personal Information Section -->
                    <div class="form-section">
                        <h2 class="section-title">Informasi Pribadi</h2>
                        <div class="form-row">
                            <div class="form-group-new">
                                <label for="fullname">Nama Lengkap</label>
                                <input type="text" id="fullname" name="fullname" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            </div>
                            <div class="form-group-new">
                                <label for="phone">Nomor Telepon</label>
                                <input type="tel" id="phone" name="phone" placeholder="08123456789" required>
                            </div>
                        </div>
                        <div class="form-group-new">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>

                    <!-- Shipping Address Section -->
                    <div class="form-section">
                        <h2 class="section-title">Alamat Pengiriman</h2>
                        <div class="form-row">
                            <div class="form-group-new">
                                <label for="province">Provinsi</label>
                                <select id="province" name="province" required>
                                    <option value="">Pilih Provinsi</option>
                                    <?php foreach ($provinces as $province_item): ?>
                                        <option value="<?php echo htmlspecialchars($province_item); ?>"><?php echo htmlspecialchars($province_item); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group-new">
                                <label for="city">Kota/Kabupaten</label>
                                <input type="text" id="city" name="city" placeholder="Masukkan kota atau kabupaten" required>
                            </div>
                        </div>
                        <div class="form-group-new">
                            <label for="postal_code">Kode Pos</label>
                            <input type="text" id="postal_code" name="postal_code" placeholder="Contoh: 12345" required>
                        </div>
                        <div class="form-group-new">
                            <label for="shipping_address">Alamat Lengkap</label>
                            <textarea id="shipping_address" name="shipping_address" placeholder="Contoh: Jl. Mawar No. 10, RT 01/RW 02, Kelurahan Melati" required></textarea>
                        </div>
                    </div>
                    
                    <!-- Order Notes Section -->
                    <div class="form-section">
                        <h2 class="section-title">Catatan Pesanan (Opsional)</h2>
                        <div class="form-group-new">
                            <textarea id="notes" name="notes" placeholder="Berikan catatan khusus untuk pesanan Anda (jika ada)"></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="cart.php" class="btn-back-to-cart">
                            <i class="fas fa-arrow-left"></i> Kembali ke Keranjang
                        </a>
                        <button type="submit" class="btn-place-order">
                            <i class="fas fa-check"></i> Buat Pesanan
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Order Summary -->
            <div class="order-summary-new">
                <h3 class="summary-title">Ringkasan Pesanan</h3>
                
                <div class="order-items-list">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="order-item">
                            <div class="order-item-image">
                                <img src="<?php echo $item['primary_image'] ? 'assets/img/' . $item['primary_image'] : 'assets/img/placeholder.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($item['nama_produk']); ?>">
                            </div>
                            <div class="order-item-details">
                                <div class="order-item-name"><?php echo htmlspecialchars($item['nama_produk']); ?></div>
                                <div class="order-item-quantity">Qty: <?php echo $item['quantity']; ?></div>
                            </div>
                            <div class="order-item-price"><?php echo format_rupiah($item['subtotal']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-details">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span><?php echo format_rupiah($cart_total); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Biaya Pengiriman:</span>
                        <span id="shipping-display"><?php echo $cart_total >= 500000 ? 'GRATIS' : format_rupiah(15000); ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span id="total-display">
                            <?php 
                            $shipping_cost = $cart_total >= 500000 ? 0 : 15000;
                            echo format_rupiah($cart_total + $shipping_cost); 
                            ?>
                        </span>
                    </div>
                </div>

                <div class="security-info">
                    <i class="fas fa-shield-alt"></i>
                    <span>Transaksi Anda aman dan terenkripsi</span>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>