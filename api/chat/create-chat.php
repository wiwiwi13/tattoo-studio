<?php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

$data = json_decode(file_get_contents("php://input"));
$other_user_id = (int)$data->other_user_id;
$current_user_id = $user['user_id'];

if ($current_user_id === $other_user_id) {
    echo json_encode(["success" => false, "error" => "Нельзя создать чат с самим собой"]);
    exit();
}

$check = "SELECT id FROM chats WHERE (user1_id = :uid1 AND user2_id = :uid2) OR (user1_id = :uid2 AND user2_id = :uid1)";
$stmt = $conn->prepare($check);
$stmt->bindParam(':uid1', $current_user_id);
$stmt->bindParam(':uid2', $other_user_id);
$stmt->execute();
$existing = $stmt->fetch();

if ($existing) {
    echo json_encode(["success" => true, "chat_id" => $existing['id']]);
    exit();
}

$query = "INSERT INTO chats (user1_id, user2_id, created_at) VALUES (:uid1, :uid2, NOW())";
$stmt = $conn->prepare($query);
$stmt->bindParam(':uid1', $current_user_id);
$stmt->bindParam(':uid2', $other_user_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "chat_id" => $conn->lastInsertId()]);
} else {
    echo json_encode(["success" => false, "error" => "Не удалось создать чат"]);
}
?>