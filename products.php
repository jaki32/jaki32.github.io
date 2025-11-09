<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

 $page_title = 'Semua Produk - Fashion Store';

// Get filter parameters
 $category = isset($_GET['category']) ? clean_input($_GET['category']) : null;
 $search = isset($_GET['search']) ? clean_input($_GET['search']) : null;
 $sort = isset($_GET['sort']) ? clean_input($_GET['sort']) : 'latest';
 $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
 $limit = 12;

// Get products
 $products = get_products_paginated($page, $limit, $category, $search, $sort);
 $total_products = count_total_products($category, $search);
 $total_pages = ceil($total_products / $limit);

// Get categories
 $categories = get_categories();

// Generate breadcrumb items
 $breadcrumb_items = [
    ['name' => 'Home', 'url' => 'index.php'],
    ['name' => 'Produk', 'url' => 'products.php']
];

if ($category) {
    $breadcrumb_items[] = ['name' => ucfirst($category), 'url' => 'products.php?category=' . urlencode($category)];
}

if ($search) {
    $breadcrumb_items[] = ['name' => 'Hasil Pencarian: ' . htmlspecialchars($search), 'url' => '#'];
}
?>

<?php include 'includes/header.php'; ?>

<!-- Breadcrumb -->
<?php echo generate_breadcrumb($breadcrumb_items); ?>

<!-- Categories Section -->
<?php if (!empty($categories)): ?>
<section class="categories-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Kategori</h2>
            <p class="section-subtitle">Jelajahi berbagai kategori fashion</p>
        </div>
        
        <div class="categories-grid">
            <?php foreach ($categories as $category_item): ?>
                <div class="category-card" onclick="window.location.href='products.php?category=<?php echo urlencode($category_item); ?>'">
                    <div class="category-icon">
                        <i class="material-icons">
                            <?php 
                            // Menambahkan ikon berdasarkan kategori
                            switch(strtolower($category_item)) {
                                case 'pakaian': echo 'checkroom'; break;
                                case 'sepatu': echo 'footprint'; break;
                                case 'tas': echo 'shopping_bag'; break;
                                case 'aksesoris': echo 'watch'; break;
                                case 'jam': echo 'watch'; break;
                                case 'topi': echo 'face'; break;
                                case 'kacamata': echo 'visibility'; break;
                                default: echo 'category'; 
                            }
                            ?>
                        </i>
                    </div>
                    <div class="category-content">
                        <h3 class="category-name"><?php echo htmlspecialchars($category_item); ?></h3>
                        <p class="category-desc">Lihat koleksi <?php echo htmlspecialchars($category_item); ?></p>
                    </div>
                    <div class="category-overlay"></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Products Section -->
<section class="products-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">
                <?php 
                if ($category) {
                    echo 'Kategori: ' . ucfirst($category);
                } elseif ($search) {
                    echo 'Hasil Pencarian: ' . htmlspecialchars($search);
                } else {
                    echo 'Semua Produk';
                }
                ?>
            </h2>
            <p class="section-subtitle">
                <?php echo $total_products; ?> produk ditemukan
            </p>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-container">
                <div class="filter-group">
                    <label for="category">Kategori:</label>
                    <select id="category" onchange="filterProducts()">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category == $cat ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(ucfirst($cat)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="sort">Urutkan:</label>
                    <select id="sort" onchange="filterProducts()">
                        <option value="latest" <?php echo $sort == 'latest' ? 'selected' : ''; ?>>Terbaru</option>
                        <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Nama (A-Z)</option>
                        <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Harga Terendah</option>
                        <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Harga Tertinggi</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="search">Cari:</label>
                    <input type="text" id="search" placeholder="Cari produk..." value="<?php echo htmlspecialchars($search); ?>">
                    <button onclick="filterProducts()">Cari</button>
                </div>
                
                <?php if ($category || $search): ?>
                    <div class="filter-group">
                        <a href="products.php" class="btn btn-secondary">Reset Filter</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Products Grid -->
        <div class="product-grid">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $product): ?>
                    <?php echo generate_product_card($product); ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="material-icons">search</i>
                    </div>
                    <h3>Tidak ada produk ditemukan</h3>
                    <p>Coba ubah filter atau kata kunci pencarian Anda</p>
                    <a href="products.php" class="btn btn-primary">Lihat Semua Produk</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php echo generate_pagination($page, $total_pages, 'products.php?' . http_build_query(array_filter(['category' => $category, 'search' => $search, 'sort' => $sort]))); ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

<script>
function filterProducts() {
    const category = document.getElementById('category').value;
    const sort = document.getElementById('sort').value;
    const search = document.getElementById('search').value;
    
    let url = 'products.php?';
    const params = [];
    
    if (category) params.push('category=' + encodeURIComponent(category));
    if (sort) params.push('sort=' + encodeURIComponent(sort));
    if (search) params.push('search=' + encodeURIComponent(search));
    
    url += params.join('&');
    window.location.href = url;
}

// Handle search on Enter key
document.getElementById('search').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        filterProducts();
    }
});
</script>