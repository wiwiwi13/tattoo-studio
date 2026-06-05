<?php
require_once 'config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Добавление в избранное
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->portfolio_id)) {
        http_response_code(400);
        echo json_encode(["error" => "portfolio_id обязателен"]);
        exit();
    }
    
    // Проверяем, что пользователь - клиент
    $query = "SELECT id FROM clients WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user['user_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        http_response_code(403);
        echo json_encode(["error" => "Только клиенты могут добавлять в избранное"]);
        exit();
    }
    
    $query = "INSERT INTO favorites (client_id, portfolio_id) VALUES (:client_id, :portfolio_id)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':client_id', $user['user_id']);
    $stmt->bindParam(':portfolio_id', $data->portfolio_id);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Добавлено в избранное"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Ошибка при добавлении"]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Получение избранного
    $query = "SELECT p.*, u.full_name as master_name, s.name as style_name
              FROM favorites f
              JOIN portfolio p ON f.portfolio_id = p.id
              JOIN masters m ON p.master_id = m.id
              JOIN users u ON m.id = u.id
              JOIN styles s ON p.style_id = s.id
              WHERE f.client_id = :client_id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':client_id', $user['user_id']);
    $stmt->execute();
    
    echo json_encode(["success" => true, "data" => $stmt->fetchAll()]);
}
?>