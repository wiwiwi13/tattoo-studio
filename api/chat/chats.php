<?php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

$user_id = $user['user_id'];

$query = "SELECT 
            c.id,
            CASE WHEN c.user1_id = :user_id THEN c.user2_id ELSE c.user1_id END as other_id,
            CASE WHEN c.user1_id = :user_id THEN u2.full_name ELSE u1.full_name END as other_name,
            CASE WHEN c.user1_id = :user_id THEN u2.role ELSE u1.role END as other_role,
            CASE WHEN c.user1_id = :user_id THEN u2.avatar_url ELSE u1.avatar_url END as other_avatar,
            (SELECT message FROM messages WHERE chat_id = c.id AND is_deleted = 0 ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT created_at FROM messages WHERE chat_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message_time,
            (SELECT COUNT(*) FROM messages WHERE chat_id = c.id AND sender_id != :user_id AND is_read = 0 AND is_deleted = 0) as unread_count
          FROM chats c
          JOIN users u1 ON c.user1_id = u1.id
          JOIN users u2 ON c.user2_id = u2.id
          WHERE c.user1_id = :user_id OR c.user2_id = :user_id
          ORDER BY last_message_time DESC";

$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$chats = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $chats]);
?>