<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/db.php';
$db = (new Database())->getConnection();
$uid = (int) $_SESSION['user_id'];

$userStmt = $db->prepare("SELECT id, full_name, email FROM users WHERE id = ? LIMIT 1");
$userStmt->execute([$uid]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid user session']);
    exit;
}

$bookingColumns = [];
try {
    $bookingColumns = $db->query("SHOW COLUMNS FROM bookings")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['error' => 'Unable to inspect bookings table']);
    exit;
}
$bookingColumnNames = [];
foreach ($bookingColumns as $col) {
    if (isset($col['Field'])) $bookingColumnNames[] = $col['Field'];
}
$hasAdvanceColumn = in_array('advance_payment', $bookingColumnNames, true);
$hasDiscountTypeColumn = in_array('discount_type', $bookingColumnNames, true);
$hasDiscountValueColumn = in_array('discount_value', $bookingColumnNames, true);
$hasDiscountAmountColumn = in_array('discount_amount', $bookingColumnNames, true);

$whereSql = '';
$params = [];
if (in_array('user_id', $bookingColumnNames, true)) {
    // Preferred path for migrated schemas.
    $whereSql = "b.user_id = ?";
    $params[] = $uid;
} else {
    // Legacy fallback: map bookings by contact details captured at booking time.
    $whereSql = "(b.contact_email = ? OR b.contact_name = ?)";
    $params[] = $user['email'];
    $params[] = $user['full_name'];
}

$advanceSelect = $hasAdvanceColumn
    ? "COALESCE(b.advance_payment, 0) AS advance_payment, (b.total_price - COALESCE(b.advance_payment, 0)) AS due_amount,"
    : "0 AS advance_payment, b.total_price AS due_amount,";
$discountSelect = ($hasDiscountTypeColumn && $hasDiscountValueColumn && $hasDiscountAmountColumn)
    ? "COALESCE(b.discount_type, '') AS discount_type, COALESCE(b.discount_value, 0) AS discount_value, COALESCE(b.discount_amount, 0) AS discount_amount,"
    : "'' AS discount_type, 0 AS discount_value, 0 AS discount_amount,";

$stmt = $db->prepare("
    SELECT b.id, b.booking_date, b.event_end_date, b.booking_time, b.guest_count, b.total_price, {$advanceSelect} {$discountSelect} b.status,
           b.contact_name, b.contact_email, b.contact_phone,
           c.name AS category_name, v.name AS venue_name, b.created_at
    FROM bookings b
    JOIN categories c ON c.id = b.category_id
    JOIN venues v ON v.id = b.venue_id
    WHERE {$whereSql}
    ORDER BY b.created_at DESC
");
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$addonStmt = $db->prepare("
    SELECT ba.booking_id, ao.name AS add_on_name, ba.price_applied
    FROM booking_add_ons ba
    JOIN add_ons ao ON ao.id = ba.add_on_id
    WHERE ba.booking_id = ?
    ORDER BY ao.name ASC
");

foreach ($rows as &$row) {
    $addonStmt->execute([(int) $row['id']]);
    $addons = $addonStmt->fetchAll(PDO::FETCH_ASSOC);
    $row['addons'] = $addons;
    $row['addons_total'] = array_reduce($addons, function ($sum, $a) {
        return $sum + (float) ($a['price_applied'] ?? 0);
    }, 0.0);
}
unset($row);

echo json_encode($rows);
