<?php
// api/public/portfolio.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();

$master_id = isset($_GET['master_id']) ? $_GET['master_id'] : null;
$style_id = isset($_GET['style_id']) ? $_GET['style_id'] : null;
$body_part_id = isset($_GET['body_part_id']) ? $_GET['body_part_id'] : null;
$search = isset($_GET['search']) ? $_GET['search'] : null;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

$query = "SELECT p.*, 
          u.full_name as master_name, 
          u.avatar_url as master_avatar,
          s.name as style_name,
          bp.name as body_part_name
          FROM portfolio p
          JOIN masters m ON p.master_id = m.id
          JOIN users u ON m.id = u.id
          JOIN styles s ON p.style_id = s.id
          JOIN body_parts bp ON p.body_part_id = bp.id
          WHERE 1=1";

if ($master_id) {
    $query .= " AND p.master_id = :master_id";
}
if ($style_id) {
    $query .= " AND p.style_id = :style_id";
}
if ($body_part_id) {
    $query .= " AND p.body_part_id = :body_part_id";
}
if ($search) {
    $query .= " AND (p.description LIKE :search OR u.full_name LIKE :search)";
}

$query .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";

$stmt = $conn->prepare($query);

if ($master_id) {
    $stmt->bindParam(':master_id', $master_id);
}
if ($style_id) {
    $stmt->bindParam(':style_id', $style_id);
}
if ($body_part_id) {
    $stmt->bindParam(':body_part_id', $body_part_id);
}
if ($search) {
    $searchParam = "%$search%";
    $stmt->bindParam(':search', $searchParam);
}
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$portfolio = $stmt->fetchAll();

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

foreach ($portfolio as &$item) {
    // Фото работы
    if (!empty($item['image_url'])) {
        if (strpos($item['image_url'], 'http') === 0) {
            // уже хороший URL
        }
        elseif (strpos($item['image_url'], '/tattoo-studio') === 0) {
            $item['image_url'] = 'http://localhost' . $item['image_url'];
        }
        elseif (strpos($item['image_url'], '/') === 0) {
            $item['image_url'] = 'http://localhost/tattoo-studio' . $item['image_url'];
        }
        else {
            $item['image_url'] = 'http://localhost/tattoo-studio/images/portfolio/' . $item['image_url'];
        }
    }
    
    // Аватар мастера
    if (!empty($item['master_avatar'])) {
        if (strpos($item['master_avatar'], 'http') === 0) {
            $item['master_avatar'] = $item['master_avatar'] . '?t=' . time();
        }
        elseif (strpos($item['master_avatar'], '/tattoo-studio') === 0) {
            $item['master_avatar'] = 'http://localhost' . $item['master_avatar'] . '?t=' . time();
        }
        elseif (strpos($item['master_avatar'], '/') === 0) {
            $item['master_avatar'] = 'http://localhost/tattoo-studio' . $item['master_avatar'] . '?t=' . time();
        }
        else {
            $item['master_avatar'] = 'http://localhost/tattoo-studio/images/avatars/' . $item['master_avatar'] . '?t=' . time();
        }
    }
}

echo json_encode([
    "success" => true, 
    "data" => $portfolio
]);
?>