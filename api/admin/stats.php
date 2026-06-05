<?php
// api/admin/stats.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

// Всего записей
$query1 = "SELECT COUNT(*) as total FROM bookings";
$stmt1 = $conn->prepare($query1);
$stmt1->execute();
$totalBookings = $stmt1->fetch()['total'];

// Всего клиентов
$query2 = "SELECT COUNT(*) as total FROM clients";
$stmt2 = $conn->prepare($query2);
$stmt2->execute();
$totalClients = $stmt2->fetch()['total'];

// Общая выручка (сумма выполненных заказов)
$query3 = "SELECT SUM(estimated_price) as total FROM bookings WHERE status = 'completed'";
$stmt3 = $conn->prepare($query3);
$stmt3->execute();
$totalRevenue = $stmt3->fetch()['total'] ?? 0;

echo json_encode([
    "success" => true,
    "data" => [
        "total_bookings" => $totalBookings,
        "total_clients" => $totalClients,
        "total_revenue" => $totalRevenue
    ]
]);
?>