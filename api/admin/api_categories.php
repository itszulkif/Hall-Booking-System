<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
$adminRole = $_SESSION['admin_role'] ?? 'super_admin';

require_once '../../api/db.php';
$db = (new Database())->getConnection();
$projectRoot = dirname(__DIR__, 2);

$method = $_SERVER['REQUEST_METHOD'];

function toBool($value): bool {
    if (is_bool($value)) return $value;
    if (is_numeric($value)) return ((int) $value) === 1;
    if (!is_string($value)) return false;
    return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
}

function deleteCategoryImageFile(string $relativePath, string $projectRoot): void {
    $safeRelative = ltrim(str_replace('\\', '/', $relativePath), '/');
    if ($safeRelative === '') return;
    $fullPath = realpath($projectRoot . DIRECTORY_SEPARATOR . $safeRelative);
    $rootPath = realpath($projectRoot);
    if ($fullPath && $rootPath && strpos($fullPath, $rootPath) === 0 && is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function storeCategoryImage(array $file, string $projectRoot): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Image upload failed. Please try again.'];
    }
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'Invalid upload payload.'];
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return [null, 'Image too large. Max size is 5MB.'];
    }

    $mime = mime_content_type($file['tmp_name']) ?: '';
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];
    if (!isset($allowed[$mime])) {
        return [null, 'Invalid image type. Use JPG, PNG, WEBP, or GIF.'];
    }

    $uploadDir = $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'categories';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        return [null, 'Failed to create category upload directory.'];
    }

    $filename = 'category_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $allowed[$mime];
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return [null, 'Could not save uploaded image.'];
    }

    return ['uploads/categories/' . $filename, null];
}

function hasCategoryImageColumn(PDO $db, bool $forceRefresh = false): bool {
    static $cached = null;
    if (!$forceRefresh && $cached !== null) return $cached;
    $stmt = $db->query("SHOW COLUMNS FROM categories LIKE 'image_path'");
    $cached = (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    return $cached;
}

function ensureCategoryImageColumn(PDO $db): bool {
    if (hasCategoryImageColumn($db)) return true;
    try {
        $db->exec("ALTER TABLE categories ADD COLUMN image_path VARCHAR(512) DEFAULT NULL");
    } catch (Throwable $e) {
        return false;
    }
    return hasCategoryImageColumn($db, true);
}

if ($method === 'GET') {
    $stmt = $db->query("SELECT * FROM categories ORDER BY id DESC");
    echo json_encode($stmt->fetchAll());
} 
elseif ($method === 'POST') {
    if ($adminRole !== 'super_admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Only super admins can modify event categories.']);
        exit;
    }
    $rawBody = file_get_contents('php://input');
    $decoded = json_decode($rawBody ?: '', true);
    $data = is_array($decoded) ? $decoded : $_POST;
    
    if (isset($data['action']) && $data['action'] === 'delete') {
        $id = (int) ($data['id'] ?? 0);
        if ($id < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid category id']);
            exit;
        }
        try {
            $db->beginTransaction();
            $oldImagePath = '';
            $canUseImage = hasCategoryImageColumn($db);
            if ($canUseImage) {
                $imgStmt = $db->prepare("SELECT image_path FROM categories WHERE id = ? LIMIT 1");
                $imgStmt->execute([$id]);
                $oldImagePath = (string) ($imgStmt->fetchColumn() ?: '');
            }

            // Prevent deleting halls/bookings by remapping to a fallback category first.
            $fallbackIdStmt = $db->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
            $fallbackIdStmt->execute(['Uncategorized']);
            $fallbackId = (int) ($fallbackIdStmt->fetchColumn() ?: 0);
            if ($fallbackId < 1) {
                $ins = $db->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                $ins->execute(['Uncategorized', 'Fallback category for deleted main categories.']);
                $fallbackId = (int) $db->lastInsertId();
            }

            if ($fallbackId === $id) {
                $db->rollBack();
                http_response_code(400);
                echo json_encode(['error' => 'Cannot delete fallback category.']);
                exit;
            }

            $db->prepare("UPDATE venues SET category_id = ? WHERE category_id = ?")->execute([$fallbackId, $id]);
            $db->prepare("UPDATE bookings SET category_id = ? WHERE category_id = ?")->execute([$fallbackId, $id]);

            // For multi-category hall mapping, replace deleted category with fallback.
            $hasVenueEventMap = (bool) $db->query("SHOW TABLES LIKE 'venue_event_categories'")->fetchColumn();
            if ($hasVenueEventMap) {
                $db->prepare("INSERT IGNORE INTO venue_event_categories (venue_id, category_id)
                              SELECT venue_id, ? FROM venue_event_categories WHERE category_id = ?")->execute([$fallbackId, $id]);
                $db->prepare("DELETE FROM venue_event_categories WHERE category_id = ?")->execute([$id]);
            }

            $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);

            $db->commit();
            if ($oldImagePath !== '') {
                deleteCategoryImageFile($oldImagePath, $projectRoot);
            }
            echo json_encode(['success' => true, 'fallback_category_id' => $fallbackId]);
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            http_response_code(500);
            echo json_encode(['error' => 'Could not delete category safely.']);
        }
        exit;
    }
    
    $name = $data['name'] ?? '';
    $description = $data['description'] ?? '';
    $id = $data['id'] ?? null;
    $clearImage = toBool($data['clear_image'] ?? false);
    
    if (!$name) {
        http_response_code(400);
        echo json_encode(['error' => 'Name is required']);
        exit;
    }
    
    try {
        $db->beginTransaction();
        $canUseImage = hasCategoryImageColumn($db);
        $oldImagePath = null;
        $idInt = $id ? (int) $id : null;

        if ($idInt) {
            $existingSql = $canUseImage
                ? "SELECT id, image_path FROM categories WHERE id = ? LIMIT 1"
                : "SELECT id FROM categories WHERE id = ? LIMIT 1";
            $existingStmt = $db->prepare($existingSql);
            $existingStmt->execute([$idInt]);
            $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                $db->rollBack();
                http_response_code(404);
                echo json_encode(['error' => 'Category not found.']);
                exit;
            }
            $oldImagePath = $canUseImage ? (string) ($existing['image_path'] ?? '') : '';
        }

        $imagePath = $idInt ? ($oldImagePath ?: null) : null;
        if ($clearImage) {
            $imagePath = null;
        }

        $file = $_FILES['image'] ?? null;
        if ($file) {
            if (!$canUseImage) {
                if (!ensureCategoryImageColumn($db)) {
                    $db->rollBack();
                    http_response_code(400);
                    echo json_encode(['error' => 'Database update required: run migration to enable category images.']);
                    exit;
                }
                $canUseImage = true;
            }
            [$storedPath, $storeErr] = storeCategoryImage($file, $projectRoot);
            if ($storeErr) {
                $db->rollBack();
                http_response_code(400);
                echo json_encode(['error' => $storeErr]);
                exit;
            }
            if ($storedPath) {
                $imagePath = $storedPath;
            }
        }

        if ($idInt) {
            if ($canUseImage) {
                $stmt = $db->prepare("UPDATE categories SET name = ?, description = ?, image_path = ? WHERE id = ?");
                $stmt->execute([$name, $description, $imagePath, $idInt]);
            } else {
                $stmt = $db->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                $stmt->execute([$name, $description, $idInt]);
            }
        } else {
            if ($canUseImage) {
                $stmt = $db->prepare("INSERT INTO categories (name, description, image_path) VALUES (?, ?, ?)");
                $stmt->execute([$name, $description, $imagePath]);
            } else {
                $stmt = $db->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                $stmt->execute([$name, $description]);
            }
        }
        $db->commit();

        if ($canUseImage && ($clearImage || ($imagePath && $oldImagePath && $imagePath !== $oldImagePath)) && $oldImagePath) {
            deleteCategoryImageFile($oldImagePath, $projectRoot);
        }
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Could not save category.']);
        exit;
    }

    echo json_encode(['success' => true]);
}
?>
