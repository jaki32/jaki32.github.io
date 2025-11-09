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
    $rating = (int)$_POST['rating'];
    $comment = clean_input($_POST['comment']);
    
    // Validate input
    if ($product_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Produk tidak valid'
        ]);
        exit;
    }
    
    if ($rating < 1 || $rating > 5) {
        echo json_encode([
            'success' => false,
            'message' => 'Rating harus antara 1-5'
        ]);
        exit;
    }
    
    if (empty($comment)) {
        echo json_encode([
            'success' => false,
            'message' => 'Komentar tidak boleh kosong'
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
    
    // Check if user has already reviewed this product
    $sql = "SELECT id FROM reviews WHERE product_id = $product_id AND user_id = {$_SESSION['user_id']}";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        // Update existing review
        $review_id = mysqli_fetch_assoc($result)['id'];
        $sql = "UPDATE reviews SET rating = $rating, comment = '$comment', created_at = NOW() 
                WHERE id = $review_id";
        
        if (mysqli_query($conn, $sql)) {
            log_activity($_SESSION['user_id'], 'update_review', "Updated review for product ID: $product_id");
            
            echo json_encode([
                'success' => true,
                'message' => 'Review berhasil diperbarui',
                'action' => 'updated'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal memperbarui review'
            ]);
        }
    } else {
        // Add new review
        $sql = "INSERT INTO reviews (product_id, user_id, rating, comment, created_at) 
                VALUES ($product_id, {$_SESSION['user_id']}, $rating, '$comment', NOW())";
        
        if (mysqli_query($conn, $sql)) {
            log_activity($_SESSION['user_id'], 'add_review', "Added review for product ID: $product_id");
            
            echo json_encode([
                'success' => true,
                'message' => 'Review berhasil ditambahkan',
                'action' => 'added'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal menambahkan review'
            ]);
        }
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Method tidak diizinkan'
    ]);
}
?>