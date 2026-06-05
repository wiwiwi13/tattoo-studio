<?php
require_once 'config/db.php';

$database = new Database();
$conn = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->master_id) || !isset($data->style_id) || !isset($data->body_part_id)) {
    http_response_code(400);
    echo json_encode(["error" => "Недостаточно параметров"]);
    exit();
}

// Получаем ставку мастера
$master_query = "SELECT hourly_rate FROM masters WHERE id = :master_id";
$stmt = $conn->prepare($master_query);
$stmt->bindParam(':master_id', $data->master_id);
$stmt->execute();
$master = $stmt->fetch();

// Получаем коэффициент стиля (для простоты используем фиксированные значения)
$style_coeff = 1.0;
switch($data->style_id) {
    case 1: $style_coeff = 1.2; break; // Реализм
    case 2: $style_coeff = 1.0; break; // Графика
    case 3: $style_coeff = 0.9; break; // Олдскул
    default: $style_coeff = 1.0;
}

// Получаем коэффициент части тела
$body_query = "SELECT complexity_factor FROM body_parts WHERE id = :body_part_id";
$stmt = $conn->prepare($body_query);
$stmt->bindParam(':body_part_id', $data->body_part_id);
$stmt->execute();
$body_part = $stmt->fetch();
$body_coeff = $body_part['complexity_factor'];

// Определяем время работы
$hours = 0;
switch($data->complexity_level ?? 'medium') {
    case 'low': $hours = 2.5; break;
    case 'medium': $hours = 5; break;
    case 'high': $hours = 8.5; break;
    default: $hours = 5;
}

// Рассчитываем стоимость
$base_price = $master['hourly_rate'] * $hours;
$final_price = $base_price * $style_coeff * $body_coeff;

// Корректировка по размеру
if (isset($data->size_sq_cm) && $data->size_sq_cm > 0) {
    $size_factor = max(0.7, min(1.5, $data->size_sq_cm / 100));
    $final_price = $final_price * $size_factor;
}

$final_price = max(3000, round($final_price / 500) * 500);
$deposit = min(5000, max(2000, round($final_price * 0.3 / 500) * 500));

echo json_encode([
    "success" => true,
    "estimated_price" => $final_price,
    "deposit_amount" => $deposit,
    "hours" => $hours
]);
?>