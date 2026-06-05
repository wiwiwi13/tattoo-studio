<?php
// api/master/upload-avatar.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'master') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $upload_dir = 'C:/xampp/htdocs/tattoo-studio/images/avatars/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($_FILES['avatar']['type'], $allowed_types)) {
        http_response_code(400);
        echo json_encode(["error" => "Разрешены только JPEG, PNG, GIF, WEBP"]);
        exit();
    }
    
    // Получаем старый аватар
    $query = "SELECT avatar_url FROM users WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user['user_id']);
    $stmt->execute();
    $old_avatar = $stmt->fetch();
    
    // Удаляем старый файл
    if ($old_avatar && $old_avatar['avatar_url']) {
        $old_path = 'C:/xampp/htdocs/tattoo-studio' . $old_avatar['avatar_url'];
        if (file_exists($old_path)) {
            unlink($old_path);
        }
    }
    
    $extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
    $filename = $user['user_id'] . '_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $filepath)) {
        $avatar_url = '/tattoo-studio/images/avatars/' . $filename;
        
        $query = "UPDATE users SET avatar_url = :avatar_url WHERE id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':avatar_url', $avatar_url);
        $stmt->bindParam(':user_id', $user['user_id']);
        $stmt->execute();
        
        echo json_encode([
            "success" => true, 
            "avatar_url" => $avatar_url . '?t=' . time(),
            "message" => "Аватар успешно обновлён"
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Ошибка загрузки файла"]);
    }
} else {
    http_response_code(400);
    echo json_encode(["error" => "Неверный запрос"]);
}
?>