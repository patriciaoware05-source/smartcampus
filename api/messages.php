<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = get_db_connection();
$user = current_user();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    if ($action === 'send') {
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $body = clean_text($_POST['body'] ?? '');
        if ($receiverId <= 0 || $receiverId === $uid) json_response(false, null, 'Invalid recipient.');
        if ($body === '' || strlen($body) > 2000) json_response(false, null, 'Message must be 1-2000 characters.');
        $chk = $pdo->prepare('SELECT id FROM users WHERE id=? LIMIT 1');
        $chk->execute([$receiverId]);
        if (!$chk->fetch()) json_response(false, null, 'Recipient not found.');
        $stmt = $pdo->prepare('INSERT INTO messages (sender_id,receiver_id,body) VALUES (?,?,?)');
        $stmt->execute([$uid,$receiverId,$body]);
        json_response(true, null, 'Message sent.');
    }
    if ($action === 'mark_read') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE messages SET is_read=1 WHERE id=? AND receiver_id=?');
        $stmt->execute([$id,$uid]);
        json_response(true, null, 'Read');
    }
    json_response(false, null, 'Unknown action');
}

$with = (int)($_GET['with'] ?? 0);
if ($with > 0) {
    $stmt = $pdo->prepare('SELECT m.id,m.sender_id,m.receiver_id,m.body,m.is_read,m.sent_at,u.full_name AS sender_name
                           FROM messages m JOIN users u ON u.id=m.sender_id
                           WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?)
                           ORDER BY m.sent_at ASC LIMIT 100');
    $stmt->execute([$uid,$with,$with,$uid]);
    $pdo->prepare('UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0')->execute([$with,$uid]);
    json_response(true, $stmt->fetchAll());
}
$stmt = $pdo->prepare('SELECT m.id,m.sender_id,m.receiver_id,m.body,m.is_read,m.sent_at,u.full_name AS sender_name
                       FROM messages m JOIN users u ON u.id=m.sender_id
                       WHERE m.receiver_id=? ORDER BY m.sent_at DESC LIMIT 30');
$stmt->execute([$uid]);
json_response(true, $stmt->fetchAll());
