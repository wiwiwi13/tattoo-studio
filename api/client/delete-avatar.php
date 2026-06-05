<?php
// api/client/delete-avatar.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'client' && $user['role'] !== 'master') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

// Получаем текущий аватар
$query = "SELECT avatar_url FROM users WHERE id = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user['user_id']);
$stmt->execute();
$current = $stmt->fetch();

if ($current && $current['avatar_url']) {
    // Удаляем файл
    $file_path = 'C:/xampp/htdocs/tattoo-studio' . $current['avatar_url'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }
    
    // Очищаем поле в БД
    $query = "UPDATE users SET avatar_url = NULL WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user['user_id']);
    $stmt->execute();
    
    echo json_encode(["success" => true, "message" => "Аватар удалён"]);
} else {
    echo json_encode(["success" => false, "error" => "Аватар не установлен"]);
}
?>