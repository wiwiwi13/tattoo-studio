<?php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

$user_id = $user['user_id'];
$chat_id = isset($_GET['chat_id']) ? (int)$_GET['chat_id'] : 0;

if ($chat_id) {
    $query = "UPDATE messages SET is_read = 1 WHERE chat_id = :chat_id AND sender_id != :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':chat_id', $chat_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
}

echo json_encode(["success" => true]);
?>