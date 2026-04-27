<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once 'db.php';
$db = (new Database())->getConnection();

$venue_id = isset($_GET['venue_id']) ? intval($_GET['venue_id']) : 0;
if (!$venue_id) {
    echo json_encode(['categories' => []]);
    exit;
}

$stmt = $db->prepare("
    SELECT
        sc.id AS category_id,
        sc.name AS category_name,
        sc.description AS category_description,
        sc.sort_order AS category_sort,
        ao.id,
        ao.name,
        ao.description,
        vao.price
    FROM venue_add_ons vao
    INNER JOIN add_ons ao ON ao.id = vao.add_on_id
    INNER JOIN service_categories sc ON sc.id = ao.service_category_id
    WHERE vao.venue_id = ?
    ORDER BY sc.sort_order ASC, sc.id ASC, ao.sort_order ASC, ao.id ASC
");
$stmt->execute([$venue_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$byCat = [];
foreach ($rows as $row) {
    $cid = (int) $row['category_id'];
    if (!isset($byCat[$cid])) {
        $byCat[$cid] = [
            'id' => $cid,
            'name' => $row['category_name'],
            'description' => $row['category_description'],
            'add_ons' => [],
        ];
    }
    $byCat[$cid]['add_ons'][] = [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'description' => $row['description'],
        'price' => (float) $row['price'],
    ];
}

echo json_encode(['categories' => array_values($byCat)]);
