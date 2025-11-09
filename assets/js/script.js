// Global variables
let cart = {};
let wishlist = [];

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    // Load cart from session
    updateCartUI();
    
    // Initialize mobile menu
    initializeMobileMenu();
    
    // Initialize back to top button
    initializeBackToTop();
    
    // Initialize search functionality
    initializeSearch();
    
    // Initialize product interactions
    initializeProductInteractions();
    
    // Initialize form validations
    initializeFormValidations();
    
    // Initialize animations
    initializeAnimations();
}

// Mobile Menu
function initializeMobileMenu() {
    const toggle = document.querySelector('.mobile-menu-toggle');
    const menu = document.querySelector('.mobile-menu');
    
    if (toggle && menu) {
        toggle.addEventListener('click', toggleMobileMenu);
        
        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!toggle.contains(e.target) && !menu.contains(e.target)) {
                menu.classList.remove('active');
            }
        });
    }
}

function toggleMobileMenu() {
    const menu = document.querySelector('.mobile-menu');
    if (menu) {
        menu.classList.toggle('active');
    }
}

// Back to Top Button
function initializeBackToTop() {
    const backToTopBtn = document.getElementById('backToTop');
    
    if (backToTopBtn) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                backToTopBtn.classList.add('visible');
            } else {
                backToTopBtn.classList.remove('visible');
            }
        });
    }
}

function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// Search Functionality
function initializeSearch() {
    const searchInputs = document.querySelectorAll('input[type="text"][placeholder*="Cari"]');
    
    searchInputs.forEach(input => {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const form = input.closest('form');
                if (form) {
                    form.submit();
                }
            }
        });
    });
}

// Product Interactions
function initializeProductInteractions() {
    // Add to cart buttons
    const addCartButtons = document.querySelectorAll('.btn-add-cart, .btn-add-cart-detail');
    addCartButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('onclick').match(/\\d+/)[0];
            addToCart(productId);
        });
    });
    
    // Wishlist buttons
    const wishlistButtons = document.querySelectorAll('.btn-wishlist, .btn-wishlist-detail');
    wishlistButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('onclick').match(/\\d+/)[0];
            toggleWishlist(productId);
        });
    });
    
    // Quick view buttons
    const quickViewButtons = document.querySelectorAll('.btn-quick-view');
    quickViewButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('onclick').match(/\\d+/)[0];
            quickView(productId);
        });
    });
}

// Cart Functions
function addToCart(productId) {
    const quantity = document.getElementById('quantity') ? 
        parseInt(document.getElementById('quantity').value) : 1;
    
    // Show loading state
    showLoading();
    
    // Send AJAX request
    fetch('add_to_cart_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            showNotification(data.message, 'success');
            updateCartUI();
            
            // Update cart count in header
            const cartCount = document.querySelector('.header-icon .badge');
            if (cartCount) {
                cartCount.textContent = data.cart_count;
            }
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
        console.error('Error:', error);
    });
}

function updateCartUI() {
    // This would typically be handled by the server-side session
    // For now, we'll just update any cart count displays
    const cartCountElements = document.querySelectorAll('.cart-count');
    cartCountElements.forEach(element => {
        // Update with actual cart count from server
    });
}

function removeFromCart(productId) {
    if (confirm('Apakah Anda yakin ingin menghapus produk ini dari keranjang?')) {
        showLoading();
        
        fetch('cart_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=remove&product_id=${productId}`
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                showNotification(data.message, 'success');
                location.reload();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
        });
    }
}

function updateCartQuantity(productId, quantity) {
    if (quantity < 1) return;
    
    showLoading();
    
    fetch('cart_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update&product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            location.reload();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
    });
}

// Wishlist Functions
function toggleWishlist(productId) {
    showLoading();
    
    fetch('wishlist_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            showNotification(data.message, 'success');
            
            // Update wishlist button state
            const wishlistBtn = document.querySelector(`[onclick="toggleWishlist(${productId})"]`);
            if (wishlistBtn) {
                const icon = wishlistBtn.querySelector('i');
                if (data.action === 'added') {
                    icon.classList.remove('far');
                    icon.classList.add('fas');
                    wishlistBtn.classList.add('active');
                } else {
                    icon.classList.remove('fas');
                    icon.classList.add('far');
                    wishlistBtn.classList.remove('active');
                }
            }
            
            // Update wishlist count
            updateWishlistCount();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
    });
}

function removeFromWishlist(productId) {
    if (confirm('Apakah Anda yakin ingin menghapus produk ini dari wishlist?')) {
        showLoading();
        
        fetch('wishlist_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=remove&product_id=${productId}`
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                showNotification(data.message, 'success');
                location.reload();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
        });
    }
}

function moveToCart(productId) {
    showLoading();
    
    fetch('wishlist_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=move_to_cart&product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            showNotification(data.message, 'success');
            location.reload();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
    });
}

function updateWishlistCount() {
    // Update wishlist count in header
    fetch('wishlist_handler.php?action=count')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const wishlistIcon = document.querySelector('a[href="wishlist.php"] .badge');
                if (wishlistIcon) {
                    if (data.count > 0) {
                        wishlistIcon.textContent = data.count;
                        wishlistIcon.style.display = 'block';
                    } else {
                        wishlistIcon.style.display = 'none';
                    }
                }
            }
        });
}

// Quick View
function quickView(productId) {
    showLoading();
    
    fetch(`product_detail.php?id=${productId}&quick_view=1`)
        .then(response => response.text())
        .then(html => {
            hideLoading();
            
            // Create modal
            const modal = document.createElement('div');
            modal.className = 'quick-view-modal';
            modal.innerHTML = `
                <div class="modal-overlay" onclick="closeQuickView()"></div>
                <div class="modal-content">
                    <button class="modal-close" onclick="closeQuickView()">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="quick-view-content">
                        ${html}
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
        })
        .catch(error => {
            hideLoading();
            showNotification('Terjadi kesalahan. Silakan coba lagi', 'error');
        });
}

function closeQuickView() {
    const modal = document.querySelector('.quick-view-modal');
    if (modal) {
        modal.remove();
        document.body.style.overflow = 'auto';
    }
}

// Form Validations
function initializeFormValidations() {
    // Login form
    const loginForm = document.querySelector('form[action="login.php"]');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const username = this.querySelector('input[name="username"]').value;
            const password = this.querySelector('input[name="password"]').value;
            
            if (!username || !password) {
                e.preventDefault();
                showNotification('Username dan password harus diisi', 'error');
                return false;
            }
        });
    }
    
    // Register form
    const registerForm = document.querySelector('form[action="register.php"]');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const password = this.querySelector('input[name="password"]').value;
            const confirmPassword = this.querySelector('input[name="confirm_password"]').value;
            const terms = this.querySelector('input[name="terms"]').checked;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                showNotification('Password dan konfirmasi password tidak cocok', 'error');
                return false;
            }
            
            if (!terms) {
                e.preventDefault();
                showNotification('Anda harus menyetujui syarat dan ketentuan', 'error');
                return false;
            }
        });
    }
    
    // Checkout form
    const checkoutForm = document.querySelector('form[action="checkout_handler.php"]');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#e74c3c';
                } else {
                    field.style.borderColor = '#ddd';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                showNotification('Silakan lengkapi semua field yang diperlukan', 'error');
            }
        });
    }
}

// Animations
function initializeAnimations() {
    // Fade in animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe elements for animation
    const animatedElements = document.querySelectorAll('.product-card, .section-header, .hero-content');
    animatedElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });
}

// Notifications
function showNotification(message, type = 'success') {
    // Remove existing notifications
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(notification => notification.remove());
    
    // Create notification
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
        <span>${message}</span>
        <button class="notification-close" onclick="closeNotification(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

function closeNotification(element) {
    const notification = element.closest('.notification');
    if (notification) {
        notification.remove();
    }
}

// Loading States
function showLoading() {
    const loading = document.createElement('div');
    loading.id = 'global-loading';
    loading.className = 'global-loading';
    loading.innerHTML = '<div class="spinner"></div>';
    loading.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    `;
    
    document.body.appendChild(loading);
}

function hideLoading() {
    const loading = document.getElementById('global-loading');
    if (loading) {
        loading.remove();
    }
}

// Newsletter Subscription
function subscribeNewsletter(event) {
    event.preventDefault();
    
    const email = event.target.querySelector('input[type="email"]').value;
    
    if (!email) {
        showNotification('Silakan masukkan email Anda', 'error');
        return;
    }
    
    if (!validateEmail(email)) {
        showNotification('Format email tidak valid', 'error');
        return;
    }
    
    showLoading();
    
    // Simulate newsletter subscription
    setTimeout(() => {
        hideLoading();
        showNotification('Terima kasih telah berlangganan newsletter kami!', 'success');
        event.target.reset();
    }, 1000);
}

function validateEmail(email) {
    const re = /^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$/;
    return re.test(email);
}

// Image Gallery
function changeImage(imageSrc, thumbnail) {
    const mainImage = document.getElementById('mainImage');
    if (mainImage) {
        mainImage.src = imageSrc;
        
        // Update active thumbnail
        document.querySelectorAll('.thumbnail').forEach(thumb => {
            thumb.classList.remove('active');
        });
        thumbnail.classList.add('active');
    }
}

// Quantity Controls
function increaseQuantity() {
    const input = document.getElementById('quantity');
    if (input) {
        const currentValue = parseInt(input.value) || 1;
        if (currentValue < 99) {
            input.value = currentValue + 1;
        }
    }
}

function decreaseQuantity() {
    const input = document.getElementById('quantity');
    if (input) {
        const currentValue = parseInt(input.value) || 1;
        if (currentValue > 1) {
            input.value = currentValue - 1;
        }
    }
}

// Rating System
function setRating(rating) {
    const ratingInput = document.getElementById('rating');
    if (ratingInput) {
        ratingInput.value = rating;
    }
    
    // Update star display
    for (let i = 1; i <= 5; i++) {
        const star = document.getElementById(`star${i}`);
        if (star) {
            const icon = star.querySelector('i');
            if (i <= rating) {
                icon.classList.remove('far');
                icon.classList.add('fas');
                star.classList.add('active');
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
                star.classList.remove('active');
            }
        }
    }
}

// Utility Functions
function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(amount);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Search with debounce
const debouncedSearch = debounce(function(query) {
    if (query.length > 2) {
        // Implement live search if needed
        console.log('Searching for:', query);
    }
}, 300);

// Initialize live search
document.addEventListener('DOMContentLoaded', function() {
    const searchInputs = document.querySelectorAll('input[name="search"]');
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            debouncedSearch(this.value);
        });
    });
});

// Handle ESC key for modals
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeQuickView();
    }
});

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Lazy loading for images
if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src || img.src;
                img.classList.remove('lazy');
                imageObserver.unobserve(img);
            }
        });
    });
    
    document.querySelectorAll('img[loading="lazy"]').forEach(img => {
        imageObserver.observe(img);
    });
}