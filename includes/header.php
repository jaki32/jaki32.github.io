<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Fashion Store'; ?></title>
    
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/img/favicon.ico">
</head>
<body>
    <!-- Notification -->
    <?php 
    $notification = get_notification();
    if ($notification): 
    ?>
    <div class="notification notification-<?php echo $notification['type']; ?>" id="notification">
        <i class="fas <?php echo $notification['type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <span><?php echo $notification['message']; ?></span>
        <button class="notification-close" onclick="closeNotification()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-wrapper">
                <!-- Logo -->
                <div class="logo">
                    <a href="index.php">
                        <h1>SEVENTEEN STUDIO</h1>
                    </a>
                </div>
                
                <!-- Main Navigation -->
                <nav class="main-nav">
                    <ul class="nav-list">
                        <li><a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">Home</a></li>
                        <li><a href="products.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">Produk</a></li>
                        <li><a href="orders.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>">Pesanan</a></li>
                        <li><a href="wishlist.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'wishlist.php' ? 'active' : ''; ?>">Wishlist</a></li>
                    </ul>
                </nav>
                
                <!-- Header Actions -->
                <div class="header-actions">
                    <!-- Search Box -->
                    <div class="search-box">
                        <form action="products.php" method="GET">
                            <input type="text" name="search" placeholder="Cari produk..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                    
                    <!-- User Account & Icons -->
                    <div class="header-icons-wrapper">
                        <?php if (is_logged_in()): ?>
                            <!-- User Dropdown -->
                            <div class="user-dropdown">
                                <button class="user-dropdown-btn">
                                    <i class="fas fa-user"></i>
                                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="user-dropdown-menu">
                                    <a href="orders.php"><i class="fas fa-box"></i> Pesanan Saya</a>
                                    <?php if (is_admin()): ?>
                                        <a href="admin/"><i class="fas fa-cog"></i> Admin Panel</a>
                                    <?php endif; ?>
                                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="login.php" class="header-link">Login</a>
                            <a href="register.php" class="btn btn-secondary btn-small">Daftar</a>
                        <?php endif; ?>
                        
                        <!-- Cart & Wishlist Icons -->
                        <a href="wishlist.php" class="header-icon">
                            <i class="far fa-heart"></i>
                            <?php 
                            if (is_logged_in()) {
                                $wishlist_count = count(get_wishlist_items($_SESSION['user_id']));
                                if ($wishlist_count > 0) {
                                    echo '<span class="badge">' . $wishlist_count . '</span>';
                                }
                            }
                            ?>
                        </a>
                        
                        <a href="cart.php" class="header-icon">
                            <i class="fas fa-shopping-bag"></i>
                            <?php 
                            $cart_count = get_cart_count();
                            if ($cart_count > 0) {
                                echo '<span class="badge">' . $cart_count . '</span>';
                            }
                            ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Menu Toggle -->
    <div class="mobile-menu-toggle" onclick="toggleMobileMenu()">
        <i class="fas fa-bars"></i>
    </div>

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="mobile-menu-header">
            <h3>Menu</h3>
            <button class="mobile-menu-close" onclick="toggleMobileMenu()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <nav class="mobile-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php">Produk</a></li>
                <li><a href="orders.php">Pesanan</a></li>
                <li><a href="wishlist.php">Wishlist</a></li>
                <?php if (is_logged_in()): ?>
                    <li><a href="logout.php">Logout</a></li>
                    <?php if (is_admin()): ?>
                        <li><a href="admin/">Admin</a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>

    <!-- Main Content -->
    <main class="main">