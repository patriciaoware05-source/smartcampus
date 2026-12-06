<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = get_db_connection();
$user = current_user();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    if ($action === 'mark_read') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?');
        $stmt->execute([$id,$uid]);
        json_response(true, null, 'Marked read');
    }
    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?');
        $stmt->execute([$uid]);
        json_response(true, null, 'All marked read');
    }
    json_response(false, null, 'Unknown action');
}

$stmt = $pdo->prepare('SELECT id,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20');
$stmt->execute([$uid]);
$rows = $stmt->fetchAll();
$unread = 0; foreach ($rows as $r) { if (!(int)$r['is_read']) $unread++; }
json_response(true, ['unread'=>$unread,'items'=>$rows]);
