<?php
require_once '../config/db.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$database = new Database();
$conn = $database->getConnection();

$master_id = isset($_GET['master_id']) ? (int)$_GET['master_id'] : null;

try {
    if ($master_id) {
        $query = "SELECT COALESCE(AVG(r.rating), 0) as rating, COUNT(r.id) as count
                  FROM reviews r
                  JOIN bookings b ON r.booking_id = b.id
                  WHERE b.master_id = :master_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':master_id', $master_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(["success" => true, "data" => $result]);
    } else {
        $query = "SELECT m.id as master_id, COALESCE(AVG(r.rating), 0) as rating, COUNT(r.id) as count
                  FROM masters m
                  LEFT JOIN bookings b ON m.id = b.master_id
                  LEFT JOIN reviews r ON b.id = r.booking_id
                  GROUP BY m.id";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $ratings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($ratings as $rating) {
            $result[$rating['master_id']] = [
                'rating' => round($rating['rating'], 1),
                'count' => (int)$rating['count']
            ];
        }
        echo json_encode(["success" => true, "data" => $result]);
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>