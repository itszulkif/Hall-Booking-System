<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_once '../../api/db.php';
$db = (new Database())->getConnection();
$adminId = (int) $_SESSION['admin_id'];
$data = json_decode(file_get_contents('php://input'), true) ?: [];
$currentPassword = (string) ($data['current_password'] ?? '');
$newPassword = (string) ($data['new_password'] ?? '');

if ($currentPassword === '' || $newPassword === '' || strlen($newPassword) < 6) {
    http_response_code(400);
    echo json_encode(['error' => 'Current password and a new password (min 6 chars) are required.']);
    exit;
}

$stmt = $db->prepare("SELECT password_hash FROM admins WHERE id = ? LIMIT 1");
$stmt->execute([$adminId]);
$hash = (string) ($stmt->fetchColumn() ?: '');
if ($hash === '' || !password_verify($currentPassword, $hash)) {
    http_response_code(400);
    echo json_encode(['error' => 'Current password is incorrect.']);
    exit;
}

$newHash = password_hash($newPassword, PASSWORD_DEFAULT);
$u = $db->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
$u->execute([$newHash, $adminId]);
echo json_encode(['success' => true]);
