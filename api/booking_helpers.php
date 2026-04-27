<?php
/**
 * Confirmed bookings block a venue for the same date + shift.
 * Morning and evening can coexist on the same date.
 *
 * @param string $rangeStart Y-m-d requested booking date
 * @param string $rangeEnd   Unused (kept for backward-compatible callers)
 * @param string|null $requestedShift morning|evening (optional)
 * @param string|null $requestedTime  HH:MM:SS (optional fallback to derive shift)
 */
function venue_has_confirmed_booking_overlap(
    PDO $db,
    int $venueId,
    string $rangeStart,
    string $rangeEnd,
    ?int $excludeBookingId = null,
    ?string $requestedShift = null,
    ?string $requestedTime = null
): bool {
    if ($rangeStart === '') {
        return false;
    }

    $requestedShiftNorm = normalize_booking_shift($requestedShift, $requestedTime);
    if ($requestedShiftNorm === null) {
        // Backward-compatible fallback: if caller gives no shift/time, preserve strict day lock behavior.
        if ($excludeBookingId !== null) {
            $stmt = $db->prepare(
                "SELECT 1 FROM bookings b
                 WHERE b.venue_id = ?
                 AND b.status = 'confirmed'
                 AND b.id != ?
                 AND b.booking_date = ?
                 LIMIT 1"
            );
            $stmt->execute([$venueId, $excludeBookingId, $rangeStart]);
        } else {
            $stmt = $db->prepare(
                "SELECT 1 FROM bookings b
                 WHERE b.venue_id = ?
                 AND b.status = 'confirmed'
                 AND b.booking_date = ?
                 LIMIT 1"
            );
            $stmt->execute([$venueId, $rangeStart]);
        }
        return (bool) $stmt->fetchColumn();
    }

    static $hasBookingShift = null;
    if ($hasBookingShift === null) {
        try {
            $hasBookingShift = (bool) $db->query("SHOW COLUMNS FROM bookings WHERE Field = 'booking_shift'")->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $hasBookingShift = false;
        }
    }

    $shiftSelect = $hasBookingShift ? "b.booking_shift" : "NULL AS booking_shift";
    $sql = "SELECT {$shiftSelect}, b.booking_time
            FROM bookings b
            WHERE b.venue_id = ?
              AND b.status = 'confirmed'
              AND b.booking_date = ?";
    $params = [$venueId, $rangeStart];
    if ($excludeBookingId !== null) {
        $sql .= " AND b.id != ?";
        $params[] = $excludeBookingId;
    }
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $existingShift = normalize_booking_shift(
            $row['booking_shift'] ?? null,
            $row['booking_time'] ?? null
        );
        if ($existingShift !== null && $existingShift === $requestedShiftNorm) {
            return true;
        }
    }

    return false;
}

function normalize_booking_shift($shift, $time): ?string
{
    $raw = strtolower(trim((string) ($shift ?? '')));
    if ($raw === 'morning' || $raw === 'evening') {
        return $raw;
    }
    $timeRaw = trim((string) ($time ?? ''));
    if ($timeRaw === '') {
        return null;
    }
    $h = (int) explode(':', $timeRaw)[0];
    return $h < 12 ? 'morning' : 'evening';
}
