<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once 'db.php';
$db = (new Database())->getConnection();

$venue_id = isset($_GET['venue_id']) ? intval($_GET['venue_id']) : 0;

$stmt = $db->prepare("
    SELECT vs.id, vs.price, vs.detailed_info, s.name, s.icon, s.description
    FROM venue_services vs
    JOIN services s ON vs.service_id = s.id
    WHERE vs.venue_id = ?
");
$stmt->execute([$venue_id]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
