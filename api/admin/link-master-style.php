<?php
// api/admin/link-master-style.php
require_once '../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->master_id) || !isset($data->style_id)) {
    http_response_code(400);
    echo json_encode(["error" => "master_id и style_id обязательны"]);
    exit();
}

try {
    // Проверяем, существует ли таблица master_styles
    $checkTable = "SHOW TABLES LIKE 'master_styles'";
    $tableExists = $conn->query($checkTable)->rowCount() > 0;
    
    if (!$tableExists) {
        $createTable = "CREATE TABLE IF NOT EXISTS master_styles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            master_id INT NOT NULL,
            style_id INT NOT NULL,
            is_approved BOOLEAN DEFAULT TRUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE,
            FOREIGN KEY (style_id) REFERENCES styles(id) ON DELETE CASCADE,
            UNIQUE KEY unique_master_style (master_id, style_id)
        )";
        $conn->exec($createTable);
    }
    
    // Проверяем, существует ли уже связь
    $check = "SELECT id FROM master_styles WHERE master_id = :master_id AND style_id = :style_id";
    $stmt = $conn->prepare($check);
    $stmt->bindParam(':master_id', $data->master_id);
    $stmt->bindParam(':style_id', $data->style_id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        $query = "INSERT INTO master_styles (master_id, style_id, is_approved) VALUES (:master_id, :style_id, 1)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':master_id', $data->master_id);
        $stmt->bindParam(':style_id', $data->style_id);
        $stmt->execute();
        echo json_encode(["success" => true, "message" => "Стиль привязан к мастеру"]);
    } else {
        echo json_encode(["success" => true, "message" => "Стиль уже привязан к мастеру"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>