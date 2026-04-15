<?php
// admin/generate_qr.php
require_once '../includes/config.php';
require_once '../includes/Security.php';
require_once '../includes/Database.php';

Security::requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!Security::verifyCSRFToken($token)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user id']);
    exit;
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare('SELECT two_factor_secret FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

$secret = $user['two_factor_secret'];
if (empty($secret)) {
    $secret = bin2hex(random_bytes(16));
    $upd = $db->prepare('UPDATE users SET two_factor_secret = ? WHERE id = ?');
    if (!$upd->execute([$secret, $id])) {
        echo json_encode(['success' => false, 'message' => 'Failed to save secret']);
        exit;
    }
}

echo json_encode(['success' => true, 'secret' => $secret]);
exit;
