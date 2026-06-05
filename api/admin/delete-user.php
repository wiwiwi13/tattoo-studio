<?php
// api/admin/delete-user.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->user_id)) {
    http_response_code(400);
    echo json_encode(["error" => "user_id обязателен"]);
    exit();
}

$user_id = $data->user_id;

// Нельзя удалить самого себя
if ($user_id == $user['user_id']) {
    http_response_code(400);
    echo json_encode(["error" => "Нельзя удалить самого себя"]);
    exit();
}

$conn->beginTransaction();

try {
    // Удаляем связанные записи (каскадно удалятся из-за FOREIGN KEY)
    $query = "DELETE FROM users WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    $conn->commit();
    echo json_encode(["success" => true, "message" => "Пользователь удален"]);
} catch (Exception $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode(["error" => "Ошибка при удалении пользователя"]);
}
?>