<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . '/db.php';
$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

function ensure_users_table(PDO $db): void
{
    $exists = (bool) $db->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if ($exists) return;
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

ensure_users_table($db);

if ($method === 'GET') {
    if (isset($_SESSION['user_id'])) {
        $uid = (int) $_SESSION['user_id'];
        $stmt = $db->prepare('SELECT id, full_name, email, phone FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$u) {
            unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
            echo json_encode(['authenticated' => false]);
            exit;
        }
        echo json_encode([
            'authenticated' => true,
            'user_type' => 'customer',
            'user' => [
                'id' => (int) $u['id'],
                'name' => $u['full_name'],
                'email' => $u['email'],
                'phone' => $u['phone'] ?? '',
            ],
        ]);
        exit;
    }
    if (isset($_SESSION['admin_id'])) {
        $name = (string) ($_SESSION['username'] ?? '');
        echo json_encode([
            'authenticated' => true,
            'user_type' => 'admin',
            'user' => [
                'id' => (int) $_SESSION['admin_id'],
                'name' => $name,
                'email' => $name !== '' ? ($name . '@booking.local') : '',
                'phone' => '',
            ],
        ]);
        exit;
    }
    echo json_encode(['authenticated' => false]);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $data['action'] ?? '';

    if ($action === 'register') {
        $name = trim((string) ($data['full_name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        if ($name === '' || $email === '' || $password === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Name, email and password are required.']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $db->prepare("INSERT INTO users (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone ?: null, $hash]);
            $_SESSION['user_id'] = (int) $db->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['error' => 'Email already exists or registration failed.']);
        }
        exit;
    }

    if ($action === 'login') {
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $stmt = $db->prepare("SELECT id, full_name, email, password_hash FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$u || !password_verify($password, $u['password_hash'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
            exit;
        }
        $_SESSION['user_id'] = (int) $u['id'];
        $_SESSION['user_name'] = $u['full_name'];
        $_SESSION['user_email'] = $u['email'];
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'logout') {
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
        echo json_encode(['success' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
