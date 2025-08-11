<?php
// reviews.php - Rating & Review System
require_once 'config.php';

// Add reviews table
/*
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    user_id INT,
    product_id INT,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review_text TEXT,
    food_rating INT CHECK (food_rating >= 1 AND food_rating <= 5),
    delivery_rating INT CHECK (delivery_rating >= 1 AND delivery_rating <= 5),
    service_rating INT CHECK (service_rating >= 1 AND service_rating <= 5),
    is_anonymous BOOLEAN DEFAULT FALSE,
    is_approved BOOLEAN DEFAULT TRUE,
    helpful_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_order_product (order_id, product_id)
);

CREATE TABLE review_helpful (
    id INT PRIMARY KEY AUTO_INCREMENT,
    review_id INT NOT NULL,
    user_id INT NOT NULL,
    is_helpful BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_review (review_id, user_id)
);

-- Update products table to include rating
ALTER TABLE products ADD COLUMN average_rating DECIMAL(3,2) DEFAULT 0.00;
ALTER TABLE products ADD COLUMN total_reviews INT DEFAULT 0;
*/

class ReviewSystem {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function canUserReview($order_id, $user_id = null) {
        // Check if order is delivered and not yet reviewed
        $stmt = $this->pdo->prepare("
            SELECT o.*, r.id as review_exists
            FROM orders o
            LEFT JOIN reviews r ON o.id = r.order_id AND r.user_id = ?
            WHERE o.id = ? AND o.status = 'delivered'
        ");
        $stmt->execute([$user_id, $order_id]);
        $result = $stmt->fetch();
        
        return $result && !$result['review_exists'];
    }
    
    public function submitReview($data) {
        $required_fields = ['order_id', 'rating', 'review_text'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                return ['success' => false, 'message' => "Field {$field} is required"];
            }
        }
        
        // Validate rating
        if ($data['rating'] < 1 || $data['rating'] > 5) {
            return ['success' => false, 'message' => 'Rating must be between 1 and 5'];
        }
        
        try {
            $this->pdo->beginTransaction();
            
            // Get order items for individual product reviews
            $stmt_items = $this->pdo->prepare("
                SELECT DISTINCT product_id, product_name 
                FROM order_items 
                WHERE order_id = ?
            ");
            $stmt_items->execute([$data['order_id']]);
            $items = $stmt_items->fetchAll();
            
            $stmt_review = $this->pdo->prepare("
                INSERT INTO reviews (
                    order_id, user_id, product_id, rating, review_text,
                    food_rating, delivery_rating, service_rating, is_anonymous
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            // Submit review for each product in the order
            foreach ($items as $item) {
                $stmt_review->execute([
                    $data['order_id'],
                    $data['user_id'] ?? null,
                    $item['product_id'],
                    $data['rating'],
                    sanitize($data['review_text']),
                    $data['food_rating'] ?? $data['rating'],
                    $data['delivery_rating'] ?? $data['rating'],
                    $data['service_rating'] ?? $data['rating'],
                    isset($data['is_anonymous']) ? $data['is_anonymous'] : false
                ]);
            }
            
            // Update product ratings
            $this->updateProductRatings($items);
            
            $this->pdo->commit();
            return ['success' => true, 'message' => 'Review submitted successfully'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => 'Failed to submit review: ' . $e->getMessage()];
        }
    }
    
    private function updateProductRatings($items) {
        foreach ($items as $item) {
            $stmt = $this->pdo->prepare("
                UPDATE products p
                SET 
                    average_rating = (
                        SELECT AVG(rating) 
                        FROM reviews 
                        WHERE product_id = p.id AND is_approved = TRUE
                    ),
                    total_reviews = (
                        SELECT COUNT(*) 
                        FROM reviews 
                        WHERE product_id = p.id AND is_approved = TRUE
                    )
                WHERE p.id = ?
            ");
            $stmt->execute([$item['product_id']]);
        }
    }
    
    public function getProductReviews($product_id, $limit = 10, $offset = 0) {
        $stmt = $this->pdo->prepare("
            SELECT r.*, u.full_name as user_name,
                   CASE WHEN r.is_anonymous = TRUE THEN 'Anonymous' 
                        ELSE u.full_name END as display_name
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            WHERE r.product_id = ? AND r.is_approved = TRUE
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$product_id, $limit, $offset]);
        return $stmt->fetchAll();
    }
    
    public function getReviewStats($product_id) {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total_reviews,
                AVG(rating) as average_rating,
                AVG(food_rating) as avg_food_rating,
                AVG(delivery_rating) as avg_delivery_rating,
                AVG(service_rating) as avg_service_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
            FROM reviews 
            WHERE product_id = ? AND is_approved = TRUE
        ");
        $stmt->execute([$product_id]);
        return $stmt->fetch();
    }
    
    public function markReviewHelpful($review_id, $user_id, $is_helpful = true) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO review_helpful (review_id, user_id, is_helpful) 
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE is_helpful = ?
            ");
            $stmt->execute([$review_id, $user_id, $is_helpful, $is_helpful]);
            
            // Update helpful count
            $stmt_update = $this->pdo->prepare("
                UPDATE reviews 
                SET helpful_count = (
                    SELECT COUNT(*) 
                    FROM review_helpful 
                    WHERE review_id = ? AND is_helpful = TRUE
                )
                WHERE id = ?
            ");
            $stmt_update->execute([$review_id, $review_id]);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}

// API endpoints
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $review_system = new ReviewSystem($pdo);
    
    switch ($_POST['action']) {
        case 'submit_review':
            $result = $review_system->submitReview($_POST);
            jsonResponse($result);
            break;
            
        case 'mark_helpful':
            $result = $review_system->markReviewHelpful(
                $_POST['review_id'], 
                $_POST['user_id'], 
                $_POST['is_helpful'] === 'true'
            );
            jsonResponse($result);
            break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $review_system = new ReviewSystem($pdo);
    
    if (isset($_GET['product_reviews'])) {
        $reviews = $review_system->getProductReviews(
            $_GET['product_id'],
            $_GET['limit'] ?? 10,
            $_GET['offset'] ?? 0
        );
        jsonResponse(['success' => true, 'data' => $reviews]);
    }
    
    if (isset($_GET['review_stats'])) {
        $stats = $review_system->getReviewStats($_GET['product_id']);
        jsonResponse(['success' => true, 'data' => $stats]);
    }
}
?>