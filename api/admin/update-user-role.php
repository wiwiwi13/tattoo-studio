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

if (!isset($data->user_id) || !isset($data->role)) {
    http_response_code(400);
    echo json_encode(["error" => "Недостаточно данных"]);
    exit();
}

$conn->beginTransaction();

try {
    // Обновляем роль в users
    $query1 = "UPDATE users SET role = :role WHERE id = :user_id";
    $stmt1 = $conn->prepare($query1);
    $stmt1->bindParam(':role', $data->role);
    $stmt1->bindParam(':user_id', $data->user_id);
    $stmt1->execute();
    
    // Обновляем соответствующие таблицы
    if ($data->role === 'client') {
        $query2 = "INSERT IGNORE INTO clients (id, bonus_points, total_visits) VALUES (:user_id, 0, 0)";
        $stmt2 = $conn->prepare($query2);
        $stmt2->bindParam(':user_id', $data->user_id);
        $stmt2->execute();
    } elseif ($data->role === 'master') {
        $query2 = "INSERT IGNORE INTO masters (id, hourly_rate, specialization) VALUES (:user_id, 2500, '')";
        $stmt2 = $conn->prepare($query2);
        $stmt2->bindParam(':user_id', $data->user_id);
        $stmt2->execute();
    } elseif ($data->role === 'admin') {
        $query2 = "INSERT IGNORE INTO admins (id, access_level) VALUES (:user_id, 1)";
        $stmt2 = $conn->prepare($query2);
        $stmt2->bindParam(':user_id', $data->user_id);
        $stmt2->execute();
    }
    
    $conn->commit();
    echo json_encode(["success" => true, "message" => "Роль обновлена"]);
} catch (Exception $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode(["error" => "Ошибка при обновлении роли"]);
}
?>