<?php
// api/admin/update-booking.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->booking_id) || !isset($data->status)) {
    http_response_code(400);
    echo json_encode(["error" => "Недостаточно данных"]);
    exit();
}

$conn->beginTransaction();

try {
    // Получаем текущий статус и сумму заказа
    $query = "SELECT status, estimated_price FROM bookings WHERE id = :booking_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':booking_id', $data->booking_id);
    $stmt->execute();
    $booking = $stmt->fetch();
    
    if (!$booking) {
        throw new Exception("Запись не найдена");
    }
    
    $old_status = $booking['status'];
    $new_status = $data->status;
    $price = $booking['estimated_price'];
    
    // Обновляем статус заказа
    $query = "UPDATE bookings SET status = :status WHERE id = :booking_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':status', $new_status);
    $stmt->bindParam(':booking_id', $data->booking_id);
    $stmt->execute();
    
    // Если статус изменился на "completed" - добавляем сумму в выручку
    // Если статус меняется с "completed" на другой - вычитаем сумму
    if ($new_status === 'completed' && $old_status !== 'completed') {
        // Добавляем в общую выручку (можно создать отдельную таблицу или поле в clients)
        $client_query = "UPDATE clients SET total_spent = COALESCE(total_spent, 0) + :price, total_visits = total_visits + 1 
                         WHERE id = (SELECT client_id FROM bookings WHERE id = :booking_id)";
        $stmt2 = $conn->prepare($client_query);
        $stmt2->bindParam(':price', $price);
        $stmt2->bindParam(':booking_id', $data->booking_id);
        $stmt2->execute();
    } elseif ($old_status === 'completed' && $new_status !== 'completed') {
        // Вычитаем из общей выручки
        $client_query = "UPDATE clients SET total_spent = COALESCE(total_spent, 0) - :price, total_visits = total_visits - 1 
                         WHERE id = (SELECT client_id FROM bookings WHERE id = :booking_id)";
        $stmt2 = $conn->prepare($client_query);
        $stmt2->bindParam(':price', $price);
        $stmt2->bindParam(':booking_id', $data->booking_id);
        $stmt2->execute();
    }
    
    $conn->commit();
    echo json_encode(["success" => true, "message" => "Статус обновлен"]);
} catch (Exception $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>