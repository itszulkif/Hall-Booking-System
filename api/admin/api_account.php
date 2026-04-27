<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');

require_once '../../api/db.php';
$db = (new Database())->getConnection();
$adminId = (int) ($_SESSION['admin_id'] ?? 0);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $db->prepare("SELECT id, username, role FROM admins WHERE id = ? LIMIT 1");
    $stmt->execute([$adminId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'Account not found.']);
        exit;
    }
    echo json_encode([
        'id' => (int) $row['id'],
        'username' => (string) ($row['username'] ?? ''),
        'role' => (string) ($row['role'] ?? ''),
    ]);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $username = trim((string) ($data['username'] ?? ''));
    $currentPassword = (string) ($data['current_password'] ?? '');
    $newPassword = (string) ($data['new_password'] ?? '');

    if ($username === '' || $currentPassword === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Username and current password are required.']);
        exit;
    }
    if ($newPassword !== '' && strlen($newPassword) < 6) {
        http_response_code(400);
        echo json_encode(['error' => 'New password must be at least 6 characters.']);
        exit;
    }

    $stmt = $db->prepare("SELECT id, password_hash FROM admins WHERE id = ? LIMIT 1");
    $stmt->execute([$adminId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'Account not found.']);
        exit;
    }
    if (!password_verify($currentPassword, (string) ($row['password_hash'] ?? ''))) {
        http_response_code(400);
        echo json_encode(['error' => 'Current password is incorrect.']);
        exit;
    }

    try {
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $db->prepare("UPDATE admins SET username = ?, password_hash = ? WHERE id = ?");
            $update->execute([$username, $hash, $adminId]);
        } else {
            $update = $db->prepare("UPDATE admins SET username = ? WHERE id = ?");
            $update->execute([$username, $adminId]);
        }
        $_SESSION['username'] = $username;
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(400);
        if (stripos($e->getMessage(), 'Duplicate entry') !== false) {
            echo json_encode(['error' => 'Username already exists.']);
        } else {
            echo json_encode(['error' => 'Could not update account.']);
        }
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
