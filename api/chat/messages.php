<?php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

$user_id = $user['user_id'];
$chat_id = isset($_GET['chat_id']) ? (int)$_GET['chat_id'] : 0;

if (!$chat_id) {
    echo json_encode(["success" => false, "error" => "chat_id обязателен"]);
    exit();
}

// Помечаем как прочитанные ВСЕ сообщения в этом чате от других пользователей
$update = "UPDATE messages SET is_read = 1 WHERE chat_id = :chat_id AND sender_id != :user_id";
$stmt = $conn->prepare($update);
$stmt->bindParam(':chat_id', $chat_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

// Получаем сообщения
$query = "SELECT * FROM messages WHERE chat_id = :chat_id ORDER BY created_at ASC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':chat_id', $chat_id);
$stmt->execute();
$messages = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $messages]);
?>