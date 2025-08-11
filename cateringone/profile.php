<?php
// profile.php - Enhanced User Profile Page
require_once 'config.php';
require_once 'auth.php';

// Redirect if not logged in
if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = getCurrentUser();
$message = '';
$message_type = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $result = updateUserProfile($_SESSION['user_id'], $_POST);
    $message = $result['message'];
    $message_type = $result['success'] ? 'success' : 'error';
    
    if ($result['success']) {
        // Refresh user data
        $user = getCurrentUser();
        $_SESSION['user_name'] = $user['full_name'];
    }
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_photo') {
    $result = handleProfilePhotoUpload($_SESSION['user_id'], $_FILES['profile_photo']);
    $message = $result['message'];
    $message_type = $result['success'] ? 'success' : 'error';
    
    if ($result['success']) {
        // Refresh user data
        $user = getCurrentUser();
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $result = changeUserPassword($_SESSION['user_id'], $_POST);
    $message = $result['message'];
    $message_type = $result['success'] ? 'success' : 'error';
}

// Handle logout
if (isset($_GET['logout'])) {
    logoutUser();
    header('Location: index.php');
    exit;
}

// Get user order history
$order_history = getUserOrderHistory($_SESSION['user_id'], 10);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - LUXE DINING</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-gold: #D4AF37;
            --dark-bg: #0A0A0A;
            --light-gray: #F8F8F8;
            --text-dark: #2C2C2C;
            --text-light: #FFFFFF;
            --border-light: #E5E5E5;
            --success-color: #28A745;
            --error-color: #DC3545;
            --warning-color: #FFC107;
            --info-color: #17A2B8;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--light-gray);
            color: var(--text-dark);
            line-height: 1.6;
        }

        /* Navigation */
        .navbar {
            background: var(--light-gray);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-light);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            padding: 1rem 0;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-gold);
            text-decoration: none;
            letter-spacing: -1px;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .nav-links a:hover {
            color: var(--primary-gold);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-profile-nav {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            border-radius: 50px;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .user-profile-nav:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        .user-avatar-nav {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-gold);
        }

        .user-avatar-default {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-gold), #F4E87C);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            font-size: 1.1rem;
        }

        .user-info-nav {
            display: flex;
            flex-direction: column;
            padding-right: 1rem;
        }

        .user-name {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .user-status {
            font-size: 0.75rem;
            color: #666;
        }

        .logout-btn {
            background: var(--error-color);
            color: var(--text-light);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.3s ease;
        }

        .logout-btn:hover {
            background: #C82333;
        }

        /* Main Content */
        .main-content {
            margin-top: 100px;
            padding: 2rem;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .page-subtitle {
            color: #666;
            font-size: 1.1rem;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .profile-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .card-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
        }

        /* Profile Avatar Section */
        .profile-avatar-section {
            text-align: center;
            margin-bottom: 2rem;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary-gold);
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.3);
        }

        .profile-avatar-default {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-gold), #F4E87C);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            font-size: 2.5rem;
            margin: 0 auto 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-avatar-default:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.3);
        }

        .upload-btn {
            background: var(--primary-gold);
            color: var(--dark-bg);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
        }

        .upload-btn:hover {
            background: #C19B26;
            transform: translateY(-2px);
        }

        .user-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: var(--light-gray);
            border-radius: 10px;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-gold);
        }

        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }

        /* Forms */
        .form-section {
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--border-light);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-gold);
        }

        .btn {
            background: var(--dark-bg);
            color: var(--text-light);
            border: none;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            background: var(--primary-gold);
            color: var(--dark-bg);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: var(--border-light);
            color: var(--text-dark);
        }

        .btn-secondary:hover {
            background: #ddd;
            color: var(--text-dark);
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: var(--success-color);
        }

        .alert-error {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: var(--error-color);
        }

        .orders-list {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid var(--border-light);
            transition: background 0.3s ease;
        }

        .order-item:hover {
            background: rgba(212, 175, 55, 0.05);
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-info h4 {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .order-info p {
            color: #666;
            font-size: 0.9rem;
        }

        .order-status {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending { background: #FFF3CD; color: #856404; }
        .status-confirmed { background: #D4EDDA; color: #155724; }
        .status-preparing { background: #CCE5FF; color: #004085; }
        .status-on_delivery { background: #E2E3E5; color: #383D41; }
        .status-delivered { background: #D1ECF1; color: #0C5460; }
        .status-cancelled { background: #F8D7DA; color: #721C24; }

        /* Tabs */
        .tabs {
            display: flex;
            border-bottom: 2px solid var(--border-light);
            margin-bottom: 2rem;
        }

        .tab {
            padding: 1rem 1.5rem;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: #666;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
        }

        .tab.active {
            color: var(--primary-gold);
            border-bottom-color: var(--primary-gold);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .hidden {
            display: none;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }

        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }

            .nav-links {
                display: none;
            }

            .page-title {
                font-size: 2rem;
            }

            .order-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .user-info-nav {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">LUXE DINING</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#menu">Menu</a></li>
                <li><a href="profile.php">Profile</a></li>
            </ul>
            <div class="user-menu">
                <div class="user-profile-nav">
                    <?php if (!empty($user['profile_photo']) && file_exists('uploads/profiles/' . $user['profile_photo'])): ?>
                        <img src="uploads/profiles/<?php echo htmlspecialchars($user['profile_photo']); ?>" 
                             alt="Profile" class="user-avatar-nav">
                    <?php else: ?>
                        <div class="user-avatar-default">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <div class="user-info-nav">
                        <span class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                        <span class="user-status">Premium Member</span>
                    </div>
                </div>
                <a href="?logout=1" class="logout-btn">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">My Profile</h1>
            <p class="page-subtitle">Manage your account and view order history</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            <!-- Profile Avatar & Stats -->
            <div class="profile-card">
                <div class="profile-avatar-section">
                    <?php if (!empty($user['profile_photo']) && file_exists('uploads/profiles/' . $user['profile_photo'])): ?>
                        <img src="uploads/profiles/<?php echo htmlspecialchars($user['profile_photo']); ?>" 
                             alt="Profile Photo" class="profile-avatar" onclick="document.getElementById('photoInput').click()">
                    <?php else: ?>
                        <div class="profile-avatar-default" onclick="document.getElementById('photoInput').click()">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form id="photoForm" enctype="multipart/form-data" method="POST" style="display: none;">
                        <input type="hidden" name="action" value="upload_photo">
                        <input type="file" id="photoInput" name="profile_photo" accept="image/*" onchange="uploadPhoto()">
                    </form>
                    
                    <button type="button" class="upload-btn" onclick="document.getElementById('photoInput').click()">
                        📸 Change Photo
                    </button>
                </div>

                <div class="user-stats">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo count($order_history); ?></div>
                        <div class="stat-label">Orders</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?php 
                            $total_spent = 0;
                            foreach ($order_history as $order) {
                                if ($order['status'] !== 'cancelled') {
                                    $total_spent += $order['total_amount'];
                                }
                            }
                            echo formatRupiah($total_spent);
                            ?>
                        </div>
                        <div class="stat-label">Spent</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">⭐</div>
                        <div class="stat-label">VIP Member</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?php echo date('M Y', strtotime($user['created_at'])); ?>
                        </div>
                        <div class="stat-label">Member Since</div>
                    </div>
                </div>

                <div style="text-align: center; margin-top: 2rem;">
                    <a href="index.php#menu" class="btn">Browse Menu</a>
                </div>
            </div>

            <!-- Profile Settings -->
            <div class="profile-card">
                <div class="tabs">
                    <button class="tab active" onclick="switchTab('profile')">Profile Info</button>
                    <button class="tab" onclick="switchTab('security')">Security</button>
                    <button class="tab" onclick="switchTab('preferences')">Preferences</button>
                </div>

                <!-- Profile Info Tab -->
                <div id="profile-tab" class="tab-content active">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            <small style="color: #666; font-size: 0.8rem;">Email cannot be changed</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn">Update Profile</button>
                    </form>
                </div>

                <!-- Security Tab -->
                <div id="security-tab" class="tab-content">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required minlength="6">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                        </div>
                        
                        <button type="submit" class="btn">Change Password</button>
                    </form>

                    <div class="form-section" style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-light);">
                        <h4 style="margin-bottom: 1rem;">Login History</h4>
                        <div class="stat-item">
                            <div class="stat-value">
                                <?php echo $user['last_login'] ? date('d M Y, H:i', strtotime($user['last_login'])) : 'Never'; ?>
                            </div>
                            <div class="stat-label">Last Login</div>
                        </div>
                    </div>
                </div>

                <!-- Preferences Tab -->
                <div id="preferences-tab" class="tab-content">
                    <div class="form-group">
                        <label>
                            <input type="checkbox" checked> Email Notifications
                        </label>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" checked> SMS Notifications
                        </label>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox"> Marketing Emails
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="language">Preferred Language</label>
                        <select id="language" name="language">
                            <option value="id">Bahasa Indonesia</option>
                            <option value="en">English</option>
                        </select>
                    </div>
                    
                    <button type="button" class="btn">Save Preferences</button>
                </div>
            </div>
        </div>

        <!-- Order History -->
        <div class="orders-list">
            <h2 class="card-title">Recent Orders</h2>
            
            <?php if (!empty($order_history)): ?>
                <?php foreach ($order_history as $order): ?>
                    <div class="order-item">
                        <div class="order-info">
                            <h4><?php echo htmlspecialchars($order['order_code']); ?></h4>
                            <p><?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?> • <?php echo $order['item_count']; ?> items</p>
                        </div>
                        <div style="text-align: right;">
                            <div class="order-status status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                            </div>
                            <div style="font-weight: 600; margin-top: 0.5rem;">
                                <?php echo formatRupiah($order['total_amount']); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem; color: #666;">
                    <p>No orders yet. <a href="index.php#menu" style="color: var(--primary-gold);">Start shopping now!</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Tab switching
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Add active class to clicked tab
            event.target.classList.add('active');
        }

        // Photo upload
        function uploadPhoto() {
            const form = document.getElementById('photoForm');
            const formData = new FormData(form);
            
            // Show loading state
            const uploadBtn = document.querySelector('.upload-btn');
            const originalText = uploadBtn.textContent;
            uploadBtn.textContent = '📸 Uploading...';
            uploadBtn.disabled = true;
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(() => {
                // Reload page to show updated photo
                window.location.reload();
            })
            .catch(error => {
                console.error('Error:', error);
                uploadBtn.textContent = originalText;
                uploadBtn.disabled = false;
                alert('Error uploading photo. Please try again.');
            });
        }

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            // Password confirmation validation
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            
            if (confirmPassword) {
                confirmPassword.addEventListener('input', function() {
                    if (this.value !== newPassword.value) {
                        this.setCustomValidity('Passwords do not match');
                    } else {
                        this.setCustomValidity('');
                    }
                });
            }

            // Auto-focus first input in active tab
            const firstInput = document.querySelector('.tab-content.active input[type="text"]');
            if (firstInput) {
                firstInput.focus();
            }
        });

        // Form validation for required fields
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const requiredFields = this.querySelectorAll('input[required]');
                let isValid = true;

                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.style.borderColor = 'var(--error-color)';
                    } else {
                        field.style.borderColor = 'var(--border-light)';
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                }
            });
        });
    </script>
</body>
</html>