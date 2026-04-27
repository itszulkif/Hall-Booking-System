<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once 'db.php';
$db = (new Database())->getConnection();

$stmt = $db->query("SELECT * FROM categories ORDER BY id ASC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($categories as &$category) {
    $path = isset($category['image_path']) ? trim((string) $category['image_path']) : '';
    $category['description'] = isset($category['description']) ? (string) $category['description'] : '';
    $category['image_path'] = $path !== '' ? $path : null;
    // Keep frontend contract explicit for rendering URLs while preserving backward compatibility.
    $category['image_url'] = $category['image_path'];
}
unset($category);

echo json_encode($categories);
?>
