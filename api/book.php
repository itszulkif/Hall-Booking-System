<?php
session_start();
// CORS + session-cookie safe headers (prevents client-side "Network error")
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    header("Access-Control-Allow-Origin: " . $origin);
}
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once 'db.php';
require_once 'booking_helpers.php';
$db = (new Database())->getConnection();
$data = json_decode(file_get_contents("php://input"));

$customerUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$adminId = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;

if (!$customerUserId && !$adminId) {
    http_response_code(401);
    echo json_encode(["message" => "Please log in before making a booking."]);
    exit;
}

$contact_name = '';
$contact_email = '';
$contact_phone = '';
$bookingUserId = null;

if ($customerUserId) {
    $stmt = $db->prepare("SELECT id, full_name, email, phone FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$customerUserId]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$u) {
        http_response_code(401);
        echo json_encode(["message" => "Your session is invalid. Please sign in again."]);
        exit;
    }
    $contact_name = $u['full_name'];
    $contact_email = $u['email'];
    $contact_phone = trim((string) ($u['phone'] ?? ''));
    if ($contact_phone === '') {
        $contact_phone = 'Not provided';
    }
    $bookingUserId = $customerUserId;
} else {
    $stmt = $db->prepare("SELECT id, username FROM admins WHERE id = ? LIMIT 1");
    $stmt->execute([$adminId]);
    $a = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$a) {
        http_response_code(401);
        echo json_encode(["message" => "Your session is invalid. Please sign in again."]);
        exit;
    }
    $uname = (string) ($a['username'] ?? '');
    $contact_name = $uname !== '' ? $uname : 'Admin';
    $contact_email = $uname !== '' ? ($uname . '@booking.local') : 'admin@booking.local';
    $contact_phone = 'Staff account';
}

if (
    empty($data->category_id) ||
    empty($data->booking_date) ||
    empty($data->booking_time) ||
    empty($data->guest_count) ||
    empty($data->venue_id) ||
    !isset($data->total_price)
) {
    http_response_code(400);
    echo json_encode(["message" => "Unable to create booking. Data is incomplete."]);
    exit;
}

$venue_id = (int) $data->venue_id;
$vstmt = $db->prepare("SELECT id FROM venues WHERE id = ? AND is_active = 1");
$vstmt->execute([$venue_id]);
if (!$vstmt->fetchColumn()) {
    http_response_code(400);
    echo json_encode(["message" => "Selected hall is not available."]);
    exit;
}

$rangeStart = $data->booking_date;
$event_end_date = $rangeStart;
$rangeEnd = $rangeStart;
$requestedShift = isset($data->booking_shift) ? trim((string) $data->booking_shift) : null;
$requestedTime = isset($data->booking_time) ? trim((string) $data->booking_time) : null;

if (!empty($data->event_end_date) && $data->event_end_date !== $data->booking_date) {
    http_response_code(400);
    echo json_encode(["message" => "Only one-day bookings are allowed."]);
    exit;
}

$startDt = date_create($rangeStart);
$endDt = date_create($rangeEnd);
if (!$startDt || !$endDt || $endDt < $startDt) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid booking date range."]);
    exit;
}
if (venue_has_confirmed_booking_overlap($db, $venue_id, $rangeStart, $rangeEnd, null, $requestedShift, $requestedTime)) {
    http_response_code(409);
    echo json_encode(["message" => "This hall is already booked for the selected shift. Please choose a different shift or another hall."]);
    exit;
}

$venuePriceStmt = $db->prepare("SELECT price FROM venues WHERE id = ? LIMIT 1");
$venuePriceStmt->execute([$venue_id]);
$venueBasePrice = (float) ($venuePriceStmt->fetchColumn() ?: 0);

$addonIds = [];
if (!empty($data->addons) && is_array($data->addons)) {
    $addonIds = array_values(array_unique(array_map('intval', $data->addons)));
    $addonIds = array_values(array_filter($addonIds, fn($id) => $id > 0));
}
$addonsTotal = 0.0;
if (!empty($addonIds)) {
    $priceStmt = $db->prepare("SELECT price FROM venue_add_ons WHERE venue_id = ? AND add_on_id = ?");
    foreach ($addonIds as $addOnId) {
        $priceStmt->execute([$venue_id, $addOnId]);
        $p = $priceStmt->fetchColumn();
        if ($p !== false) {
            $addonsTotal += (float) $p;
        }
    }
}
$computedTotal = $venueBasePrice + $addonsTotal;

$bookingColumns = [];
try {
    $bookingColumns = $db->query("SHOW COLUMNS FROM bookings")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(["message" => "Unable to inspect bookings table."]);
    exit;
}
$bookingColumnNames = [];
foreach ($bookingColumns as $col) {
    if (isset($col['Field'])) $bookingColumnNames[] = $col['Field'];
}

$insertCols = [
    'category_id',
    'booking_date',
    'event_end_date',
    'booking_time',
    'guest_count',
    'venue_id',
    'total_price',
    'contact_name',
    'contact_email',
    'contact_phone',
];
if (in_array('user_id', $bookingColumnNames, true)) {
    array_unshift($insertCols, 'user_id');
}
if (in_array('status', $bookingColumnNames, true)) {
    $insertCols[] = 'status';
}
if (in_array('booking_shift', $bookingColumnNames, true)) {
    $insertCols[] = 'booking_shift';
}

$placeholders = rtrim(str_repeat('?,', count($insertCols)), ',');

$values = [];
foreach ($insertCols as $c) {
    switch ($c) {
        case 'user_id':
            $values[] = $bookingUserId;
            break;
        case 'category_id':
            $values[] = $data->category_id;
            break;
        case 'booking_date':
            $values[] = $data->booking_date;
            break;
        case 'event_end_date':
            $values[] = $event_end_date;
            break;
        case 'booking_time':
            $values[] = $data->booking_time;
            break;
        case 'booking_shift':
            $values[] = $requestedShift;
            break;
        case 'guest_count':
            $values[] = $data->guest_count;
            break;
        case 'venue_id':
            $values[] = $venue_id;
            break;
        case 'total_price':
            $values[] = $computedTotal;
            break;
        case 'contact_name':
            $values[] = $contact_name;
            break;
        case 'contact_email':
            $values[] = $contact_email;
            break;
        case 'contact_phone':
            $values[] = $contact_phone;
            break;
        case 'status':
            $values[] = 'pending';
            break;
        default:
            // Shouldn't happen, but keep it safe
            http_response_code(503);
            echo json_encode(["message" => "Unable to create booking. Unsupported column: {$c}."]);
            exit;
    }
}

$query = "INSERT INTO bookings (" . implode(', ', $insertCols) . ")
          VALUES ($placeholders)";

try {
    $stmt = $db->prepare($query);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(["message" => "Unable to prepare bookings insert."]);
    exit;
}

if ($stmt->execute($values)) {
    $booking_id = $db->lastInsertId();

    if (!empty($addonIds)) {
        $priceStmt = $db->prepare("SELECT price FROM venue_add_ons WHERE venue_id = ? AND add_on_id = ?");
        $ins = $db->prepare("INSERT INTO booking_add_ons (booking_id, add_on_id, price_applied) VALUES (?, ?, ?)");
        foreach ($addonIds as $add_on_id) {
            $priceStmt->execute([$venue_id, $add_on_id]);
            $p = $priceStmt->fetchColumn();
            if ($p !== false) {
                $ins->execute([$booking_id, $add_on_id, $p]);
            }
        }
    }

    http_response_code(201);
    echo json_encode(["message" => "Booking was created.", "booking_id" => $booking_id]);
} else {
    http_response_code(503);
    echo json_encode(["message" => "Unable to create booking."]);
}
