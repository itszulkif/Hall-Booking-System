<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once 'db.php';
$db = (new Database())->getConnection();
try {
    $db->exec("CREATE TABLE IF NOT EXISTS venue_event_categories (
        venue_id INT NOT NULL,
        category_id INT NOT NULL,
        PRIMARY KEY (venue_id, category_id),
        FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Throwable $e) {
    // Keep API resilient on restricted DB permissions.
}

$category_id = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
$start_date = isset($_GET['start_date']) ? trim((string) $_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? trim((string) $_GET['end_date']) : '';
$guest_count = isset($_GET['guest_count']) ? (int) $_GET['guest_count'] : 0;
$booking_shift = isset($_GET['booking_shift']) ? strtolower(trim((string) $_GET['booking_shift'])) : '';

$hasBookingShift = false;
try {
    $hasBookingShift = (bool) $db->query("SHOW COLUMNS FROM bookings WHERE Field = 'booking_shift'")->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $hasBookingShift = false;
}

$sql = "SELECT v.* FROM venues v WHERE v.is_active = 1";
$params = [];

if ($category_id > 0) {
    $sql .= " AND (
        v.category_id = ?
        OR EXISTS (
            SELECT 1 FROM venue_event_categories vec
            WHERE vec.venue_id = v.id AND vec.category_id = ?
        )
    )";
    $params[] = $category_id;
    $params[] = $category_id;
}

if ($guest_count > 0) {
    $sql .= " AND v.capacity >= ?";
    $params[] = $guest_count;
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
    if ($booking_shift === 'morning' || $booking_shift === 'evening') {
        if ($hasBookingShift) {
            $sql .= " AND NOT EXISTS (
                SELECT 1 FROM bookings b
                WHERE b.venue_id = v.id
                AND b.status = 'confirmed'
                AND b.booking_date = ?
                AND (
                    LOWER(COALESCE(b.booking_shift, '')) = ?
                    OR (
                        COALESCE(b.booking_shift, '') = ''
                        AND (
                            (? = 'morning' AND HOUR(b.booking_time) < 12)
                            OR (? = 'evening' AND HOUR(b.booking_time) >= 12)
                        )
                    )
                )
            )";
            $params[] = $start_date;
            $params[] = $booking_shift;
            $params[] = $booking_shift;
            $params[] = $booking_shift;
        } else {
            $sql .= " AND NOT EXISTS (
                SELECT 1 FROM bookings b
                WHERE b.venue_id = v.id
                AND b.status = 'confirmed'
                AND b.booking_date = ?
                AND (
                    (? = 'morning' AND HOUR(b.booking_time) < 12)
                    OR (? = 'evening' AND HOUR(b.booking_time) >= 12)
                )
            )";
            $params[] = $start_date;
            $params[] = $booking_shift;
            $params[] = $booking_shift;
        }
    } else {
        $sql .= " AND NOT EXISTS (
            SELECT 1 FROM bookings b
            WHERE b.venue_id = v.id
            AND b.status = 'confirmed'
            AND b.booking_date = ?
        )";
        $params[] = $start_date;
    }
}

$sql .= " ORDER BY v.id ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$venues = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($venues as &$v) {
    $imgStmt = $db->prepare("SELECT image_path FROM venue_images WHERE venue_id = ? ORDER BY id ASC");
    $imgStmt->execute([$v['id']]);
    $images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
    $v['images'] = $images;
    $featured = !empty($v['featured_image']) ? $v['featured_image'] : null;
    $v['image_url'] = $featured ?: (count($images) > 0 ? $images[0] : null);
    $v['gallery'] = $images;
    if ($featured && !in_array($featured, $images, true)) {
        $v['gallery'] = array_merge([$featured], $images);
    }
    $v['highlights'] = ['Up to ' . $v['capacity'] . ' guests'];
}
unset($v);

echo json_encode($venues, JSON_UNESCAPED_SLASHES);
