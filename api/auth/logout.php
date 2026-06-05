<?php
// api/auth/logout.php
header('Content-Type: application/json');

// Просто успешный ответ (токен удаляется на клиенте)
echo json_encode([
    "success" => true,
    "message" => "Вы вышли из системы"
]);
?>