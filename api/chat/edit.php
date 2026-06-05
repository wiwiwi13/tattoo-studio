<?php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

$data = json_decode(file_get_contents("php://input"));

$message_id = (int)$data->message_id;
$message = trim($data->message);
$user_id = $user['user_id'];

$query = "UPDATE messages SET message = :message, edited_at = NOW() WHERE id = :message_id AND sender_id = :user_id AND is_deleted = 0";
$stmt = $conn->prepare($query);
$stmt->bindParam(':message', $message);
$stmt->bindParam(':message_id', $message_id);
$stmt->bindParam(':user_id', $user_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false]);
}
?>