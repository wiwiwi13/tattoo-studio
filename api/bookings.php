<?php
require_once 'config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    
    // Проверяем, что пользователь - клиент
    $query = "SELECT id FROM clients WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user['user_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        http_response_code(403);
        echo json_encode(["error" => "Только клиенты могут создавать записи", "success" => false]);
        exit();
    }
    
    // ПРОВЕРЯЕМ ОБЯЗАТЕЛЬНЫЕ ПОЛЯ
    if (!isset($data->master_id) || !isset($data->booking_datetime)) {
        http_response_code(400);
        echo json_encode(["error" => "Не указан мастер или дата", "success" => false]);
        exit();
    }
    
    // Получаем ставку мастера для расчёта
    $master_query = "SELECT hourly_rate FROM masters WHERE id = :master_id";
    $stmt = $conn->prepare($master_query);
    $stmt->bindParam(':master_id', $data->master_id);
    $stmt->execute();
    $master = $stmt->fetch();
    
    if (!$master) {
        http_response_code(400);
        echo json_encode(["error" => "Мастер не найден", "success" => false]);
        exit();
    }
    
    // Определяем часы в зависимости от сложности
    $hours = 0;
    switch($data->complexity_level ?? 'medium') {
        case 'low': $hours = 2.5; break;
        case 'medium': $hours = 5; break;
        case 'high': $hours = 8.5; break;
        default: $hours = 5;
    }
    
    // Рассчитываем примерную стоимость
    $estimated_price = $master['hourly_rate'] * $hours;
    
    // ВСТАВКА ЗАПИСИ
    $query = "INSERT INTO bookings (
        client_id, 
        master_id, 
        style_id, 
        body_part_id, 
        size_sq_cm, 
        complexity_level, 
        reference_image_url, 
        estimated_price, 
        booking_datetime, 
        status,
        created_at
    ) VALUES (
        :client_id, 
        :master_id, 
        :style_id, 
        :body_part_id, 
        :size_sq_cm, 
        :complexity_level, 
        :reference_image_url, 
        :estimated_price, 
        :booking_datetime, 
        'pending',
        NOW()
    )";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':client_id', $user['user_id']);
    $stmt->bindParam(':master_id', $data->master_id);
    $stmt->bindParam(':style_id', $data->style_id);
    $stmt->bindParam(':body_part_id', $data->body_part_id);
    $stmt->bindParam(':size_sq_cm', $data->size_sq_cm);
    $stmt->bindParam(':complexity_level', $data->complexity_level);
    $stmt->bindParam(':reference_image_url', $data->reference_image_url);
    $stmt->bindParam(':estimated_price', $estimated_price);
    $stmt->bindParam(':booking_datetime', $data->booking_datetime);
    
    if ($stmt->execute()) {
        $booking_id = $conn->lastInsertId();
        
        // Создаём депозит (30% от стоимости, но не менее 2000 и не более 5000)
        $deposit_amount = min(5000, max(2000, round($estimated_price * 0.3 / 500) * 500));
        
        $deposit_query = "INSERT INTO deposits (booking_id, amount) VALUES (:booking_id, :amount)";
        $deposit_stmt = $conn->prepare($deposit_query);
        $deposit_stmt->bindParam(':booking_id', $booking_id);
        $deposit_stmt->bindParam(':amount', $deposit_amount);
        $deposit_stmt->execute();
        
        echo json_encode([
            "success" => true, 
            "booking_id" => $booking_id,
            "deposit_amount" => $deposit_amount,
            "message" => "Запись создана"
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Ошибка при создании записи", "success" => false]);
    }
}
?>