<?php
// index.php - Main homepage with menu display
require_once 'config.php';
require_once 'auth.php';

// Get current user if logged in
$currentUser = getCurrentUser();

// Get menu items from database
try {
    $stmt = $pdo->prepare("
        SELECT * FROM menu_items 
        WHERE is_available = 1 
        ORDER BY is_featured DESC, category, name
    ");
    $stmt->execute();
    $menuItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching menu items: " . $e->getMessage());
    $menuItems = [];
}

// Get delivery areas for minimum order info
try {
    $stmt = $pdo->prepare("SELECT * FROM delivery_areas WHERE is_active = 1 ORDER BY name");
    $stmt->execute();
    $deliveryAreas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching delivery areas: " . $e->getMessage());
    $deliveryAreas = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Premium Food Delivery</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="<?php echo MIDTRANS_CLIENT_KEY; ?>"></script>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo"><?php echo APP_NAME; ?></a>
            
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#menu">Menu</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>
            
            <div class="nav-actions">
                <?php if ($currentUser): ?>
                    <div class="user-dropdown">
                        <div class="user-profile-nav" onclick="toggleUserDropdown()">
                            <?php if (!empty($currentUser['profile_photo'])): ?>
                                <img src="<?php echo PROFILE_UPLOAD_DIR . $currentUser['profile_photo']; ?>" 
                                     alt="Profile" class="user-avatar-nav">
                            <?php else: ?>
                                <div class="user-avatar-default" style="background: <?php echo getUserAvatarColor($currentUser['id']); ?>">
                                    <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="user-info-nav">
                                <p class="user-name-nav"><?php echo htmlspecialchars($currentUser['full_name']); ?></p>
                                <p class="user-status-nav">Online</p>
                            </div>
                        </div>
                        
                        <div class="dropdown-content" id="userDropdown">
                            <div class="dropdown-header">
                                <div class="dropdown-user-info">
                                    <?php if (!empty($currentUser['profile_photo'])): ?>
                                        <img src="<?php echo PROFILE_UPLOAD_DIR . $currentUser['profile_photo']; ?>" 
                                             alt="Profile" class="dropdown-avatar">
                                    <?php else: ?>
                                        <div class="dropdown-avatar-default" style="background: <?php echo getUserAvatarColor($currentUser['id']); ?>">
                                            <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="dropdown-user-details">
                                        <h4><?php echo htmlspecialchars($currentUser['full_name']); ?></h4>
                                        <p><?php echo htmlspecialchars($currentUser['email']); ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <a href="profile.php" class="dropdown-item">
                                <i class="fas fa-user"></i> My Profile
                            </a>
                            <a href="orders.php" class="dropdown-item">
                                <i class="fas fa-shopping-bag"></i> My Orders
                            </a>
                            <a href="favorites.php" class="dropdown-item">
                                <i class="fas fa-heart"></i> Favorites
                            </a>
                            <a href="?logout=1" class="dropdown-item" style="color: var(--error-color);">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="login-btn">Login / Register</a>
                <?php endif; ?>
                
                <button class="cart-icon" onclick="toggleCart()">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count" id="cartCount">0</span>
                </button>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1>Luxury Dining<br>Delivered</h1>
            <p>Experience premium culinary excellence from Tasikmalaya's finest kitchens, delivered fresh to your doorstep with uncompromising quality and style.</p>
            <a href="#menu" class="cta-button">Explore Menu</a>
        </div>
    </section>

    <!-- Menu Section -->
    <section class="menu-section" id="menu">
        <h2 class="section-title">Our Exquisite Menu</h2>
        
        <div class="menu-categories">
            <button class="category-btn active" onclick="filterMenu('all')">All Items</button>
            <button class="category-btn" onclick="filterMenu('appetizer')">Appetizers</button>
            <button class="category-btn" onclick="filterMenu('main')">Main Course</button>
            <button class="category-btn" onclick="filterMenu('dessert')">Desserts</button>
            <button class="category-btn" onclick="filterMenu('beverage')">Beverages</button>
        </div>

        <div class="menu-grid" id="menuGrid">
            <?php if (!empty($menuItems)): ?>
                <?php foreach ($menuItems as $item): ?>
                    <div class="menu-item" data-category="<?php echo $item['category']; ?>" data-id="<?php echo $item['id']; ?>">
                        <div class="menu-item-image">
                            <?php echo $item['image'] ?? '🍽️'; ?>
                        </div>
                        <div class="menu-item-content">
                            <h3 class="menu-item-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p class="menu-item-description"><?php echo htmlspecialchars($item['description']); ?></p>
                            <div class="menu-item-footer">
                                <span class="menu-item-price"><?php echo formatRupiah($item['price']); ?></span>
                                <button class="add-to-cart" onclick="addToCart(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>', <?php echo $item['price']; ?>, '<?php echo $item['image'] ?? '🍽️'; ?>')">
                                    Add to Cart
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-menu-items">
                    <p>Menu items are currently being updated. Please check back later.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Cart Sidebar -->
    <div class="cart-overlay" id="cartOverlay" onclick="toggleCart()"></div>
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h2 class="cart-title">Your Order</h2>
            <button class="close-cart" onclick="toggleCart()">×</button>
        </div>
        
        <div class="cart-items" id="cartItems">
            <div class="cart-empty">
                <div class="cart-empty-icon">🛒</div>
                <p>Your cart is empty</p>
                <p>Add some delicious items to get started!</p>
            </div>
        </div>
        
        <div class="cart-footer" id="cartFooter" style="display: none;">
            <div class="cart-total" id="cartTotal">Total: Rp 0</div>
            <button class="checkout-btn" onclick="proceedToCheckout()">Proceed to Checkout</button>
        </div>
    </div>

    <!-- Order Modal -->
    <div class="modal" id="orderModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Complete Your Order</h2>
                <p class="modal-subtitle">Please provide your delivery information</p>
            </div>
            
            <form id="orderForm">
                <div class="form-group">
                    <label for="customerName">Full Name *</label>
                    <input type="text" id="customerName" name="customerName" required 
                           value="<?php echo $currentUser ? htmlspecialchars($currentUser['full_name']) : ''; ?>"
                           placeholder="Enter your full name">
                </div>
                
                <div class="form-group">
                    <label for="customerPhone">Phone Number *</label>
                    <input type="tel" id="customerPhone" name="customerPhone" required 
                           value="<?php echo $currentUser ? htmlspecialchars($currentUser['phone']) : ''; ?>"
                           placeholder="Enter your phone number">
                </div>
                
                <div class="form-group">
                    <label for="customerAddress">Delivery Address *</label>
                    <textarea id="customerAddress" name="customerAddress" required rows="3" 
                              placeholder="Enter your complete delivery address"><?php echo $currentUser ? htmlspecialchars($currentUser['address']) : ''; ?></textarea>
                </div>

                <?php if (!empty($deliveryAreas)): ?>
                <div class="form-group">
                    <label for="deliveryArea">Delivery Area *</label>
                    <select id="deliveryArea" name="deliveryArea" required>
                        <option value="">Select your area</option>
                        <?php foreach ($deliveryAreas as $area): ?>
                            <option value="<?php echo $area['id']; ?>" 
                                    data-fee="<?php echo $area['delivery_fee']; ?>"
                                    data-minimum="<?php echo $area['minimum_order']; ?>">
                                <?php echo htmlspecialchars($area['name']); ?> 
                                (Min. Order: <?php echo formatRupiah($area['minimum_order']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="orderNotes">Special Instructions (Optional)</label>
                    <textarea id="orderNotes" name="orderNotes" rows="2" 
                              placeholder="Any special requests or cooking instructions..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" onclick="closeOrderModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Place Order</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal" id="successModal">
        <div class="modal-content success-modal">
            <div class="success-icon">✅</div>
            <h2>Order Placed Successfully!</h2>
            <p>Your order has been received and is being processed.</p>
            <p><strong>Order ID: <span id="orderIdDisplay"></span></strong></p>
            <p>Estimated delivery time: <strong><span id="deliveryTimeDisplay">30-45 minutes</span></strong></p>
            <div class="form-actions">
                <button class="btn-primary" onclick="closeSuccessModal()">Continue Shopping</button>
                <?php if ($currentUser): ?>
                    <button class="btn-secondary" onclick="window.location.href='orders.php'">View Orders</button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast"></div>

    <script>
        // Global variables
        let cart = JSON.parse(localStorage.getItem('luxe_cart') || '[]');
        let deliveryFee = 0;
        let minimumOrder = 100000;

        // Handle logout
        <?php if (isset($_GET['logout'])): ?>
            <?php logoutUser(); ?>
            window.location.href = 'index.php';
        <?php endif; ?>

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            updateCartDisplay();
            updateCartCount();
        });

        // User dropdown toggle
        function toggleUserDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('userDropdown');
            const userNav = document.querySelector('.user-profile-nav');
            
            if (!userNav || !userNav.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Cart functionality
        function updateCartCount() {
            const count = cart.reduce((total, item) => total + item.quantity, 0);
            document.getElementById('cartCount').textContent = count;
        }

        function updateCartDisplay() {
            const cartItems = document.getElementById('cartItems');
            const cartFooter = document.getElementById('cartFooter');
            const cartTotal = document.getElementById('cartTotal');

            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="cart-empty">
                        <div class="cart-empty-icon">🛒</div>
                        <p>Your cart is empty</p>
                        <p>Add some delicious items to get started!</p>
                    </div>
                `;
                cartFooter.style.display = 'none';
                return;
            }

            let itemsHtml = '';
            let total = 0;

            cart.forEach((item, index) => {
                const itemTotal = item.price * item.quantity;
                total += itemTotal;

                itemsHtml += `
                    <div class="cart-item">
                        <div class="cart-item-image">${item.image}</div>
                        <div class="cart-item-details">
                            <div class="cart-item-name">${item.name}</div>
                            <div class="cart-item-price">${formatRupiah(item.price)} each</div>
                            <div class="cart-item-controls">
                                <button class="quantity-btn" onclick="updateQuantity(${index}, -1)">-</button>
                                <span class="quantity-display">${item.quantity}</span>
                                <button class="quantity-btn" onclick="updateQuantity(${index}, 1)">+</button>
                                <button class="remove-btn" onclick="removeFromCart(${index})">Remove</button>
                            </div>
                        </div>
                    </div>
                `;
            });

            cartItems.innerHTML = itemsHtml;
            cartTotal.innerHTML = `
                Subtotal: ${formatRupiah(total)}<br>
                <small>+ Delivery fee (calculated at checkout)</small>
            `;
            cartFooter.style.display = 'block';
        }

        function addToCart(id, name, price, image) {
            const existingItem = cart.find(item => item.id === id);

            if (existingItem) {
                existingItem.quantity++;
            } else {
                cart.push({
                    id: id,
                    name: name,
                    price: price,
                    image: image,
                    quantity: 1
                });
            }

            localStorage.setItem('luxe_cart', JSON.stringify(cart));
            updateCartCount();
            updateCartDisplay();
            showToast(`${name} added to cart!`, 'success');
        }

        function updateQuantity(index, change) {
            if (cart[index]) {
                cart[index].quantity += change;
                
                if (cart[index].quantity <= 0) {
                    cart.splice(index, 1);
                }
                
                localStorage.setItem('luxe_cart', JSON.stringify(cart));
                updateCartCount();
                updateCartDisplay();
            }
        }

        function removeFromCart(index) {
            if (cart[index]) {
                const itemName = cart[index].name;
                cart.splice(index, 1);
                localStorage.setItem('luxe_cart', JSON.stringify(cart));
                updateCartCount();
                updateCartDisplay();
                showToast(`${itemName} removed from cart`, 'info');
            }
        }

        function toggleCart() {
            const sidebar = document.getElementById('cartSidebar');
            const overlay = document.getElementById('cartOverlay');
            
            sidebar.classList.toggle('open');
            overlay.classList.toggle('active');
        }

        // Menu filtering
        function filterMenu(category) {
            const items = document.querySelectorAll('.menu-item');
            const buttons = document.querySelectorAll('.category-btn');

            // Update active button
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            // Filter items
            items.forEach(item => {
                if (category === 'all' || item.dataset.category === category) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        // Checkout process
        function proceedToCheckout() {
            if (cart.length === 0) {
                showToast('Your cart is empty!', 'error');
                return;
            }

            document.getElementById('orderModal').classList.add('show');
            
            // Calculate totals for display
            const subtotal = cart.reduce((total, item) => total + (item.price * item.quantity), 0);
            updateOrderSummary(subtotal);
        }

        function updateOrderSummary(subtotal) {
            const deliverySelect = document.getElementById('deliveryArea');
            if (deliverySelect) {
                deliverySelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    if (selectedOption.value) {
                        deliveryFee = parseFloat(selectedOption.dataset.fee || 0);
                        minimumOrder = parseFloat(selectedOption.dataset.minimum || 0);
                        
                        // Check minimum order
                        if (subtotal < minimumOrder) {
                            showToast(`Minimum order for this area is ${formatRupiah(minimumOrder)}`, 'error');
                        }
                    }
                });
            }
        }

        function closeOrderModal() {
            document.getElementById('orderModal').classList.remove('show');
        }

        function closeSuccessModal() {
            document.getElementById('successModal').classList.remove('show');
            // Clear cart after successful order
            cart = [];
            localStorage.setItem('luxe_cart', JSON.stringify(cart));
            updateCartCount();
            updateCartDisplay();
            toggleCart(); // Close cart sidebar
        }

        // Form submission
        document.getElementById('orderForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const subtotal = cart.reduce((total, item) => total + (item.price * item.quantity), 0);
            
            // Validate minimum order
            if (subtotal < minimumOrder) {
                showToast(`Minimum order amount is ${formatRupiah(minimumOrder)}`, 'error');
                return;
            }

            const orderData = {
                items: cart,
                customer: {
                    name: formData.get('customerName'),
                    phone: formData.get('customerPhone'),
                    address: formData.get('customerAddress'),
                    area: formData.get('deliveryArea')
                },
                notes: formData.get('orderNotes'),
                subtotal: subtotal,
                deliveryFee: deliveryFee,
                total: subtotal + deliveryFee
            };

            // Submit order
            submitOrder(orderData);
        });

        function submitOrder(orderData) {
            const submitBtn = document.querySelector('#orderForm .btn-primary');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Processing...';
            submitBtn.disabled = true;

            fetch('process_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(orderData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeOrderModal();
                    document.getElementById('orderIdDisplay').textContent = data.orderId;
                    document.getElementById('deliveryTimeDisplay').textContent = data.estimatedTime || '30-45 minutes';
                    document.getElementById('successModal').classList.add('show');
                } else {
                    showToast(data.message || 'Failed to place order', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Network error. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            });
        }

        // Utility functions
        function formatRupiah(amount) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
        }

        function showToast(message, type = 'info') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = `toast ${type} show`;
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // Smooth scrolling for navigation links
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

        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.classList.remove('show');
                }
            });
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                // Close any open modals or sidebars
                document.querySelectorAll('.modal').forEach(modal => {
                    modal.classList.remove('show');
                });
                document.getElementById('cartSidebar').classList.remove('open');
                document.getElementById('cartOverlay').classList.remove('active');
                document.getElementById('userDropdown').classList.remove('show');
            }
        });
    </script>
</body>
</html>

<script>
     // Global variables
     let cart = JSON.parse(localStorage.getItem('luxe_cart') || '[]');
        let deliveryFee = 0;
        let minimumOrder = 100000;
document.getElementById('orderForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const subtotal = cart.reduce((total, item) => total + (item.price * item.quantity), 0);
    
    // Get selected delivery area info
    const deliverySelect = document.getElementById('deliveryArea');
    const selectedOption = deliverySelect.options[deliverySelect.selectedIndex];
    
    if (selectedOption.value) {
        deliveryFee = parseFloat(selectedOption.dataset.fee || 0);
        minimumOrder = parseFloat(selectedOption.dataset.minimum || 0);
    }
    
    // Validate minimum order
    if (subtotal < minimumOrder) {
        showToast(`Minimum order amount is ${formatRupiah(minimumOrder)}`, 'error');
        return;
    }

    // Pastikan cart items memiliki struktur yang benar
    const validatedItems = cart.map(item => ({
        id: parseInt(item.id), // Pastikan id adalah integer
        name: item.name,
        price: parseFloat(item.price),
        quantity: parseInt(item.quantity),
        image: item.image
    }));

    const orderData = {
        items: validatedItems,
        customer: {
            name: formData.get('customerName').trim(),
            phone: formData.get('customerPhone').trim(),
            address: formData.get('customerAddress').trim(),
            area: formData.get('deliveryArea') || null
        },
        notes: formData.get('orderNotes')?.trim() || '',
        subtotal: subtotal,
        deliveryFee: deliveryFee,
        total: subtotal + deliveryFee
    };

    // Validasi data sebelum dikirim
    if (!orderData.customer.name || !orderData.customer.phone || !orderData.customer.address) {
        showToast('Please fill in all required customer information', 'error');
        return;
    }

    if (orderData.items.length === 0) {
        showToast('Cart is empty', 'error');
        return;
    }

    console.log('Sending order data:', orderData); // Debug log

    // Submit order
    submitOrder(orderData);
});

// Perbaikan submitOrder function
// Tambahkan ke bagian submitOrder function
function submitOrder(orderData) {
    const submitBtn = document.querySelector('#orderForm .btn-primary');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Processing...';
    submitBtn.disabled = true;

    fetch('process_order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.snapToken) {
            // Close order modal
            closeOrderModal();
            
            // Open Midtrans Snap payment
            snap.pay(data.snapToken, {
                onSuccess: function(result) {
                    console.log('Payment success:', result);
                    showSuccessModal(data.orderId, data.estimatedTime);
                    clearCart();
                },
                onPending: function(result) {
                    console.log('Payment pending:', result);
                    showToast('Payment is being processed', 'info');
                    showSuccessModal(data.orderId, data.estimatedTime);
                },
                onError: function(result) {
                    console.log('Payment error:', result);
                    showToast('Payment failed. Please try again.', 'error');
                },
                onClose: function() {
                    showToast('Payment popup closed', 'warning');
                }
            });
        } else {
            showToast(data.message || 'Failed to create order', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error. Please try again.', 'error');
    })
    .finally(() => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
}

function showSuccessModal(orderId, estimatedTime) {
    document.getElementById('orderIdDisplay').textContent = orderId;
    document.getElementById('deliveryTimeDisplay').textContent = estimatedTime || '30-45 minutes';
    document.getElementById('successModal').classList.add('show');
}

function clearCart() {
    cart = [];
    localStorage.setItem('luxe_cart', JSON.stringify(cart));
    updateCartCount();
    updateCartDisplay();
}

// Perbaikan delivery area change handler
function updateOrderSummary(subtotal) {
    const deliverySelect = document.getElementById('deliveryArea');
    if (deliverySelect) {
        deliverySelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const newDeliveryFee = parseFloat(selectedOption.dataset.fee || 0);
                const newMinimumOrder = parseFloat(selectedOption.dataset.minimum || 0);
                
                deliveryFee = newDeliveryFee;
                minimumOrder = newMinimumOrder;
                
                // Update cart total display with delivery fee
                const cartTotal = document.getElementById('cartTotal');
                if (cartTotal) {
                    cartTotal.innerHTML = `
                        Subtotal: ${formatRupiah(subtotal)}<br>
                        Delivery: ${formatRupiah(deliveryFee)}<br>
                        <strong>Total: ${formatRupiah(subtotal + deliveryFee)}</strong>
                    `;
                }
                
                // Check minimum order
                if (subtotal < newMinimumOrder) {
                    showToast(`Minimum order for this area is ${formatRupiah(newMinimumOrder)}`, 'warning');
                } else {
                    // Clear any previous warning
                    showToast(`Delivery fee: ${formatRupiah(deliveryFee)}`, 'info');
                }
            }
        });
    }
}
</script>