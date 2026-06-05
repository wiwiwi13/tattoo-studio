<?php
// api/public/masters.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();

$master_id = isset($_GET['master_id']) ? $_GET['master_id'] : null;

try {
    if ($master_id) {
        $query = "SELECT m.*, u.full_name, u.email, u.phone, u.avatar_url,
                  (SELECT GROUP_CONCAT(DISTINCT s.name SEPARATOR ', ') 
                   FROM portfolio p 
                   JOIN styles s ON p.style_id = s.id 
                   WHERE p.master_id = m.id) as work_styles
                  FROM masters m 
                  JOIN users u ON m.id = u.id 
                  WHERE m.id = :master_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':master_id', $master_id);
    } else {
        $query = "SELECT m.*, u.full_name, u.email, u.phone, u.avatar_url,
                  (SELECT GROUP_CONCAT(DISTINCT s.name SEPARATOR ', ') 
                   FROM portfolio p 
                   JOIN styles s ON p.style_id = s.id 
                   WHERE p.master_id = m.id) as work_styles
                  FROM masters m 
                  JOIN users u ON m.id = u.id 
                  ORDER BY u.full_name";
        $stmt = $conn->prepare($query);
    }
    
    $stmt->execute();
    $masters = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(["success" => true, "data" => $masters]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>