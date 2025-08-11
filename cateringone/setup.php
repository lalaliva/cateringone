<?php
// setup.php - Database Setup and Sample Data
require_once 'config.php';

try {
    // Create database if not exists
    $pdo_temp = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo_temp->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo_temp = null;

    // Create tables
    $sql_products = "
    CREATE TABLE IF NOT EXISTS products (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        category ENUM('appetizer', 'main', 'dessert', 'beverage') NOT NULL,
        image VARCHAR(255),
        is_available BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql_orders = "
    CREATE TABLE IF NOT EXISTS orders (
        id INT PRIMARY KEY AUTO_INCREMENT,
        order_code VARCHAR(50) UNIQUE NOT NULL,
        customer_name VARCHAR(255) NOT NULL,
        customer_phone VARCHAR(50) NOT NULL,
        customer_address TEXT NOT NULL,
        notes TEXT,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'confirmed', 'preparing', 'on_delivery', 'delivered', 'cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql_order_items = "
    CREATE TABLE IF NOT EXISTS order_items (
        id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        product_name VARCHAR(255) NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql_admin_users = "
    CREATE TABLE IF NOT EXISTS admin_users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        role ENUM('admin', 'manager') DEFAULT 'admin',
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    // Execute table creation
    $pdo->exec($sql_products);
    $pdo->exec($sql_orders);
    $pdo->exec($sql_order_items);
    $pdo->exec($sql_admin_users);

    // Insert sample products
    $sample_products = [
        ['Wagyu Beef Tenderloin', 'Premium Japanese wagyu with truffle sauce and seasonal vegetables', 450000, 'main', '🥩'],
        ['Pan-Seared Lobster', 'Fresh Atlantic lobster with saffron butter and microgreens', 380000, 'main', '🦞'],
        ['Caviar Tasting Plate', 'Selection of three finest caviars with traditional accompaniments', 650000, 'appetizer', '🐟'],
        ['Foie Gras Terrine', 'House-made foie gras with brioche and fig compote', 280000, 'appetizer', '🍖'],
        ['Chocolate Soufflé', 'Warm Belgian chocolate soufflé with vanilla bean ice cream', 120000, 'dessert', '🍫'],
        ['Crème Brûlée', 'Classic French vanilla custard with caramelized sugar', 95000, 'dessert', '🍮'],
        ['Dom Pérignon 2012', 'Vintage champagne with exceptional complexity and elegance', 2500000, 'beverage', '🍾'],
        ['Single Malt Whiskey', '25-year aged Scottish single malt with tasting notes', 450000, 'beverage', '🥃'],
        ['Oysters Rockefeller', 'Fresh oysters baked with spinach, herbs, and hollandaise', 180000, 'appetizer', '🦪'],
        ['Truffle Risotto', 'Creamy arborio rice with black truffle shavings and parmesan', 320000, 'main', '🍚'],
        ['Tiramisu', 'Classic Italian dessert with mascarpone and coffee', 85000, 'dessert', '🍰'],
        ['Vintage Wine Selection', 'Curated selection of premium wines by our sommelier', 850000, 'beverage', '🍷']
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO products (name, description, price, category, image) VALUES (?, ?, ?, ?, ?)");
    foreach ($sample_products as $product) {
        $stmt->execute($product);
    }

    // Create default admin user
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt_admin = $pdo->prepare("INSERT IGNORE INTO admin_users (username, password, full_name, email) VALUES (?, ?, ?, ?)");
    $stmt_admin->execute(['admin', $admin_password, 'Administrator', 'admin@luxedining.com']);

    echo "✅ Database setup completed successfully!<br>";
    echo "📊 Sample data inserted<br>";
    echo "👤 Default admin created: username = 'admin', password = 'admin123'<br>";
    echo "<br><a href='index.php'>Go to Website</a> | <a href='admin/login.php'>Admin Login</a>";

} catch(PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
?>