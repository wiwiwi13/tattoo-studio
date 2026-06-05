<?php
require_once 'config/db.php';

$database = new Database();
$conn = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->email) || !isset($data->password) || !isset($data->full_name)) {
    http_response_code(400);
    echo json_encode(["error" => "Все поля обязательны", "success" => false]);
    exit();
}

// Проверка существования пользователя
$check = "SELECT id FROM users WHERE email = :email";
$stmt = $conn->prepare($check);
$stmt->bindParam(':email', $data->email);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    http_response_code(400);
    echo json_encode(["error" => "Email уже зарегистрирован", "success" => false]);
    exit();
}

// Хеширование пароля
$password_hash = password_hash($data->password, PASSWORD_DEFAULT);
$role = $data->role ?? 'client';

$query = "INSERT INTO users (email, password_hash, role, full_name, phone) VALUES (:email, :password, :role, :full_name, :phone)";
$stmt = $conn->prepare($query);
$stmt->bindParam(':email', $data->email);
$stmt->bindParam(':password', $password_hash);
$stmt->bindParam(':role', $role);
$stmt->bindParam(':full_name', $data->full_name);
$stmt->bindParam(':phone', $data->phone);

if ($stmt->execute()) {
    $user_id = $conn->lastInsertId();
    
    // Создаем запись в clients
    if ($role === 'client') {
        $client_query = "INSERT INTO clients (id, bonus_points, total_visits) VALUES (:id, 0, 0)";
        $client_stmt = $conn->prepare($client_query);
        $client_stmt->bindParam(':id', $user_id);
        $client_stmt->execute();
    }
    
    echo json_encode(["success" => true, "message" => "Регистрация успешна"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка регистрации", "success" => false]);
}
?>