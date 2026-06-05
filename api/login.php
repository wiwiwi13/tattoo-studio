<?php
require_once 'config/db.php';

$database = new Database();
$conn = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->email) || !isset($data->password)) {
    echo json_encode(["error" => "Email и пароль обязательны", "success" => false]);
    exit();
}

$query = "SELECT id, email, password_hash, role, full_name FROM users WHERE email = :email";
$stmt = $conn->prepare($query);
$stmt->bindParam(':email', $data->email);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $user = $stmt->fetch();
    
    if (password_verify($data->password, $user['password_hash'])) {
        // Создаем токен как base64 от JSON
        $payload = [
            'user_id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'name' => $user['full_name']
        ];
        $token = base64_encode(json_encode($payload));
        
        echo json_encode([
            "success" => true,
            "token" => $token,
            "user" => [
                "id" => $user['id'],
                "name" => $user['full_name'],
                "email" => $user['email'],
                "role" => $user['role']
            ]
        ]);
    } else {
        echo json_encode(["error" => "Неверный пароль", "success" => false]);
    }
} else {
    echo json_encode(["error" => "Пользователь не найден", "success" => false]);
}
?>