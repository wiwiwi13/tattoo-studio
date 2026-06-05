<?php
// api/master/my-portfolio.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'master') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$master_id = $user['user_id'];

$query = "SELECT p.*, s.name as style_name, bp.name as body_part_name
          FROM portfolio p
          JOIN styles s ON p.style_id = s.id
          JOIN body_parts bp ON p.body_part_id = bp.id
          WHERE p.master_id = :master_id
          ORDER BY p.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bindParam(':master_id', $master_id);
$stmt->execute();
$portfolio = $stmt->fetchAll();

// Формируем правильные URL для фото
foreach ($portfolio as &$item) {
    if (!empty($item['image_url'])) {
        // Если путь уже содержит http
        if (strpos($item['image_url'], 'http') === 0) {
            // уже хороший URL
        } 
        // Если путь начинается с /tattoo-studio
        elseif (strpos($item['image_url'], '/tattoo-studio') === 0) {
            $item['image_url'] = 'http://localhost' . $item['image_url'];
        }
        // Если путь начинается с /
        elseif (strpos($item['image_url'], '/') === 0) {
            $item['image_url'] = 'http://localhost/tattoo-studio' . $item['image_url'];
        }
        // Если просто имя файла
        else {
            $item['image_url'] = 'http://localhost/tattoo-studio/images/portfolio/' . $item['image_url'];
        }
    }
}

echo json_encode(["success" => true, "data" => $portfolio]);
?>