<?php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

$chat_id = isset($_POST['chat_id']) ? (int)$_POST['chat_id'] : 0;

if (!$chat_id) {
    echo json_encode(["error" => "chat_id обязателен"]);
    exit();
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["error" => "Ошибка загрузки файла"]);
    exit();
}

$upload_dir = dirname(__DIR__, 2) . '/uploads/chat/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$file = $_FILES['file'];
$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

$image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$video_extensions = ['mp4', 'webm', 'mov'];

if (in_array($extension, $image_extensions)) {
    $file_type = 'image';
} elseif (in_array($extension, $video_extensions)) {
    $file_type = 'video';
} else {
    $file_type = 'document';
}

$filename = $user['user_id'] . '_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
$filepath = $upload_dir . $filename;
$file_url = '/uploads/chat/' . $filename;

if (move_uploaded_file($file['tmp_name'], $filepath)) {
    $query = "INSERT INTO messages (chat_id, sender_id, file_url, file_type, created_at) VALUES (:chat_id, :sender_id, :file_url, :file_type, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':chat_id', $chat_id);
    $stmt->bindParam(':sender_id', $user['user_id']);
    $stmt->bindParam(':file_url', $file_url);
    $stmt->bindParam(':file_type', $file_type);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "file_url" => $file_url, "file_type" => $file_type]);
    } else {
        echo json_encode(["error" => "Ошибка сохранения"]);
    }
} else {
    echo json_encode(["error" => "Ошибка сохранения файла"]);
}
?>