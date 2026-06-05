<?php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

$data = json_decode(file_get_contents("php://input"));

$chat_id = (int)$data->chat_id;
$message = trim($data->message);
$user_id = $user['user_id'];

$query = "INSERT INTO messages (chat_id, sender_id, message, created_at) VALUES (:chat_id, :user_id, :message, NOW())";
$stmt = $conn->prepare($query);
$stmt->bindParam(':chat_id', $chat_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':message', $message);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message_id" => $conn->lastInsertId()]);
} else {
    echo json_encode(["success" => false]);
}
?>