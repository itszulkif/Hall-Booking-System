<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
if (($_SESSION['admin_role'] ?? 'super_admin') !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

require_once '../../api/db.php';
$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

function has_column(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $stmt->execute([$column]);
    return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
}

function ensure_users_schema(PDO $db): void
{
    $usersExists = (bool) $db->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if (!$usersExists) {
        $db->exec("
            CREATE TABLE users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                full_name VARCHAR(120) NOT NULL,
                email VARCHAR(150) NOT NULL UNIQUE,
                phone VARCHAR(40) NULL,
                password_hash VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }
    if (!has_column($db, 'admins', 'role')) {
        $db->exec("ALTER TABLE admins ADD COLUMN role ENUM('super_admin','venue_partner') NOT NULL DEFAULT 'super_admin' AFTER password_hash");
    }
    if (!has_column($db, 'admins', 'venue_id')) {
        $db->exec("ALTER TABLE admins ADD COLUMN venue_id INT NULL AFTER role");
    }
}

ensure_users_schema($db);

if ($method === 'GET') {
    $users = $db->query("SELECT id, full_name, email, phone, created_at FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $partners = [];
    $superAdmins = [];
    if (has_column($db, 'admins', 'role') && has_column($db, 'admins', 'venue_id')) {
        $partnerSelect = "SELECT a.id, a.username, a.venue_id";
        if (has_column($db, 'admins', 'created_at')) {
            $partnerSelect .= ", a.created_at";
        } else {
            $partnerSelect .= ", NULL AS created_at";
        }
        $partners = $db->query($partnerSelect . "
            , v.name AS venue_name
            FROM admins a
            LEFT JOIN venues v ON v.id = a.venue_id
            WHERE a.role = 'venue_partner'
            ORDER BY a.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $superAdmins = $db->query("
            SELECT a.id, a.username
            FROM admins a
            WHERE a.role = 'super_admin'
            ORDER BY a.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
    echo json_encode([
        'users' => $users,
        'partners' => $partners,
        'super_admins' => $superAdmins,
        'current_admin_id' => (int) ($_SESSION['admin_id'] ?? 0)
    ]);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $data['action'] ?? '';

    if ($action === 'create_partner') {
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $venueId = (int) ($data['venue_id'] ?? 0);
        if ($username === '' || $password === '' || $venueId < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Username, password and hall are required.']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $vStmt = $db->prepare("SELECT id FROM venues WHERE id = ?");
            $vStmt->execute([$venueId]);
            if (!$vStmt->fetchColumn()) {
                http_response_code(400);
                echo json_encode(['error' => 'Assigned hall does not exist.']);
                exit;
            }
            $stmt = $db->prepare("INSERT INTO admins (username, password_hash, role, venue_id) VALUES (?, ?, 'venue_partner', ?)");
            $stmt->execute([$username, $hash, $venueId]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            http_response_code(400);
            $msg = $e->getMessage();
            if (stripos($msg, 'Duplicate entry') !== false) {
                echo json_encode(['error' => 'Username already exists. Please choose another username.']);
            } else {
                echo json_encode(['error' => 'Could not create partner account.']);
            }
        }
        exit;
    }

    if ($action === 'delete_partner') {
        $id = (int) ($data['id'] ?? 0);
        if ($id < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid partner id']);
            exit;
        }
        $stmt = $db->prepare("DELETE FROM admins WHERE id = ? AND role = 'venue_partner'");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'create_super_admin') {
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        if ($username === '' || $password === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Username and password are required.']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $db->prepare("INSERT INTO admins (username, password_hash, role, venue_id) VALUES (?, ?, 'super_admin', NULL)");
            $stmt->execute([$username, $hash]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            http_response_code(400);
            $msg = $e->getMessage();
            if (stripos($msg, 'Duplicate entry') !== false) {
                echo json_encode(['error' => 'Username already exists. Please choose another username.']);
            } else {
                echo json_encode(['error' => 'Could not create super admin account.']);
            }
        }
        exit;
    }

    if ($action === 'delete_super_admin') {
        $id = (int) ($data['id'] ?? 0);
        $currentAdminId = (int) ($_SESSION['admin_id'] ?? 0);
        if ($id < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid super admin id']);
            exit;
        }
        if ($id === $currentAdminId) {
            http_response_code(400);
            echo json_encode(['error' => 'You cannot delete your own super admin account.']);
            exit;
        }
        $totalSuper = (int) $db->query("SELECT COUNT(*) FROM admins WHERE role = 'super_admin'")->fetchColumn();
        if ($totalSuper <= 1) {
            http_response_code(400);
            echo json_encode(['error' => 'At least one super admin must remain.']);
            exit;
        }
        $stmt = $db->prepare("DELETE FROM admins WHERE id = ? AND role = 'super_admin'");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'update_super_admin') {
        $id = (int) ($data['id'] ?? 0);
        $username = trim((string) ($data['username'] ?? ''));
        $newPassword = (string) ($data['password'] ?? '');
        if ($id < 1 || $username === '') {
            http_response_code(400);
            echo json_encode(['error' => 'ID and username are required.']);
            exit;
        }
        try {
            if ($newPassword !== '') {
                if (strlen($newPassword) < 6) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Password must be at least 6 characters.']);
                    exit;
                }
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE admins SET username = ?, password_hash = ? WHERE id = ? AND role = 'super_admin'");
                $stmt->execute([$username, $hash, $id]);
            } else {
                $stmt = $db->prepare("UPDATE admins SET username = ? WHERE id = ? AND role = 'super_admin'");
                $stmt->execute([$username, $id]);
            }
            if ($stmt->rowCount() < 1) {
                $exists = $db->prepare("SELECT id FROM admins WHERE id = ? AND role = 'super_admin' LIMIT 1");
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Super admin not found.']);
                    exit;
                }
            }
            if ((int) ($_SESSION['admin_id'] ?? 0) === $id) {
                $_SESSION['username'] = $username;
            }
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            http_response_code(400);
            if (stripos($e->getMessage(), 'Duplicate entry') !== false) {
                echo json_encode(['error' => 'Username already exists.']);
            } else {
                echo json_encode(['error' => 'Could not update super admin account.']);
            }
        }
        exit;
    }

    if ($action === 'update_partner') {
        $id = (int) ($data['id'] ?? 0);
        $username = trim((string) ($data['username'] ?? ''));
        $venueId = (int) ($data['venue_id'] ?? 0);
        $newPassword = (string) ($data['password'] ?? '');
        if ($id < 1 || $username === '' || $venueId < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'ID, username and assigned hall are required.']);
            exit;
        }
        $vStmt = $db->prepare("SELECT id FROM venues WHERE id = ?");
        $vStmt->execute([$venueId]);
        if (!$vStmt->fetchColumn()) {
            http_response_code(400);
            echo json_encode(['error' => 'Assigned hall does not exist.']);
            exit;
        }
        try {
            if ($newPassword !== '') {
                if (strlen($newPassword) < 6) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Password must be at least 6 characters.']);
                    exit;
                }
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE admins SET username = ?, venue_id = ?, password_hash = ? WHERE id = ? AND role = 'venue_partner'");
                $stmt->execute([$username, $venueId, $hash, $id]);
            } else {
                $stmt = $db->prepare("UPDATE admins SET username = ?, venue_id = ? WHERE id = ? AND role = 'venue_partner'");
                $stmt->execute([$username, $venueId, $id]);
            }
            if ($stmt->rowCount() < 1) {
                $exists = $db->prepare("SELECT id FROM admins WHERE id = ? AND role = 'venue_partner' LIMIT 1");
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Partner account not found.']);
                    exit;
                }
            }
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            http_response_code(400);
            if (stripos($e->getMessage(), 'Duplicate entry') !== false) {
                echo json_encode(['error' => 'Username already exists.']);
            } else {
                echo json_encode(['error' => 'Could not update partner account.']);
            }
        }
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
