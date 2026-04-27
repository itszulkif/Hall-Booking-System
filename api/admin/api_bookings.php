<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../../api/db.php';
require_once '../../api/booking_helpers.php';
$db = (new Database())->getConnection();
$adminRole = $_SESSION['admin_role'] ?? 'super_admin';
$partnerVenueId = isset($_SESSION['partner_venue_id']) ? (int) $_SESSION['partner_venue_id'] : 0;
$hasBookingShiftColumn = false;
try {
    $hasBookingShiftColumn = (bool) $db->query("SHOW COLUMNS FROM bookings WHERE Field = 'booking_shift'")->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $hasBookingShiftColumn = false;
}

function ensure_booking_admin_columns(PDO $db): void
{
    $hasAdvance = (bool) $db->query("SHOW COLUMNS FROM bookings WHERE Field = 'advance_payment'")->fetch(PDO::FETCH_ASSOC);
    if (!$hasAdvance) {
        $db->exec("ALTER TABLE bookings ADD COLUMN advance_payment DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total_price");
    }
    $hasDiscountType = (bool) $db->query("SHOW COLUMNS FROM bookings WHERE Field = 'discount_type'")->fetch(PDO::FETCH_ASSOC);
    if (!$hasDiscountType) {
        $db->exec("ALTER TABLE bookings ADD COLUMN discount_type VARCHAR(20) NULL AFTER advance_payment");
    }
    $hasDiscountValue = (bool) $db->query("SHOW COLUMNS FROM bookings WHERE Field = 'discount_value'")->fetch(PDO::FETCH_ASSOC);
    if (!$hasDiscountValue) {
        $db->exec("ALTER TABLE bookings ADD COLUMN discount_value DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER discount_type");
    }
    $hasDiscountAmount = (bool) $db->query("SHOW COLUMNS FROM bookings WHERE Field = 'discount_amount'")->fetch(PDO::FETCH_ASSOC);
    if (!$hasDiscountAmount) {
        $db->exec("ALTER TABLE bookings ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER discount_value");
    }
}

ensure_booking_admin_columns($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $sql = "
        SELECT b.*, c.name as category_name, v.name as venue_name,
        (b.total_price - COALESCE(b.advance_payment, 0)) AS due_amount,
        (SELECT COUNT(*) FROM booking_add_ons WHERE booking_id = b.id) as services_count
        FROM bookings b
        JOIN categories c ON b.category_id = c.id
        JOIN venues v ON b.venue_id = v.id
    ";
    if ($adminRole === 'venue_partner') {
        if ($partnerVenueId < 1) {
            echo json_encode([]);
            exit;
        }
        $sql .= " WHERE b.venue_id = ? ";
        $stmt = $db->prepare($sql . " ORDER BY b.created_at DESC");
        $stmt->execute([$partnerVenueId]);
    } else {
        $stmt = $db->query($sql . " ORDER BY b.created_at DESC");
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $addonStmt = $db->prepare("
        SELECT ao.name AS add_on_name, ba.price_applied
        FROM booking_add_ons ba
        JOIN add_ons ao ON ao.id = ba.add_on_id
        WHERE ba.booking_id = ?
        ORDER BY ao.name ASC
    ");
    foreach ($rows as &$row) {
        $addonStmt->execute([(int) $row['id']]);
        $services = $addonStmt->fetchAll(PDO::FETCH_ASSOC);
        $row['services'] = $services;
        $row['services_count'] = count($services);
    }
    unset($row);

    echo json_encode($rows);
    exit;
}
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $data['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($data['id'] ?? 0);
        if ($adminRole === 'venue_partner') {
            $stmt = $db->prepare("DELETE FROM bookings WHERE id = ? AND venue_id = ?");
            $stmt->execute([$id, $partnerVenueId]);
        } else {
            $stmt = $db->prepare("DELETE FROM bookings WHERE id = ?");
            $stmt->execute([$id]);
        }
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'confirm') {
        $id = (int) ($data['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid booking id']);
            exit;
        }
        try {
            $db->beginTransaction();
            $lockFields = $hasBookingShiftColumn
                ? "id, venue_id, booking_date, event_end_date, booking_shift, booking_time, status"
                : "id, venue_id, booking_date, event_end_date, NULL AS booking_shift, booking_time, status";
            if ($adminRole === 'venue_partner') {
                $stmt = $db->prepare("SELECT {$lockFields} FROM bookings WHERE id = ? AND venue_id = ? FOR UPDATE");
                $stmt->execute([$id, $partnerVenueId]);
            } else {
                $stmt = $db->prepare("SELECT {$lockFields} FROM bookings WHERE id = ? FOR UPDATE");
                $stmt->execute([$id]);
            }
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $db->rollBack();
                http_response_code(404);
                echo json_encode(['error' => 'Booking not found']);
                exit;
            }
            if (($row['status'] ?? '') === 'confirmed') {
                $db->commit();
                echo json_encode(['success' => true, 'already' => true]);
                exit;
            }
            $start = $row['booking_date'];
            $end = !empty($row['event_end_date']) ? $row['event_end_date'] : $row['booking_date'];
            if (venue_has_confirmed_booking_overlap(
                $db,
                (int) $row['venue_id'],
                $start,
                $end,
                $id,
                (string) ($row['booking_shift'] ?? ''),
                (string) ($row['booking_time'] ?? '')
            )) {
                $db->rollBack();
                http_response_code(409);
                echo json_encode(['error' => 'This hall already has a confirmed booking for that shift and date.']);
                exit;
            }
            $db->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?")->execute([$id]);
            $db->commit();
            echo json_encode(['success' => true]);
            exit;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            http_response_code(500);
            echo json_encode(['error' => 'Could not confirm booking.']);
            exit;
        }
    }

    if ($action === 'update_status') {
        $id = (int) ($data['id'] ?? 0);
        $status = strtolower(trim((string) ($data['status'] ?? '')));
        $allowed = ['pending', 'in_progress', 'payment_pending', 'completed', 'cancelled', 'confirmed'];
        if ($id < 1 || !in_array($status, $allowed, true)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid status update payload']);
            exit;
        }
        if ($adminRole === 'venue_partner') {
            $stmt = $db->prepare("UPDATE bookings SET status = ? WHERE id = ? AND venue_id = ?");
            $stmt->execute([$status, $id, $partnerVenueId]);
        } else {
            $stmt = $db->prepare("UPDATE bookings SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
        }
        if ($stmt->rowCount() < 1) {
            http_response_code(404);
            echo json_encode(['error' => 'Booking not found']);
            exit;
        }
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'update_advance') {
        $id = (int) ($data['id'] ?? 0);
        $advance = isset($data['advance_payment']) ? (float) $data['advance_payment'] : -1;
        if ($id < 1 || $advance < 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid advance payment payload']);
            exit;
        }

        if ($adminRole === 'venue_partner') {
            $s = $db->prepare("SELECT id, total_price FROM bookings WHERE id = ? AND venue_id = ? LIMIT 1");
            $s->execute([$id, $partnerVenueId]);
        } else {
            $s = $db->prepare("SELECT id, total_price FROM bookings WHERE id = ? LIMIT 1");
            $s->execute([$id]);
        }
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            http_response_code(404);
            echo json_encode(['error' => 'Booking not found']);
            exit;
        }

        $total = (float) ($row['total_price'] ?? 0);
        if ($advance > $total) $advance = $total;

        if ($adminRole === 'venue_partner') {
            $stmt = $db->prepare("UPDATE bookings SET advance_payment = ? WHERE id = ? AND venue_id = ?");
            $stmt->execute([$advance, $id, $partnerVenueId]);
        } else {
            $stmt = $db->prepare("UPDATE bookings SET advance_payment = ? WHERE id = ?");
            $stmt->execute([$advance, $id]);
        }
        echo json_encode(['success' => true, 'advance_payment' => $advance, 'due_amount' => max(0, $total - $advance)]);
        exit;
    }

    if ($action === 'update_pricing') {
        $id = (int) ($data['id'] ?? 0);
        $discountType = strtolower(trim((string) ($data['discount_type'] ?? '')));
        $discountValue = isset($data['discount_value']) ? (float) $data['discount_value'] : -1;
        if ($id < 1 || !in_array($discountType, ['percent', 'fixed'], true) || $discountValue < 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid discount payload']);
            exit;
        }

        if ($adminRole === 'venue_partner') {
            $s = $db->prepare("SELECT id, total_price, advance_payment, discount_amount FROM bookings WHERE id = ? AND venue_id = ? LIMIT 1");
            $s->execute([$id, $partnerVenueId]);
        } else {
            $s = $db->prepare("SELECT id, total_price, advance_payment, discount_amount FROM bookings WHERE id = ? LIMIT 1");
            $s->execute([$id]);
        }
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            http_response_code(404);
            echo json_encode(['error' => 'Booking not found']);
            exit;
        }

        $currentTotal = (float) ($row['total_price'] ?? 0);
        $existingDiscountAmount = max(0, (float) ($row['discount_amount'] ?? 0));
        $baseTotal = max(0, $currentTotal + $existingDiscountAmount);
        $computedDiscountAmount = $discountType === 'percent'
            ? (($baseTotal * min(100, $discountValue)) / 100)
            : $discountValue;
        $computedDiscountAmount = min($baseTotal, max(0, $computedDiscountAmount));
        $newTotal = max(0, $baseTotal - $computedDiscountAmount);
        $advance = min((float) ($row['advance_payment'] ?? 0), $newTotal);

        if ($adminRole === 'venue_partner') {
            $u = $db->prepare("UPDATE bookings SET total_price = ?, advance_payment = ?, discount_type = ?, discount_value = ?, discount_amount = ? WHERE id = ? AND venue_id = ?");
            $u->execute([$newTotal, $advance, $discountType, $discountValue, $computedDiscountAmount, $id, $partnerVenueId]);
        } else {
            $u = $db->prepare("UPDATE bookings SET total_price = ?, advance_payment = ?, discount_type = ?, discount_value = ?, discount_amount = ? WHERE id = ?");
            $u->execute([$newTotal, $advance, $discountType, $discountValue, $computedDiscountAmount, $id]);
        }

        echo json_encode([
            'success' => true,
            'total_price' => $newTotal,
            'advance_payment' => $advance,
            'due_amount' => max(0, $newTotal - $advance),
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount_amount' => $computedDiscountAmount,
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
