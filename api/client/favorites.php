<?php
// api/client/favorites.php
require_once '../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'client') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен. Только для клиентов."]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$client_id = $user['user_id'];

if ($method === 'GET') {
    // Получение избранного - ОБЯЗАТЕЛЬНО добавляем file_type и file_url
    $query = "SELECT p.id, p.image_url, p.file_type, p.description, p.created_at,
              u.full_name as master_name, 
              s.name as style_name, 
              bp.name as body_part_name
              FROM favorites f
              JOIN portfolio p ON f.portfolio_id = p.id
              JOIN masters m ON p.master_id = m.id
              JOIN users u ON m.id = u.id
              JOIN styles s ON p.style_id = s.id
              JOIN body_parts bp ON p.body_part_id = bp.id
              WHERE f.client_id = :client_id
              ORDER BY f.added_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->execute();
    $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(["success" => true, "data" => $favorites]);
    
} elseif ($method === 'POST') {
    // Добавление в избранное
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->portfolio_id)) {
        http_response_code(400);
        echo json_encode(["error" => "portfolio_id обязателен"]);
        exit();
    }
    
    // Проверяем, существует ли уже в избранном
    $check = "SELECT id FROM favorites WHERE client_id = :client_id AND portfolio_id = :portfolio_id";
    $stmt = $conn->prepare($check);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->bindParam(':portfolio_id', $data->portfolio_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(["success" => false, "message" => "Уже в избранном"]);
        exit();
    }
    
    // Добавляем
    $query = "INSERT INTO favorites (client_id, portfolio_id, added_at) VALUES (:client_id, :portfolio_id, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->bindParam(':portfolio_id', $data->portfolio_id);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Добавлено в избранное"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Ошибка при добавлении в избранное"]);
    }
    
} elseif ($method === 'DELETE') {
    // Удаление из избранного
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->portfolio_id)) {
        http_response_code(400);
        echo json_encode(["error" => "portfolio_id обязателен"]);
        exit();
    }
    
    $query = "DELETE FROM favorites WHERE client_id = :client_id AND portfolio_id = :portfolio_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->bindParam(':portfolio_id', $data->portfolio_id);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Удалено из избранного"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Ошибка при удалении из избранного"]);
    }
}
?>