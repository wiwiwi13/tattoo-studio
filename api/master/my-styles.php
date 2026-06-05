<?php
// api/master/my-styles.php
require_once '../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'master') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$master_id = $user['user_id'];

try {
    // Создаём таблицу master_styles если не существует
    $conn->exec("CREATE TABLE IF NOT EXISTS master_styles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        master_id INT NOT NULL,
        style_id INT NOT NULL,
        is_approved BOOLEAN DEFAULT TRUE,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_master_style (master_id, style_id),
        FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE,
        FOREIGN KEY (style_id) REFERENCES styles(id) ON DELETE CASCADE
    )");
    
    // Получаем стили мастера
    $query = "SELECT s.id, s.name, s.complexity_factor 
              FROM master_styles ms
              JOIN styles s ON ms.style_id = s.id
              WHERE ms.master_id = :master_id
              ORDER BY s.name";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':master_id', $master_id);
    $stmt->execute();
    $styles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(["success" => true, "data" => $styles]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage(), "data" => []]);
}
?>