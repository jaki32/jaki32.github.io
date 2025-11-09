<?php
// Additional helper functions

// Generate product card HTML
function generate_product_card($product) {
    $rating_info = get_average_rating($product['id']);
    $is_in_wishlist = is_logged_in() ? is_in_wishlist($product['id'], $_SESSION['user_id']) : false;
    
    $image_path = $product['primary_image'] ? 'assets/img/' . $product['primary_image'] : 'assets/img/placeholder.jpg';
    
    // Memulai output buffering untuk menangkap HTML
    ob_start();
    ?>
    <div class="product-card">
        <div class="product-image">
            <a href="product_detail.php?id=<?php echo $product['id']; ?>">
                <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($product['nama_produk']); ?>" loading="lazy">
            </a>
            <div class="product-actions">
                <button class="btn-wishlist" onclick="toggleWishlist(<?php echo $product['id']; ?>)" data-product-id="<?php echo $product['id']; ?>">
                    <i class="<?php echo $is_in_wishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                </button>
                <button class="btn-quick-view" onclick="quickView(<?php echo $product['id']; ?>)">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
        </div>
        <div class="product-info">
            <h3 class="product-name">
                <a href="product_detail.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['nama_produk']); ?></a>
            </h3>
            <div class="product-rating">
                <?php echo generate_stars($rating_info['average']); ?>
                <span>(<?php echo $rating_info['total']; ?>)</span>
            </div>
            <div class="product-price"><?php echo format_rupiah($product['harga']); ?></div>
            <button class="btn-add-cart" onclick="addToCart(<?php echo $product['id']; ?>)">
                <i class="fas fa-shopping-bag"></i> Add to Cart
            </button>
        </div>
    </div>
    <?php
    // Mengambil output buffer dan mengembalikannya sebagai string
    return ob_get_clean();
}

// Generate star rating HTML
function generate_stars($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $stars .= '<i class="fas fa-star"></i>';
        } elseif ($i - 0.5 <= $rating) {
            $stars .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $stars .= '<i class="far fa-star"></i>';
        }
    }
    return $stars;
}

// Generate breadcrumb HTML
function generate_breadcrumb($items) {
    $breadcrumb = '<nav class="breadcrumb"><div class="container"><ul>';
    
    foreach ($items as $index => $item) {
        if ($index === count($items) - 1) {
            $breadcrumb .= '<li class="active">' . htmlspecialchars($item['name']) . '</li>';
        } else {
            $breadcrumb .= '<li><a href="' . $item['url'] . '">' . htmlspecialchars($item['name']) . '</a></li>';
        }
    }
    
    $breadcrumb .= '</ul></div></nav>';
    return $breadcrumb;
}

// Generate pagination HTML
function generate_pagination($current_page, $total_pages, $base_url) {
    if ($total_pages <= 1) return '';
    
    $pagination = '<div class="pagination"><div class="container">';
    
    // Previous button
    if ($current_page > 1) {
        $pagination .= '<a href="' . $base_url . '?page=' . ($current_page - 1) . '" class="pagination-link"><i class="fas fa-chevron-left"></i></a>';
    }
    
    // Page numbers
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);
    
    if ($start > 1) {
        $pagination .= '<a href="' . $base_url . '?page=1" class="pagination-link">1</a>';
        if ($start > 2) {
            $pagination .= '<span class="pagination-dots">...</span>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $class = $i == $current_page ? 'pagination-link active' : 'pagination-link';
        $pagination .= '<a href="' . $base_url . '?page=' . $i . '" class="' . $class . '">' . $i . '</a>';
    }
    
    if ($end < $total_pages) {
        if ($end < $total_pages - 1) {
            $pagination .= '<span class="pagination-dots">...</span>';
        }
        $pagination .= '<a href="' . $base_url . '?page=' . $total_pages . '" class="pagination-link">' . $total_pages . '</a>';
    }
    
    // Next button
    if ($current_page < $total_pages) {
        $pagination .= '<a href="' . $base_url . '?page=' . ($current_page + 1) . '" class="pagination-link"><i class="fas fa-chevron-right"></i></a>';
    }
    
    $pagination .= '</div></div>';
    return $pagination;
}

// Validate email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate password strength
function validate_password($password) {
    return strlen($password) >= 6;
}

// Hash password
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// Generate random token
function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

// Send email (placeholder function)
function send_email($to, $subject, $message) {
    // In a real application, you would use PHPMailer or similar
    // For now, just return true
    return true;
}

// Log activity
function log_activity($user_id, $action, $details = '') {
    global $conn;
    
    // Escape detail untuk mencegah SQL injection
    $escaped_details = mysqli_real_escape_string($conn, $details);
    
    $sql = "INSERT INTO activity_logs (user_id, action, details, created_at) 
            VALUES ($user_id, '$action', '$escaped_details', NOW())";
    
    mysqli_query($conn, $sql);
}

// Get user orders with pagination
function get_orders_paginated($user_id, $page = 1, $limit = 10) {
    global $conn;
    
    $offset = ($page - 1) * $limit;
    
    $sql = "SELECT * FROM orders WHERE user_id = $user_id 
            ORDER BY order_date DESC 
            LIMIT $limit OFFSET $offset";
    
    $result = mysqli_query($conn, $sql);
    $orders = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $orders[] = $row;
    }
    
    return $orders;
}

// Count total orders
function count_total_orders($user_id) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as total FROM orders WHERE user_id = $user_id";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'];
}

// Get products with pagination
function get_products_paginated($page = 1, $limit = 12, $category = null, $search = null, $sort = 'latest') {
    global $conn;
    
    $offset = ($page - 1) * $limit;
    
    $sql = "SELECT p.*, i.image_path as primary_image 
            FROM produk p 
            LEFT JOIN produk_images i ON p.id = i.product_id AND i.is_primary = 1 
            WHERE 1=1";
    
    if ($category) {
        $sql .= " AND p.collection = '" . mysqli_real_escape_string($conn, $category) . "'";
    }
    
    if ($search) {
        $sql .= " AND (p.nama_produk LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' OR p.deskripsi LIKE '%" . mysqli_real_escape_string($conn, $search) . "%')";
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
    
    $sql .= " LIMIT $limit OFFSET $offset";
    
    $result = mysqli_query($conn, $sql);
    $products = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    
    return $products;
}

// Count total products
function count_total_products($category = null, $search = null) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as total FROM produk WHERE 1=1";
    
    if ($category) {
        $sql .= " AND collection = '" . mysqli_real_escape_string($conn, $category) . "'";
    }
    
    if ($search) {
        $sql .= " AND (nama_produk LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' OR deskripsi LIKE '%" . mysqli_real_escape_string($conn, $search) . "%')";
    }
    
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'];
}

// Format date
function format_date($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

// Format datetime
function format_datetime($datetime, $format = 'd M Y H:i') {
    return date($format, strtotime($datetime));
}

// Get order status badge
function get_status_badge($status) {
    $badges = [
        'pending' => '<span class="badge badge-warning">Pending</span>',
        'processing' => '<span class="badge badge-info">Processing</span>',
        'shipped' => '<span class="badge badge-primary">Shipped</span>',
        'delivered' => '<span class="badge badge-success">Delivered</span>',
        'cancelled' => '<span class="badge badge-danger">Cancelled</span>',
        'completed' => '<span class="badge badge-success">Completed</span>'
    ];
    
    return isset($badges[$status]) ? $badges[$status] : '<span class="badge badge-secondary">' . ucfirst($status) . '</span>';
}

// Sanitize filename
function sanitize_filename($filename) {
    return preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
}

// Upload image
function upload_image($file, $target_dir = 'assets/img/') {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }
    
    // Check file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        return false;
    }
    
    // Check file type
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $file_type = mime_content_type($file['tmp_name']);
    
    if (!in_array($file_type, $allowed_types)) {
        return false;
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = time() . '_' . sanitize_filename(pathinfo($file['name'], PATHINFO_FILENAME)) . '.' . $extension;
    $target_path = $target_dir . $filename;
    
    // Create directory if it doesn't exist
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return $filename;
    }
    
    return false;
}

// Delete image
function delete_image($filename, $target_dir = 'assets/img/') {
    $file_path = $target_dir . $filename;
    if (file_exists($file_path)) {
        return unlink($file_path);
    }
    return true;
}
?>