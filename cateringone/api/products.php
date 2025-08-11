<?php
// api/products.php - Products API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $category = isset($_GET['category']) ? sanitize($_GET['category']) : null;
        
        $sql = "SELECT * FROM products WHERE is_available = TRUE";
        $params = [];
        
        if ($category && $category !== 'all') {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        
        $sql .= " ORDER BY category, name";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();
        
        // Format products for frontend
        $formatted_products = array_map(function($product) {
            return [
                'id' => (int)$product['id'],
                'name' => $product['name'],
                'description' => $product['description'],
                'price' => (float)$product['price'],
                'category' => $product['category'],
                'image' => $product['image'] ?: '🍽️',
                'is_available' => (bool)$product['is_available']
            ];
        }, $products);
        
        jsonResponse([
            'success' => true,
            'data' => $formatted_products,
            'count' => count($formatted_products)
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Add new product (admin only)
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            jsonResponse(['success' => false, 'message' => 'Invalid JSON data'], 400);
        }
        
        $required_fields = ['name', 'description', 'price', 'category'];
        foreach ($required_fields as $field) {
            if (!isset($input[$field]) || empty($input[$field])) {
                jsonResponse(['success' => false, 'message' => "Field '$field' is required"], 400);
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category, image) VALUES (?, ?, ?, ?, ?)");
        $result = $stmt->execute([
            sanitize($input['name']),
            sanitize($input['description']),
            (float)$input['price'],
            sanitize($input['category']),
            sanitize($input['image'] ?? '🍽️')
        ]);
        
        if ($result) {
            $product_id = $pdo->lastInsertId();
            jsonResponse([
                'success' => true,
                'message' => 'Product added successfully',
                'product_id' => $product_id
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Failed to add product'], 500);
        }
    }
    
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
?>