<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Set header for JSON response
header('Content-Type: application/json');

// Check if user is logged in
if (!is_logged_in()) {
    echo json_encode([
        'success' => false,
        'message' => 'Silakan login terlebih dahulu',
        'redirect' => 'login.php'
    ]);
    exit;
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    
    // Validate input
    if ($product_id <= 0 || $quantity <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Data tidak valid'
        ]);
        exit;
    }
    
    // Check if product exists
    $product = get_product($product_id);
    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Produk tidak ditemukan'
        ]);
        exit;
    }
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add to cart or update quantity
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    // Get cart count
    $cart_count = get_cart_count();
    
    // Log activity
    log_activity($_SESSION['user_id'], 'add_to_cart', "Added product ID: $product_id, Quantity: $quantity");
    
    echo json_encode([
        'success' => true,
        'message' => 'Produk berhasil ditambahkan ke keranjang',
        'cart_count' => $cart_count,
        'product_name' => $product['nama_produk']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Method tidak diizinkan'
    ]);
}
?>