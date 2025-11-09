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

// Get action
$action = $_POST['action'] ?? 'toggle';

// Handle different actions
switch ($action) {
    case 'toggle':
        handleToggleWishlist();
        break;
    case 'add':
        handleAddToWishlist();
        break;
    case 'remove':
        handleRemoveFromWishlist();
        break;
    case 'move_to_cart':
        handleMoveToCart();
        break;
    case 'count':
        handleGetWishlistCount();
        break;
    default:
        echo json_encode([
            'success' => false,
            'message' => 'Action tidak valid'
        ]);
}

function handleToggleWishlist() {
    global $conn;
    
    $product_id = (int)$_POST['product_id'];
    $user_id = $_SESSION['user_id'];
    
    // Validate product
    $product = get_product($product_id);
    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Produk tidak ditemukan'
        ]);
        return;
    }
    
    // Check if already in wishlist
    $sql = "SELECT id FROM wishlist WHERE product_id = $product_id AND user_id = $user_id";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        // Remove from wishlist
        $sql = "DELETE FROM wishlist WHERE product_id = $product_id AND user_id = $user_id";
        if (mysqli_query($conn, $sql)) {
            log_activity($user_id, 'remove_from_wishlist', "Removed product ID: $product_id from wishlist");
            
            echo json_encode([
                'success' => true,
                'message' => 'Produk dihapus dari wishlist',
                'action' => 'removed'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal menghapus dari wishlist'
            ]);
        }
    } else {
        // Add to wishlist
        $sql = "INSERT INTO wishlist (product_id, user_id, created_at) VALUES ($product_id, $user_id, NOW())";
        if (mysqli_query($conn, $sql)) {
            log_activity($user_id, 'add_to_wishlist', "Added product ID: $product_id to wishlist");
            
            echo json_encode([
                'success' => true,
                'message' => 'Produk ditambahkan ke wishlist',
                'action' => 'added'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal menambahkan ke wishlist'
            ]);
        }
    }
}

function handleAddToWishlist() {
    global $conn;
    
    $product_id = (int)$_POST['product_id'];
    $user_id = $_SESSION['user_id'];
    
    // Validate product
    $product = get_product($product_id);
    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Produk tidak ditemukan'
        ]);
        return;
    }
    
    // Check if already in wishlist
    $sql = "SELECT id FROM wishlist WHERE product_id = $product_id AND user_id = $user_id";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Produk sudah ada di wishlist'
        ]);
        return;
    }
    
    // Add to wishlist
    $sql = "INSERT INTO wishlist (product_id, user_id, created_at) VALUES ($product_id, $user_id, NOW())";
    if (mysqli_query($conn, $sql)) {
        log_activity($user_id, 'add_to_wishlist', "Added product ID: $product_id to wishlist");
        
        echo json_encode([
            'success' => true,
            'message' => 'Produk ditambahkan ke wishlist'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal menambahkan ke wishlist'
        ]);
    }
}

function handleRemoveFromWishlist() {
    global $conn;
    
    $product_id = (int)$_POST['product_id'];
    $user_id = $_SESSION['user_id'];
    
    $sql = "DELETE FROM wishlist WHERE product_id = $product_id AND user_id = $user_id";
    if (mysqli_query($conn, $sql)) {
        log_activity($user_id, 'remove_from_wishlist', "Removed product ID: $product_id from wishlist");
        
        echo json_encode([
            'success' => true,
            'message' => 'Produk dihapus dari wishlist'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal menghapus dari wishlist'
        ]);
    }
}

function handleMoveToCart() {
    global $conn;
    
    $product_id = (int)$_POST['product_id'];
    $user_id = $_SESSION['user_id'];
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    // Validate product
    $product = get_product($product_id);
    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Produk tidak ditemukan'
        ]);
        return;
    }
    
    // Add to cart
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    // Remove from wishlist
    $sql = "DELETE FROM wishlist WHERE product_id = $product_id AND user_id = $user_id";
    if (mysqli_query($conn, $sql)) {
        log_activity($user_id, 'move_wishlist_to_cart', "Moved product ID: $product_id from wishlist to cart");
        
        echo json_encode([
            'success' => true,
            'message' => 'Produk dipindahkan ke keranjang'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal memindahkan ke keranjang'
        ]);
    }
}

function handleGetWishlistCount() {
    $user_id = $_SESSION['user_id'];
    $wishlist_items = get_wishlist_items($user_id);
    
    echo json_encode([
        'success' => true,
        'count' => count($wishlist_items)
    ]);
}
?>