<?php
// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'fashion_store';

// Create connection
$conn = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8");

// Start session
session_start();

// Global functions
function format_rupiah($amount) {
    return "Rp " . number_format($amount, 0, ',', '.');
}

function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

// Cart functions
function get_cart_count() {
    if (!isset($_SESSION['cart'])) {
        return 0;
    }
    return array_sum($_SESSION['cart']);
}

function get_cart_total() {
    if (!isset($_SESSION['cart'])) {
        return 0;
    }
    
    global $conn;
    $total = 0;
    
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $sql = "SELECT harga FROM produk WHERE id = $product_id";
        $result = mysqli_query($conn, $sql);
        if ($row = mysqli_fetch_assoc($result)) {
            $total += $row['harga'] * $quantity;
        }
    }
    
    return $total;
}

// Get user data
function get_user_data($user_id) {
    global $conn;
    $sql = "SELECT * FROM users WHERE id = $user_id";
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_assoc($result);
}

// Get products
function get_products($limit = null, $category = null, $search = null, $sort = 'latest') {
    global $conn;
    
    $sql = "SELECT p.*, i.image_path as primary_image 
            FROM produk p 
            LEFT JOIN produk_images i ON p.id = i.product_id AND i.is_primary = 1 
            WHERE 1=1";
    
    if ($category) {
        $sql .= " AND p.collection = '$category'";
    }
    
    if ($search) {
        $sql .= " AND (p.nama_produk LIKE '%$search%' OR p.deskripsi LIKE '%$search%')";
    }
    
    // Sorting
    switch ($sort) {
        case 'price_low':
            $sql .= " ORDER BY p.harga ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY p.harga DESC";
            break;
        case 'name':
            $sql .= " ORDER BY p.nama_produk ASC";
            break;
        default:
            $sql .= " ORDER BY p.created_at DESC";
    }
    
    if ($limit) {
        $sql .= " LIMIT $limit";
    }
    
    $result = mysqli_query($conn, $sql);
    $products = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    
    return $products;
}

// Get single product
function get_product($product_id) {
    global $conn;
    
    $sql = "SELECT p.*, i.image_path as primary_image 
            FROM produk p 
            LEFT JOIN produk_images i ON p.id = i.product_id AND i.is_primary = 1 
            WHERE p.id = $product_id";
    
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_assoc($result);
}

// Get product images
function get_product_images($product_id) {
    global $conn;
    
    $sql = "SELECT * FROM produk_images WHERE product_id = $product_id ORDER BY is_primary DESC";
    $result = mysqli_query($conn, $sql);
    
    $images = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $images[] = $row;
    }
    
    return $images;
}

// Get product reviews
function get_product_reviews($product_id) {
    global $conn;
    
    $sql = "SELECT r.*, u.username 
            FROM reviews r 
            JOIN users u ON r.user_id = u.id 
            WHERE r.product_id = $product_id 
            ORDER BY r.created_at DESC";
    
    $result = mysqli_query($conn, $sql);
    $reviews = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $reviews[] = $row;
    }
    
    return $reviews;
}

// Get average rating
function get_average_rating($product_id) {
    global $conn;
    
    $sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews 
            FROM reviews 
            WHERE product_id = $product_id";
    
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    
    return [
        'average' => $row['avg_rating'] ? round($row['avg_rating'], 1) : 0,
        'total' => $row['total_reviews']
    ];
}

// Get categories
function get_categories() {
    global $conn;
    
    $sql = "SELECT DISTINCT collection FROM produk WHERE collection IS NOT NULL AND collection != ''";
    $result = mysqli_query($conn, $sql);
    
    $categories = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row['collection'];
    }
    
    return $categories;
}

// Check if product is in wishlist
function is_in_wishlist($product_id, $user_id) {
    global $conn;
    
    if (!$user_id) return false;
    
    $sql = "SELECT * FROM wishlist WHERE product_id = $product_id AND user_id = $user_id";
    $result = mysqli_query($conn, $sql);
    
    return mysqli_num_rows($result) > 0;
}

// Get wishlist items
function get_wishlist_items($user_id) {
    global $conn;
    
    $sql = "SELECT w.*, p.*, i.image_path as primary_image 
            FROM wishlist w 
            JOIN produk p ON w.product_id = p.id 
            LEFT JOIN produk_images i ON p.id = i.product_id AND i.is_primary = 1 
            WHERE w.user_id = $user_id";
    
    $result = mysqli_query($conn, $sql);
    $items = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = $row;
    }
    
    return $items;
}

// Get orders
function get_orders($user_id) {
    global $conn;
    
    $sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY order_date DESC";
    $result = mysqli_query($conn, $sql);
    
    $orders = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $orders[] = $row;
    }
    
    return $orders;
}

// Get order details
function get_order_details($order_id) {
    global $conn;
    
    // Query ini sudah benar, menggunakan LEFT JOIN ke tabel produk_images
    $sql = "SELECT od.*, p.nama_produk, i.image_path as primary_image
            FROM order_details od 
            JOIN produk p ON od.product_id = p.id
            LEFT JOIN produk_images i ON p.id = i.product_id AND i.is_primary = 1
            WHERE od.order_id = $order_id";
    
    $result = mysqli_query($conn, $sql);
    $details = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $details[] = $row;
    }
    
    return $details;
}

// Display notification
function show_notification($message, $type = 'success') {
    $_SESSION['notification'] = [
        'message' => $message,
        'type' => $type
    ];
}

// Get notification
function get_notification() {
    if (isset($_SESSION['notification'])) {
        $notification = $_SESSION['notification'];
        unset($_SESSION['notification']);
        return $notification;
    }
    return null;
}
?>