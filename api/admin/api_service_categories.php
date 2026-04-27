<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
$adminRole = $_SESSION['admin_role'] ?? 'super_admin';

require_once '../../api/db.php';
$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $db->query("SELECT * FROM service_categories ORDER BY sort_order ASC, id ASC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($method === 'POST') {
    if ($adminRole !== 'super_admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Only super admins can modify service categories.']);
        exit;
    }
    $data = json_decode(file_get_contents('php://input'), true) ?: [];

    if (($data['action'] ?? '') === 'delete') {
        $id = (int) ($data['id'] ?? 0);
        if ($id < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid category id']);
            exit;
        }
        try {
            $db->beginTransaction();
            // Remove dependent rows for legacy schemas before deleting the category.
            $idsStmt = $db->prepare("SELECT id FROM add_ons WHERE service_category_id = ?");
            $idsStmt->execute([$id]);
            $addonIds = $idsStmt->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($addonIds)) {
                $delVenueAddon = $db->prepare("DELETE FROM venue_add_ons WHERE add_on_id = ?");
                $delAddon = $db->prepare("DELETE FROM add_ons WHERE id = ?");
                foreach ($addonIds as $addonId) {
                    $aid = (int) $addonId;
                    $delVenueAddon->execute([$aid]);
                    $delAddon->execute([$aid]);
                }
            }
            $stmt = $db->prepare("DELETE FROM service_categories WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() < 1) {
                $db->rollBack();
                http_response_code(404);
                echo json_encode(['error' => 'Category not found']);
                exit;
            }
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            http_response_code(500);
            echo json_encode(['error' => 'Could not delete category.']);
            exit;
        }
        echo json_encode(['success' => true]);
        exit;
    }

    $id = array_key_exists('id', $data) && $data['id'] !== '' && $data['id'] !== null
        ? (int) $data['id']
        : null;
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $sort_order = isset($data['sort_order']) ? (int) $data['sort_order'] : 0;

    if ($name === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Name is required']);
        exit;
    }

    try {
        if ($id) {
            $stmt = $db->prepare("UPDATE service_categories SET name=?, description=?, sort_order=? WHERE id=?");
            $stmt->execute([$name, $description, $sort_order, $id]);
        } else {
            // Legacy DBs may still have NOT NULL `icon`; new schema omits the column.
            $iconCol = $db->query("SHOW COLUMNS FROM service_categories WHERE Field = 'icon'")->fetch(PDO::FETCH_ASSOC);
            $insertUsesIcon = (bool) $iconCol;
            $iconVal = null;
            if ($iconCol) {
                $nullable = strtoupper((string) ($iconCol['Null'] ?? '')) === 'YES';
                $iconVal = $nullable ? null : '';
            }
            if ($insertUsesIcon) {
                $stmt = $db->prepare("INSERT INTO service_categories (name, description, sort_order, icon) VALUES (?,?,?,?)");
                $stmt->execute([$name, $description, $sort_order, $iconVal]);
            } else {
                $stmt = $db->prepare("INSERT INTO service_categories (name, description, sort_order) VALUES (?,?,?)");
                $stmt->execute([$name, $description, $sort_order]);
            }
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error']);
        exit;
    }
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
