<?php
// api/public/slots.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();

$master_id = isset($_GET['master_id']) ? $_GET['master_id'] : null;
$date = isset($_GET['date']) ? $_GET['date'] : null;

if (!$master_id) {
    echo json_encode(["success" => false, "error" => "master_id обязателен"]);
    exit();
}

try {
    $query = "SELECT ts.*, 
              CASE WHEN b.id IS NOT NULL THEN 1 ELSE 0 END as is_booked
              FROM time_slots ts
              LEFT JOIN bookings b ON b.master_id = ts.master_id 
                  AND DATE(b.booking_datetime) = DATE(ts.slot_datetime)
                  AND TIME(b.booking_datetime) = TIME(ts.slot_datetime)
                  AND b.status != 'cancelled'
              WHERE ts.master_id = :master_id AND ts.is_available = 1";
    
    if ($date) {
        $query .= " AND DATE(ts.slot_datetime) = :date";
    }
    
    $query .= " ORDER BY ts.slot_datetime";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':master_id', $master_id);
    
    if ($date) {
        $stmt->bindParam(':date', $date);
    }
    
    $stmt->execute();
    $slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $slots_by_date = [];
    foreach ($slots as $slot) {
        $slot_date = date('Y-m-d', strtotime($slot['slot_datetime']));
        if (!isset($slots_by_date[$slot_date])) {
            $slots_by_date[$slot_date] = [];
        }
        $slots_by_date[$slot_date][] = [
            'id' => $slot['id'],
            'time' => date('H:i', strtotime($slot['slot_datetime'])),
            'datetime' => $slot['slot_datetime'],
            'is_booked' => (bool)$slot['is_booked']
        ];
    }
    
    echo json_encode(["success" => true, "data" => $slots_by_date]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>