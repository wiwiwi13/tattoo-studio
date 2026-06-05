<?php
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

if (!isset($data->master_id)) {
    http_response_code(400);
    echo json_encode(["error" => "master_id обязателен"]);
    exit();
}

$conn->beginTransaction();

try {
    // Удаляем портфолио мастера
    $query1 = "DELETE FROM portfolio WHERE master_id = :master_id";
    $stmt1 = $conn->prepare($query1);
    $stmt1->bindParam(':master_id', $data->master_id);
    $stmt1->execute();
    
    // Удаляем слоты мастера
    $query2 = "DELETE FROM time_slots WHERE master_id = :master_id";
    $stmt2 = $conn->prepare($query2);
    $stmt2->bindParam(':master_id', $data->master_id);
    $stmt2->execute();
    
    // Удаляем мастера
    $query3 = "DELETE FROM masters WHERE id = :master_id";
    $stmt3 = $conn->prepare($query3);
    $stmt3->bindParam(':master_id', $data->master_id);
    $stmt3->execute();
    
    // Обновляем роль пользователя на client
    $query4 = "UPDATE users SET role = 'client' WHERE id = :master_id";
    $stmt4 = $conn->prepare($query4);
    $stmt4->bindParam(':master_id', $data->master_id);
    $stmt4->execute();
    
    $conn->commit();
    echo json_encode(["success" => true, "message" => "Мастер удален"]);
} catch (Exception $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode(["error" => "Ошибка при удалении мастера"]);
}
?>