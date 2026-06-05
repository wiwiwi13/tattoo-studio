<?php
require_once 'config/db.php';

$database = new Database();
$conn = $database->getConnection();

$master_id = isset($_GET['master_id']) ? $_GET['master_id'] : null;
$date = isset($_GET['date']) ? $_GET['date'] : null;

if (!$master_id) {
    http_response_code(400);
    echo json_encode(["error" => "master_id обязателен"]);
    exit();
}

$query = "SELECT * FROM time_slots WHERE master_id = :master_id AND is_available = 1";

if ($date) {
    $query .= " AND DATE(slot_datetime) = :date";
}

$query .= " ORDER BY slot_datetime";

$stmt = $conn->prepare($query);
$stmt->bindParam(':master_id', $master_id);

if ($date) {
    $stmt->bindParam(':date', $date);
}

$stmt->execute();
$slots = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $slots]);
?>