<?php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

$user_id = $user['user_id'];

$query = "SELECT COUNT(*) as total FROM messages m
          JOIN chats c ON m.chat_id = c.id
          WHERE (c.user1_id = :user_id OR c.user2_id = :user_id)
          AND m.sender_id != :user_id AND m.is_read = 0 AND m.is_deleted = 0";

$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$result = $stmt->fetch();

echo json_encode(["success" => true, "unread_count" => (int)$result['total']]);
?>