<?php
// login.php - User Login Page
require_once 'config.php';
require_once 'auth.php';

// Redirect if already logged in
if (isUserLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$error_message = '';
$success_message = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        $result = loginUser($email, $password);
        
        if ($result['success']) {
            $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
            header('Location: ' . $redirect);
            exit;
        } else {
            $error_message = $result['message'];
        }
    } else {
        $error_message = 'Please fill in all fields';
    }
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $registerData = [
        'full_name' => sanitize($_POST['full_name'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'phone' => sanitize($_POST['phone'] ?? ''),
        'address' => sanitize($_POST['address'] ?? ''),
        'password' => $_POST['password'] ?? ''
    ];
    
    // Basic validation
    if (empty($registerData['full_name']) || empty($registerData['email']) || 
        empty($registerData['phone']) || empty($registerData['password'])) {
        $error_message = 'Please fill in all required fields';
    } elseif (strlen($registerData['password']) < 6) {
        $error_message = 'Password must be at least 6 characters long';
    } else {
        $result = registerUser($registerData);
        
        if ($result['success']) {
            $success_message = 'Registration successful! You can now login.';
        } else {
            $error_message = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Register - LUXE DINING</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-gold: #D4AF37;
            --dark-bg: #0A0A0A;
            --dark-card: #1A1A1A;
            --light-gray: #F8F8F8;
            --text-dark: #2C2C2C;
            --text-light: #FFFFFF;
            --border-light: #E5E5E5;
            --error-color: #DC3545;
            --success-color: #28A745;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--light-gray) 0%, #FFFFFF 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-dark);
            padding: 2rem;
        }

        .auth-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
            max-width: 900px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 600px;
        }

        .auth-form {
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-brand {
            background: var(--dark-bg);
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: var(--text-light);
        }

        .brand-logo {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-gold);
            margin-bottom: 1rem;
            letter-spacing: -2px;
        }

        .brand-subtitle {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }

        .brand-description {
            opacity: 0.7;
            line-height: 1.6;
        }

        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .form-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .form-subtitle {
            color: #666;
            font-size: 0.95rem;
        }

        .form-tabs {
            display: flex;
            margin-bottom: 2rem;
            background: var(--light-gray);
            border-radius: 10px;
            padding: 0.25rem;
        }

        .tab-btn {
            flex: 1;
            padding: 0.75rem;
            background: transparent;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            color: #666;
        }

        .tab-btn.active {
            background: white;
            color: var(--text-dark);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-content {
            display: none;
        }

        .form-content.active {
            display: block;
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

        .form-group input {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--border-light);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .submit-btn {
            width: 100%;
            background: var(--dark-bg);
            color: var(--text-light);
            border: none;
            padding: 1rem;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }

        .submit-btn:hover {
            background: var(--primary-gold);
            color: var(--dark-bg);
            transform: translateY(-2px);
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            text-align: center;
        }

        .alert-error {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: var(--error-color);
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: var(--success-color);
        }

        .back-link {
            text-align: center;
            margin-top: 1rem;
        }

        .back-link a {
            color: var(--primary-gold);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .back-link a:hover {
            color: var(--text-dark);
        }

        .guest-notice {
            background: rgba(13, 110, 253, 0.1);
            border: 1px solid rgba(13, 110, 253, 0.3);
            color: #0066CC;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            text-align: center;
        }

        @media (max-width: 768px) {
            .auth-container {
                grid-template-columns: 1fr;
                max-width: 400px;
            }

            .auth-brand {
                display: none;
            }

            .auth-form {
                padding: 2rem;
            }

            .form-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-form">
            <div class="form-header">
                <h1 class="form-title">Welcome Back</h1>
                <p class="form-subtitle">Sign in to your account or create a new one</p>
            </div>

            <div class="guest-notice">
                <strong>Guest Mode Available:</strong> You can browse our menu and place orders without creating an account. Login is optional for order tracking and saved preferences.
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <div class="form-tabs">
                <button class="tab-btn active" onclick="switchTab('login')">Login</button>
                <button class="tab-btn" onclick="switchTab('register')">Register</button>
            </div>

            <!-- Login Form -->
            <div class="form-content active" id="login-form">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="form-group">
                        <label for="login-email">Email Address</label>
                        <input type="email" id="login-email" name="email" required placeholder="Enter your email">
                    </div>
                    
                    <div class="form-group">
                        <label for="login-password">Password</label>
                        <input type="password" id="login-password" name="password" required placeholder="Enter your password">
                    </div>
                    
                    <button type="submit" class="submit-btn">Sign In</button>
                </form>
            </div>

            <!-- Register Form -->
            <div class="form-content" id="register-form">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="register">
                    
                    <div class="form-group">
                        <label for="register-name">Full Name *</label>
                        <input type="text" id="register-name" name="full_name" required placeholder="Enter your full name">
                    </div>
                    
                    <div class="form-group">
                        <label for="register-email">Email Address *</label>
                        <input type="email" id="register-email" name="email" required placeholder="Enter your email">
                    </div>
                    
                    <div class="form-group">
                        <label for="register-phone">Phone Number *</label>
                        <input type="tel" id="register-phone" name="phone" required placeholder="Enter your phone number">
                    </div>
                    
                    <div class="form-group">
                        <label for="register-address">Address (Optional)</label>
                        <input type="text" id="register-address" name="address" placeholder="Enter your address">
                    </div>
                    
                    <div class="form-group">
                        <label for="register-password">Password *</label>
                        <input type="password" id="register-password" name="password" required placeholder="Create a password (min. 6 characters)" minlength="6">
                    </div>
                    
                    <button type="submit" class="submit-btn">Create Account</button>
                </form>
            </div>

            <div class="back-link">
                <a href="index.php">← Continue as Guest</a>
            </div>
        </div>

        <div class="auth-brand">
            <div class="brand-logo">LUXE DINING</div>
            <div class="brand-subtitle">Premium Food Delivery</div>
            <div class="brand-description">
                Experience culinary excellence from the comfort of your home. 
                Join our community of food lovers and enjoy exclusive benefits, 
                order tracking, and personalized recommendations.
            </div>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            // Update tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector(`button[onclick="switchTab('${tab}')"]`).classList.add('active');

            // Update form content
            document.querySelectorAll('.form-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(tab + '-form').classList.add('active');

            // Update form title
            const title = document.querySelector('.form-title');
            const subtitle = document.querySelector('.form-subtitle');
            
            if (tab === 'login') {
                title.textContent = 'Welcome Back';
                subtitle.textContent = 'Sign in to your account';
            } else {
                title.textContent = 'Create Account';
                subtitle.textContent = 'Join our premium dining community';
            }
        }

        // Auto-focus first input when switching tabs
        document.addEventListener('DOMContentLoaded', function() {
            const activeForm = document.querySelector('.form-content.active');
            const firstInput = activeForm.querySelector('input[type="email"], input[type="text"]');
            if (firstInput) {
                firstInput.focus();
            }
        });

        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const requiredInputs = form.querySelectorAll('input[required]');
                let isValid = true;

                requiredInputs.forEach(input => {
                    if (!input.value.trim()) {
                        isValid = false;
                        input.style.borderColor = 'var(--error-color)';
                    } else {
                        input.style.borderColor = 'var(--border-light)';
                    }
                });

                // Password length validation for register form
                const passwordInput = form.querySelector('input[name="password"]');
                if (passwordInput && form.querySelector('input[name="full_name"]')) { // Register form
                    if (passwordInput.value.length < 6) {
                        isValid = false;
                        passwordInput.style.borderColor = 'var(--error-color)';
                    }
                }

                if (!isValid) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
