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

const VENUE_ALLOWED_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp'];
const VENUE_ALLOWED_IMAGE_MIME = ['image/jpeg', 'image/png', 'image/webp'];

function venue_ensure_event_category_map(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS venue_event_categories (
        venue_id INT NOT NULL,
        category_id INT NOT NULL,
        PRIMARY KEY (venue_id, category_id),
        FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function venue_allowed_image_ext(string $filename): ?string
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, VENUE_ALLOWED_IMAGE_EXT, true) ? $ext : null;
}

function venue_uploaded_image_ext(array $file): ?string
{
    $nameExt = venue_allowed_image_ext((string) ($file['name'] ?? ''));
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_file($tmp)) {
        return null;
    }

    $mime = null;
    if (function_exists('finfo_open')) {
        $f = finfo_open(FILEINFO_MIME_TYPE);
        if ($f) {
            $mime = finfo_file($f, $tmp) ?: null;
            finfo_close($f);
        }
    }
    if ($mime === null && function_exists('mime_content_type')) {
        $mime = mime_content_type($tmp) ?: null;
    }

    if ($mime !== null && !in_array($mime, VENUE_ALLOWED_IMAGE_MIME, true)) {
        return null;
    }
    return $nameExt;
}

/** Project-root-relative paths (PHP CWD is not guaranteed to be this script's directory). */
function venue_fs_path(string $relativeFromProjectRoot): string
{
    return __DIR__ . '/../../' . ltrim($relativeFromProjectRoot, '/');
}

function venue_ensure_upload_dir(string $dir): bool
{
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }
    }
    if (!is_writable($dir)) {
        @chmod($dir, 0777);
    }
    return is_dir($dir) && is_writable($dir);
}

function venue_move_uploaded_image(string $tmpName, string $targetPath): bool
{
    if (@move_uploaded_file($tmpName, $targetPath)) {
        return true;
    }
    // Fallback for restrictive environments where move_uploaded_file may fail unexpectedly.
    if (!is_uploaded_file($tmpName)) {
        return false;
    }
    if (@rename($tmpName, $targetPath)) {
        return true;
    }
    if (@copy($tmpName, $targetPath)) {
        @unlink($tmpName);
        return true;
    }
    return false;
}

function venue_payload_attach(PDO $db, array &$v): void
{
    $imgStmt = $db->prepare("SELECT image_path FROM venue_images WHERE venue_id = ? ORDER BY id ASC");
    $imgStmt->execute([$v['id']]);
    $v['images'] = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

    $cStmt = $db->prepare("SELECT service_category_id FROM venue_service_categories WHERE venue_id = ?");
    $cStmt->execute([$v['id']]);
    $v['service_category_ids'] = array_map('intval', $cStmt->fetchAll(PDO::FETCH_COLUMN));

    $aStmt = $db->prepare("SELECT add_on_id, price FROM venue_add_ons WHERE venue_id = ?");
    $aStmt->execute([$v['id']]);
    $v['venue_add_ons'] = $aStmt->fetchAll(PDO::FETCH_ASSOC);

    $ecStmt = $db->prepare("SELECT category_id FROM venue_event_categories WHERE venue_id = ?");
    $ecStmt->execute([$v['id']]);
    $eventCategoryIds = array_map('intval', $ecStmt->fetchAll(PDO::FETCH_COLUMN));
    if (empty($eventCategoryIds) && !empty($v['category_id'])) {
        $eventCategoryIds = [(int) $v['category_id']];
    }
    $v['event_category_ids'] = array_values(array_unique($eventCategoryIds));
}

venue_ensure_event_category_map($db);

if ($method === 'GET') {
    if ($adminRole === 'venue_partner') {
        if ($partnerVenueId < 1) {
            echo json_encode([]);
            exit;
        }
        $stmt = $db->prepare("SELECT * FROM venues WHERE id = ? ORDER BY id DESC");
        $stmt->execute([$partnerVenueId]);
        $venues = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $db->query("SELECT * FROM venues ORDER BY id DESC");
        $venues = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach ($venues as &$v) {
        venue_payload_attach($db, $v);
    }
    echo json_encode($venues);
    exit;
}

if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['action']) && $data['action'] === 'delete') {
            if ($adminRole !== 'super_admin') {
                http_response_code(403);
                echo json_encode(['error' => 'Forbidden']);
                exit;
            }
            $id = (int) ($data['id'] ?? 0);
            $imgStmt = $db->prepare("SELECT image_path FROM venue_images WHERE venue_id = ?");
            $imgStmt->execute([$id]);
            foreach ($imgStmt->fetchAll(PDO::FETCH_COLUMN) as $img) {
                $file_path = venue_fs_path($img);
                if (is_file($file_path)) {
                    unlink($file_path);
                }
            }
            $v = $db->prepare("SELECT featured_image FROM venues WHERE id = ?");
            $v->execute([$id]);
            $fi = $v->fetchColumn();
            if ($fi) {
                $fp = venue_fs_path($fi);
                if (is_file($fp)) {
                    unlink($fp);
                }
            }
            $db->prepare("DELETE FROM venues WHERE id = ?")->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }
    }

    $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
    if ($adminRole === 'venue_partner' && $id < 1) {
        http_response_code(403);
        echo json_encode(['error' => 'Hall partners cannot create halls.']);
        exit;
    }
    if ($adminRole === 'venue_partner' && $partnerVenueId < 1) {
        http_response_code(403);
        echo json_encode(['error' => 'No hall is assigned to this partner account.']);
        exit;
    }
    if ($adminRole === 'venue_partner' && $id !== $partnerVenueId) {
        http_response_code(403);
        echo json_encode(['error' => 'You can only edit your assigned hall.']);
        exit;
    }
    $category_id = $_POST['category_id'] ?? '';
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $capacity = (int) ($_POST['capacity'] ?? 0);
    $price = (float) ($_POST['price'] ?? 0);
    $video_url = $_POST['video_url'] ?? '';
    $address = $_POST['address'] ?? '';
    $map_embed = $_POST['map_embed'] ?? '';
    $is_active = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;

    $service_category_ids = [];
    if (!empty($_POST['service_category_ids'])) {
        $decoded = json_decode($_POST['service_category_ids'], true);
        if (is_array($decoded)) {
            $service_category_ids = array_map('intval', $decoded);
        }
    }

    $venue_add_ons = [];
    if (!empty($_POST['venue_add_ons'])) {
        $decoded = json_decode($_POST['venue_add_ons'], true);
        if (is_array($decoded)) {
            $venue_add_ons = $decoded;
        }
    }

    $event_category_ids = [];
    if (!empty($_POST['event_category_ids'])) {
        $decoded = json_decode($_POST['event_category_ids'], true);
        if (is_array($decoded)) {
            $event_category_ids = array_values(array_unique(array_map('intval', $decoded)));
        }
    }
    if (empty($event_category_ids) && $category_id !== '') {
        $event_category_ids = [(int) $category_id];
    }
    $event_category_ids = array_values(array_filter($event_category_ids, static fn($cid) => $cid > 0));
    if (!empty($event_category_ids)) {
        $category_id = (int) $event_category_ids[0];
    }

    if (!$name || !$category_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }

    $uploadDir = venue_fs_path('uploads/venues/');
    if (!venue_ensure_upload_dir($uploadDir)) {
        http_response_code(500);
        echo json_encode(['error' => 'Upload directory is not writable. Please grant write permission to uploads/venues.']);
        exit;
    }

    $featured_image = null;
    if ($id > 0) {
        $cur = $db->prepare("SELECT featured_image FROM venues WHERE id = ?");
        $cur->execute([$id]);
        $featured_image = $cur->fetchColumn() ?: null;
    }

    if (!empty($_FILES['featured_image']) && isset($_FILES['featured_image']['error']) && $_FILES['featured_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['featured_image'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['error' => 'Featured image upload failed. Please try again.']);
            exit;
        }
        $ext = venue_uploaded_image_ext($f);
        if ($ext === null) {
            http_response_code(400);
            echo json_encode(['error' => 'Featured image must be PNG, JPG, JPEG, or WEBP.']);
            exit;
        }
        $newName = 'featured_' . uniqid() . '_' . time() . '.' . $ext;
        $targetPath = $uploadDir . $newName;
        if (!venue_move_uploaded_image($f['tmp_name'], $targetPath)) {
            http_response_code(500);
            echo json_encode(['error' => 'Could not save featured image on server. Ensure uploads/venues is writable by Apache (e.g., chmod -R 777 uploads/venues).']);
            exit;
        }
        if ($featured_image) {
            $old = venue_fs_path($featured_image);
            if (is_file($old)) {
                unlink($old);
            }
        }
        $featured_image = 'uploads/venues/' . $newName;
    }

    if ($id > 0) {
        $stmt = $db->prepare("UPDATE venues SET category_id=?, name=?, description=?, capacity=?, price=?, video_url=?, featured_image=?, address=?, map_embed=?, is_active=? WHERE id=?");
        $stmt->execute([
            $category_id, $name, $description, $capacity, $price, $video_url ?: null,
            $featured_image, $address ?: null, $map_embed ?: null, $is_active, $id,
        ]);
        $venue_id = $id;
    } else {
        $stmt = $db->prepare("INSERT INTO venues (category_id, name, description, capacity, price, video_url, featured_image, address, map_embed, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $category_id, $name, $description, $capacity, $price, $video_url ?: null,
            $featured_image, $address ?: null, $map_embed ?: null, $is_active,
        ]);
        $venue_id = (int) $db->lastInsertId();
    }

    $db->prepare("DELETE FROM venue_event_categories WHERE venue_id = ?")->execute([$venue_id]);
    $insEventCat = $db->prepare("INSERT INTO venue_event_categories (venue_id, category_id) VALUES (?, ?)");
    foreach ($event_category_ids as $cid) {
        $insEventCat->execute([$venue_id, $cid]);
    }

    if (isset($_FILES['images']) && isset($_FILES['images']['name'])) {
        if (!is_array($_FILES['images']['name'])) {
            $_FILES['images'] = [
                'name' => [$_FILES['images']['name']],
                'type' => [$_FILES['images']['type']],
                'tmp_name' => [$_FILES['images']['tmp_name']],
                'error' => [$_FILES['images']['error']],
                'size' => [$_FILES['images']['size']],
            ];
        }
        $files = $_FILES['images'];
        $galleryUploadCount = 0;
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode(['error' => 'One of the gallery images failed to upload.']);
                exit;
            }
            $candidate = [
                'name' => $files['name'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
            ];
            $ext = venue_uploaded_image_ext($candidate);
            if ($ext === null) {
                http_response_code(400);
                echo json_encode(['error' => 'Gallery images must be PNG, JPG, JPEG, or WEBP only.']);
                exit;
            }
            $newName = uniqid('venue_') . '_' . time() . '_' . $i . '.' . $ext;
            $targetPath = $uploadDir . $newName;
            if (!venue_move_uploaded_image($files['tmp_name'][$i], $targetPath)) {
                http_response_code(500);
                echo json_encode(['error' => 'Could not save one of the gallery images on server. Ensure uploads/venues is writable by Apache (e.g., chmod -R 777 uploads/venues).']);
                exit;
            }
            $dbPath = 'uploads/venues/' . $newName;
            $istmt = $db->prepare("INSERT INTO venue_images (venue_id, image_path) VALUES (?, ?)");
            $istmt->execute([$venue_id, $dbPath]);
            $galleryUploadCount++;
        }
    }

    $db->prepare("DELETE FROM venue_service_categories WHERE venue_id = ?")->execute([$venue_id]);
    $insCat = $db->prepare("INSERT INTO venue_service_categories (venue_id, service_category_id) VALUES (?, ?)");
    foreach (array_unique($service_category_ids) as $cid) {
        if ($cid > 0) {
            $insCat->execute([$venue_id, $cid]);
        }
    }

    $db->prepare("DELETE FROM venue_add_ons WHERE venue_id = ?")->execute([$venue_id]);
    $insAo = $db->prepare("INSERT INTO venue_add_ons (venue_id, add_on_id, price) VALUES (?, ?, ?)");
    foreach ($venue_add_ons as $row) {
        $aid = (int) ($row['add_on_id'] ?? 0);
        $pr = isset($row['price']) ? (float) $row['price'] : 0;
        if ($aid > 0 && $pr >= 0) {
            $insAo->execute([$venue_id, $aid, $pr]);
        }
    }

    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
