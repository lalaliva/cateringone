<?php
// auth.php - Enhanced Authentication and Profile Functions
require_once 'config.php';

// Check if user is logged in
function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Get current user data
function getCurrentUser() {
    if (!isUserLoggedIn()) {
        return null;
    }
    
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching user data: " . $e->getMessage());
        return null;
    }
}

// Login user
function loginUser($email, $password) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            
            // Update last login
            $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Log activity
            logActivity($user['id'], 'login', 'User logged in');
            
            return ['success' => true, 'message' => 'Login successful'];
        } else {
            return ['success' => false, 'message' => 'Invalid email or password'];
        }
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred during login'];
    }
}

// Register user
function registerUser($data) {
    global $pdo;
    
    try {
        // Validate required fields
        if (empty($data['full_name']) || empty($data['email']) || 
            empty($data['phone']) || empty($data['password'])) {
            return ['success' => false, 'message' => 'All required fields must be filled'];
        }
        
        // Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        // Validate password length
        if (strlen($data['password']) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        // Hash password
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $pdo->prepare("
            INSERT INTO users (full_name, email, password, phone, address, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $data['full_name'],
            $data['email'],
            $hashedPassword,
            $data['phone'],
            $data['address'] ?? null
        ]);
        
        $userId = $pdo->lastInsertId();
        
        // Log activity
        logActivity($userId, 'register', 'User registered');
        
        return ['success' => true, 'message' => 'Registration successful'];
    } catch (PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred during registration'];
    }
}

// Update user profile
function updateUserProfile($userId, $data) {
    global $pdo;
    
    try {
        // Validate required fields
        if (empty($data['full_name']) || empty($data['phone'])) {
            return ['success' => false, 'message' => 'Full name and phone are required'];
        }
        
        $stmt = $pdo->prepare("
            UPDATE users 
            SET full_name = ?, phone = ?, address = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([
            $data['full_name'],
            $data['phone'],
            $data['address'] ?? null,
            $userId
        ]);
        
        // Update session data
        $_SESSION['user_name'] = $data['full_name'];
        
        // Log activity
        logActivity($userId, 'profile_update', 'Profile updated');
        
        return ['success' => true, 'message' => 'Profile updated successfully'];
    } catch (PDOException $e) {
        error_log("Profile update error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update profile'];
    }
}

// Handle profile photo upload
function handleProfilePhotoUpload($userId, $file) {
    // Check if file was uploaded
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    // Validate file using the validateImageFile function from config.php
    $validation = validateImageFile($file);
    if (!$validation['success']) {
        return $validation;
    }
    
    // Create uploads directory if it doesn't exist
    $uploadDir = PROFILE_UPLOAD_DIR;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $userId . '_' . time() . '.' . $extension;
    $filePath = $uploadDir . $filename;
    
    // Get current user data to remove old photo
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            // Update database
            $stmt = $pdo->prepare("UPDATE users SET profile_photo = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$filename, $userId]);
            
            // Remove old photo if exists
            if ($currentUser && !empty($currentUser['profile_photo'])) {
                $oldPhotoPath = $uploadDir . $currentUser['profile_photo'];
                if (file_exists($oldPhotoPath)) {
                    unlink($oldPhotoPath);
                }
            }
            
            // Log activity
            logActivity($userId, 'profile_photo_update', 'Profile photo updated');
            
            return ['success' => true, 'message' => 'Profile photo updated successfully', 'filename' => $filename];
        } else {
            return ['success' => false, 'message' => 'Failed to save uploaded file'];
        }
    } catch (PDOException $e) {
        error_log("Profile photo upload error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred'];
    }
}

// Change user password
function changeUserPassword($userId, $data) {
    global $pdo;
    
    try {
        // Validate required fields
        if (empty($data['current_password']) || empty($data['new_password']) || empty($data['confirm_password'])) {
            return ['success' => false, 'message' => 'All password fields are required'];
        }
        
        // Get current user data
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        // Verify current password
        if (!password_verify($data['current_password'], $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        // Check if new passwords match
        if ($data['new_password'] !== $data['confirm_password']) {
            return ['success' => false, 'message' => 'New passwords do not match'];
        }
        
        // Validate new password length
        if (strlen($data['new_password']) < PASSWORD_MIN_LENGTH) {
            return ['success' => false, 'message' => 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
        }
        
        // Hash new password
        $hashedPassword = password_hash($data['new_password'], PASSWORD_DEFAULT);
        
        // Update password
        $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$hashedPassword, $userId]);
        
        // Log activity
        logActivity($userId, 'password_change', 'Password changed');
        
        return ['success' => true, 'message' => 'Password changed successfully'];
    } catch (PDOException $e) {
        error_log("Password change error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to change password'];
    }
}

// Get user order history
function getUserOrderHistory($userId, $limit = 10) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                o.*,
                COUNT(oi.id) as item_count,
                SUM(oi.quantity * oi.price) as calculated_total
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.id IN (
                SELECT DISTINCT order_id 
                FROM order_items oi2 
                WHERE oi2.product_id IN (
                    SELECT id FROM products
                ) 
                OR o.customer_phone = (
                    SELECT phone FROM users WHERE id = ?
                )
            )
            GROUP BY o.id
            ORDER BY o.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Order history error: " . $e->getMessage());
        return [];
    }
}

// Get user favorites
function getUserFavorites($userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT uf.*, mi.name, mi.price, mi.description, mi.image
            FROM user_favorites uf
            JOIN menu_items mi ON uf.menu_item_id = mi.id
            WHERE uf.user_id = ? AND mi.is_available = 1
            ORDER BY uf.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("User favorites error: " . $e->getMessage());
        return [];
    }
}

// Add item to favorites
function addToFavorites($userId, $menuItemId) {
    global $pdo;
    
    try {
        // Check if already in favorites
        $stmt = $pdo->prepare("SELECT id FROM user_favorites WHERE user_id = ? AND menu_item_id = ?");
        $stmt->execute([$userId, $menuItemId]);
        
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Item already in favorites'];
        }
        
        // Add to favorites
        $stmt = $pdo->prepare("INSERT INTO user_favorites (user_id, menu_item_id, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$userId, $menuItemId]);
        
        // Log activity
        logActivity($userId, 'favorite_add', "Added menu item {$menuItemId} to favorites");
        
        return ['success' => true, 'message' => 'Added to favorites'];
    } catch (PDOException $e) {
        error_log("Add favorites error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to add to favorites'];
    }
}

// Remove item from favorites
function removeFromFavorites($userId, $menuItemId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM user_favorites WHERE user_id = ? AND menu_item_id = ?");
        $stmt->execute([$userId, $menuItemId]);
        
        if ($stmt->rowCount() > 0) {
            // Log activity
            logActivity($userId, 'favorite_remove', "Removed menu item {$menuItemId} from favorites");
            return ['success' => true, 'message' => 'Removed from favorites'];
        } else {
            return ['success' => false, 'message' => 'Item not found in favorites'];
        }
    } catch (PDOException $e) {
        error_log("Remove favorites error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to remove from favorites'];
    }
}

// Logout user
function logoutUser() {
    $userId = $_SESSION['user_id'] ?? null;
    
    // Log activity before destroying session
    if ($userId) {
        logActivity($userId, 'logout', 'User logged out');
    }
    
    // Clear all session variables
    $_SESSION = array();
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 42000, '/');
    }
    
    // Destroy session
    session_destroy();
    
    // Start new session for flash messages if needed
    session_start();
}

// Validate email format
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validate phone number (Indonesian format)
function validatePhone($phone) {
    // Remove spaces and special characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Check if starts with 08 or 628 or +628
    if (preg_match('/^(08|628|\+628)/', $phone)) {
        return strlen($phone) >= 10 && strlen($phone) <= 15;
    }
    
    return false;
}

// Generate secure token
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

// Check user permissions
function hasPermission($userId, $permission) {
    // This can be expanded for role-based permissions
    // For now, all logged-in users have basic permissions
    return isUserLoggedIn();
}

// Get user statistics
function getUserStats($userId) {
    global $pdo;
    
    try {
        $stats = [];
        
        // Get user phone for matching orders
        $userStmt = $pdo->prepare("SELECT phone FROM users WHERE id = ?");
        $userStmt->execute([$userId]);
        $userPhone = $userStmt->fetch(PDO::FETCH_ASSOC)['phone'] ?? '';
        
        // Total orders (matching by phone since orders table doesn't have user_id)
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_orders FROM orders WHERE customer_phone = ?");
        $stmt->execute([$userPhone]);
        $stats['total_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_orders'] ?? 0;
        
        // Total spent
        $stmt = $pdo->prepare("
            SELECT SUM(total_amount) as total_spent 
            FROM orders 
            WHERE customer_phone = ? AND status != 'cancelled'
        ");
        $stmt->execute([$userPhone]);
        $stats['total_spent'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_spent'] ?? 0;
        
        // Favorite items count
        $stmt = $pdo->prepare("SELECT COUNT(*) as favorite_count FROM user_favorites WHERE user_id = ?");
        $stmt->execute([$userId]);
        $stats['favorite_count'] = $stmt->fetch(PDO::FETCH_ASSOC)['favorite_count'] ?? 0;
        
        // Recent activity
        $stmt = $pdo->prepare("
            SELECT action, created_at 
            FROM activity_logs 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$userId]);
        $stats['recent_activities'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    } catch (PDOException $e) {
        error_log("User stats error: " . $e->getMessage());
        return [
            'total_orders' => 0,
            'total_spent' => 0,
            'favorite_count' => 0,
            'recent_activities' => []
        ];
    }
}

// Clean old uploaded files (can be run as cron job)
function cleanOldUploads() {
    $uploadDir = PROFILE_UPLOAD_DIR;
    
    if (!is_dir($uploadDir)) {
        return;
    }
    
    global $pdo;
    
    try {
        // Get all profile photos from database
        $stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE profile_photo IS NOT NULL");
        $stmt->execute();
        $activeFiles = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get all files in upload directory
        $files = scandir($uploadDir);
        
        if ($files) {
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                
                $filePath = $uploadDir . $file;
                
                // If file is not in active files list and older than 24 hours, delete it
                if (!in_array($file, $activeFiles) && 
                    file_exists($filePath) && 
                    time() - filemtime($filePath) > 24 * 60 * 60) {
                    unlink($filePath);
                }
            }
        }
    } catch (PDOException $e) {
        error_log("Clean uploads error: " . $e->getMessage());
    }
}

// Get user notifications
function getUserNotifications($userId, $limit = 10) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? OR user_id IS NULL
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("User notifications error: " . $e->getMessage());
        return [];
    }
}

// Mark notification as read
function markNotificationAsRead($notificationId, $userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE id = ? AND (user_id = ? OR user_id IS NULL)
        ");
        $stmt->execute([$notificationId, $userId]);
        
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Mark notification read error: " . $e->getMessage());
        return false;
    }
}

// Get unread notifications count
function getUnreadNotificationsCount($userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as unread_count 
            FROM notifications 
            WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['unread_count'] ?? 0;
    } catch (PDOException $e) {
        error_log("Unread notifications count error: " . $e->getMessage());
        return 0;
    }
}
?>