<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../../api/db.php';
$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$adminRole = $_SESSION['admin_role'] ?? 'super_admin';
$partnerVenueId = isset($_SESSION['partner_venue_id']) ? (int) $_SESSION['partner_venue_id'] : 0;

if ($adminRole === 'venue_partner' && $partnerVenueId < 1) {
    http_response_code(403);
    echo json_encode(['error' => 'No hall is assigned to this partner account.']);
    exit;
}

if ($method === 'GET') {
    $cat = isset($_GET['service_category_id']) ? (int) $_GET['service_category_id'] : 0;
    if ($adminRole === 'venue_partner') {
        if ($cat > 0) {
            $stmt = $db->prepare("
                SELECT DISTINCT ao.*, sc.name AS service_category_name
                FROM add_ons ao
                JOIN service_categories sc ON sc.id = ao.service_category_id
                JOIN venue_add_ons va ON va.add_on_id = ao.id
                WHERE va.venue_id = ? AND ao.service_category_id = ?
                ORDER BY ao.sort_order ASC, ao.id ASC
            ");
            $stmt->execute([$partnerVenueId, $cat]);
        } else {
            $stmt = $db->prepare("
                SELECT DISTINCT ao.*, sc.name AS service_category_name
                FROM add_ons ao
                JOIN service_categories sc ON sc.id = ao.service_category_id
                JOIN venue_add_ons va ON va.add_on_id = ao.id
                WHERE va.venue_id = ?
                ORDER BY sc.sort_order ASC, sc.id ASC, ao.sort_order ASC, ao.id ASC
            ");
            $stmt->execute([$partnerVenueId]);
        }
    } else {
        if ($cat > 0) {
            $stmt = $db->prepare("SELECT * FROM add_ons WHERE service_category_id = ? ORDER BY sort_order ASC, id ASC");
            $stmt->execute([$cat]);
        } else {
            $stmt = $db->query("
                SELECT ao.*, sc.name AS service_category_name
                FROM add_ons ao
                JOIN service_categories sc ON sc.id = ao.service_category_id
                ORDER BY sc.sort_order ASC, sc.id ASC, ao.sort_order ASC, ao.id ASC
            ");
        }
    }
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: [];

    if (($data['action'] ?? '') === 'delete') {
        $id = (int) ($data['id'] ?? 0);
        if ($id < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid add-on id']);
            exit;
        }
        try {
            $db->beginTransaction();
            if ($adminRole === 'venue_partner') {
                $owned = $db->prepare("SELECT 1 FROM venue_add_ons WHERE venue_id = ? AND add_on_id = ? LIMIT 1");
                $owned->execute([$partnerVenueId, $id]);
                if (!$owned->fetchColumn()) {
                    $db->rollBack();
                    http_response_code(403);
                    echo json_encode(['error' => 'You can only delete add-ons assigned to your hall.']);
                    exit;
                }
            }
            // Support legacy schemas where FK cascade may be missing.
            $db->prepare("DELETE FROM venue_add_ons WHERE add_on_id = ?")->execute([$id]);
            $stmt = $db->prepare("DELETE FROM add_ons WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() < 1) {
                $db->rollBack();
                http_response_code(404);
                echo json_encode(['error' => 'Add-on not found']);
                exit;
            }
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            http_response_code(500);
            echo json_encode(['error' => 'Could not delete add-on.']);
            exit;
        }
        echo json_encode(['success' => true]);
        exit;
    }

    $id = array_key_exists('id', $data) && $data['id'] !== '' && $data['id'] !== null
        ? (int) $data['id']
        : null;
    $service_category_id = (int) ($data['service_category_id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $price = isset($data['price']) ? (float) $data['price'] : 0;
    $sort_order = isset($data['sort_order']) ? (int) $data['sort_order'] : 0;

    if ($service_category_id < 1 || $name === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Category and name are required']);
        exit;
    }

    try {
        if ($id) {
            if ($adminRole === 'venue_partner') {
                $owned = $db->prepare("SELECT 1 FROM venue_add_ons WHERE venue_id = ? AND add_on_id = ? LIMIT 1");
                $owned->execute([$partnerVenueId, $id]);
                if (!$owned->fetchColumn()) {
                    http_response_code(403);
                    echo json_encode(['error' => 'You can only edit add-ons assigned to your hall.']);
                    exit;
                }
            }
            $stmt = $db->prepare("UPDATE add_ons SET service_category_id=?, name=?, description=?, price=?, sort_order=? WHERE id=?");
            $stmt->execute([$service_category_id, $name, $description, $price, $sort_order, $id]);
            if ($adminRole === 'venue_partner') {
                $db->prepare("INSERT INTO venue_add_ons (venue_id, add_on_id, price) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE price = VALUES(price)")
                    ->execute([$partnerVenueId, $id, $price]);
            }
        } else {
            $iconCol = $db->query("SHOW COLUMNS FROM add_ons WHERE Field = 'icon'")->fetch(PDO::FETCH_ASSOC);
            $iconVal = null;
            if ($iconCol) {
                $iconVal = strtoupper((string) ($iconCol['Null'] ?? '')) === 'YES' ? null : '';
            }
            if ($iconCol) {
                $stmt = $db->prepare("INSERT INTO add_ons (service_category_id, name, description, price, sort_order, icon) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$service_category_id, $name, $description, $price, $sort_order, $iconVal]);
            } else {
                $stmt = $db->prepare("INSERT INTO add_ons (service_category_id, name, description, price, sort_order) VALUES (?,?,?,?,?)");
                $stmt->execute([$service_category_id, $name, $description, $price, $sort_order]);
            }
            if ($adminRole === 'venue_partner') {
                $newId = (int) $db->lastInsertId();
                $db->prepare("INSERT INTO venue_add_ons (venue_id, add_on_id, price) VALUES (?, ?, ?)")
                    ->execute([$partnerVenueId, $newId, $price]);
            }
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Could not save add-on.']);
        exit;
    }
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
