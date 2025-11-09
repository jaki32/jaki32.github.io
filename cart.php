<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Redirect if not logged in
if (!is_logged_in()) {
    show_notification('Silakan login terlebih dahulu', 'error');
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        // Update cart quantities
        foreach ($_POST['quantities'] as $product_id => $quantity) {
            $quantity = (int)$quantity;
            if ($quantity > 0) {
                $_SESSION['cart'][$product_id] = $quantity;
            } else {
                unset($_SESSION['cart'][$product_id]);
            }
        }
        show_notification('Keranjang berhasil diperbarui', 'success');
        redirect('cart.php');
    } elseif (isset($_POST['remove_item'])) {
        // Remove item from cart
        $product_id = (int)$_POST['product_id'];
        unset($_SESSION['cart'][$product_id]);
        show_notification('Produk berhasil dihapus dari keranjang', 'success');
        redirect('cart.php');
    } elseif (isset($_POST['clear_cart'])) {
        // Clear entire cart
        $_SESSION['cart'] = [];
        show_notification('Keranjang berhasil dikosongkan', 'success');
        redirect('cart.php');
    }
}

// Get cart items
 $cart_items = [];
 $cart_total = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $product = get_product($product_id);
        if ($product) {
            $product['quantity'] = $quantity;
            $product['subtotal'] = $product['harga'] * $quantity;
            $cart_items[] = $product;
            $cart_total += $product['subtotal'];
        }
    }
}

 $page_title = 'Keranjang Belanja - Fashion Store';

// Generate breadcrumb
 $breadcrumb_items = [
    ['name' => 'Home', 'url' => 'index.php'],
    ['name' => 'Keranjang', 'url' => 'cart.php']
];
?>

<?php include 'includes/header.php'; ?>

<!-- Breadcrumb -->
<?php echo generate_breadcrumb($breadcrumb_items); ?>

<!-- Cart Section -->
<section class="cart-section-new">
    <div class="container">
        <h1 class="page-title">Keranjang Belanja</h1>
        
        <?php if (!empty($cart_items)): ?>
            <div class="cart-container-new">
                <!-- Cart Items List -->
                <div class="cart-items-list">
                    <form method="POST" id="cart-form">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item-card">
                                <div class="item-image">
                                    <img src="<?php echo $item['primary_image'] ? 'assets/img/' . $item['primary_image'] : 'assets/img/placeholder.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['nama_produk']); ?>">
                                </div>
                                
                                <div class="item-details">
                                    <h3 class="item-name">
                                        <a href="product_detail.php?id=<?php echo $item['id']; ?>">
                                            <?php echo htmlspecialchars($item['nama_produk']); ?>
                                        </a>
                                    </h3>
                                    <p class="item-price"><?php echo format_rupiah($item['harga']); ?></p>
                                </div>
                                
                                <div class="item-quantity">
                                    <div class="quantity-controls">
                                        <button type="button" class="quantity-btn" onclick="decrementQuantity(<?php echo $item['id']; ?>)">−</button>
                                        <input type="number" name="quantities[<?php echo $item['id']; ?>]" 
                                               class="quantity-input" value="<?php echo $item['quantity']; ?>" 
                                               min="1" max="99" readonly>
                                        <button type="button" class="quantity-btn" onclick="incrementQuantity(<?php echo $item['id']; ?>)">+</button>
                                    </div>
                                </div>

                                <div class="item-subtotal">
                                    <span class="subtotal-label">Subtotal</span>
                                    <span class="subtotal-value"><?php echo format_rupiah($item['subtotal']); ?></span>
                                </div>
                                
                                <div class="item-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                        <input type="hidden" name="remove_item" value="1">
                                        <button type="submit" class="btn-remove-item" title="Hapus">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </form>
                </div>
                
                <!-- Cart Summary -->
                <div class="cart-summary-new">
                    <h3 class="summary-title">Ringkasan Belanja</h3>
                    
                    <div class="summary-details">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span><?php echo format_rupiah($cart_total); ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Biaya Pengiriman:</span>
                            <span id="shipping-cost"><?php echo $cart_total >= 500000 ? 'GRATIS' : format_rupiah(15000); ?></span>
                        </div>
                        
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span id="total-amount"><?php 
                                $shipping_cost = $cart_total >= 500000 ? 0 : 15000;
                                echo format_rupiah($cart_total + $shipping_cost); 
                            ?></span>
                        </div>
                    </div>

                    <div class="summary-actions">
                        <button type="submit" form="cart-form" name="update_cart" class="btn-update-cart">
                            <i class="fas fa-sync-alt"></i> Update Keranjang
                        </button>
                        <a href="products.php" class="btn-continue-shopping">
                            <i class="fas fa-arrow-left"></i> Lanjut Belanja
                        </a>
                        <a href="checkout.php" class="btn-checkout">
                            <i class="fas fa-lock"></i> Checkout
                        </a>
                    </div>
                    
                    <div class="security-info">
                        <i class="fas fa-shield-alt"></i>
                        <span>Pembayaran Anda aman dan terenkripsi</span>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart-new">
                <div class="empty-cart-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <h3>Keranjang Belanja Kosong</h3>
                <p>Belum ada produk di keranjang belanja Anda</p>
                <a href="products.php" class="btn-primary">
                    <i class="fas fa-shopping-bag"></i> Mulai Belanja
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

<script>
function incrementQuantity(productId) {
    const input = document.querySelector(`input[name="quantities[${productId}]"]`);
    if (input) {
        const currentValue = parseInt(input.value);
        if (currentValue < 99) {
            input.value = currentValue + 1;
        }
    }
}

function decrementQuantity(productId) {
    const input = document.querySelector(`input[name="quantities[${productId}]"]`);
    if (input) {
        const currentValue = parseInt(input.value);
        if (currentValue > 1) {
            input.value = currentValue - 1;
        }
    }
}
</script>