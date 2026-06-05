<?php
require_once 'config/db.php';

$database = new Database();
$conn = $database->getConnection();

$query = "SELECT * FROM styles ORDER BY name";
$stmt = $conn->prepare($query);
$stmt->execute();
$styles = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $styles]);
?>