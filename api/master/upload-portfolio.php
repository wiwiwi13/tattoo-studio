<?php
// api/master/upload-portfolio.php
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $style_id = isset($_POST['style_id']) ? $_POST['style_id'] : null;
    $body_part_id = isset($_POST['body_part_id']) ? $_POST['body_part_id'] : null;
    $description = isset($_POST['description']) ? $_POST['description'] : null;
    
    if (!$style_id || !$body_part_id) {
        echo json_encode(["error" => "style_id и body_part_id обязательны"]);
        exit();
    }
    
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(["error" => "Ошибка загрузки файла"]);
        exit();
    }
    
    // Путь для XAMPP
    $upload_dir = 'C:/xampp/htdocs/tattoo-studio/images/portfolio/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file = $_FILES['file'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $video_extensions = ['mp4', 'webm', 'mov', 'avi', 'mkv'];
    
    if (in_array($extension, $image_extensions)) {
        $file_type = 'image';
    } elseif (in_array($extension, $video_extensions)) {
        $file_type = 'video';
    } else {
        echo json_encode(["error" => "Неподдерживаемый формат. Используйте JPG, PNG, GIF, MP4"]);
        exit();
    }
    
    $filename = $master_id . '_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // URL для доступа через браузер
        $image_url = '/tattoo-studio/images/portfolio/' . $filename;
        
        $query = "INSERT INTO portfolio (master_id, style_id, body_part_id, image_url, file_type, description) 
                  VALUES (:master_id, :style_id, :body_part_id, :image_url, :file_type, :description)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':master_id', $master_id);
        $stmt->bindParam(':style_id', $style_id);
        $stmt->bindParam(':body_part_id', $body_part_id);
        $stmt->bindParam(':image_url', $image_url);
        $stmt->bindParam(':file_type', $file_type);
        $stmt->bindParam(':description', $description);
        
        if ($stmt->execute()) {
            echo json_encode([
                "success" => true,
                "message" => "Работа добавлена в портфолио",
                "file_url" => $image_url,
                "file_type" => $file_type
            ]);
        } else {
            echo json_encode(["error" => "Ошибка сохранения в базу данных"]);
        }
    } else {
        echo json_encode(["error" => "Ошибка сохранения файла на сервер"]);
    }
} else {
    echo json_encode(["error" => "Неверный метод запроса"]);
}
?>