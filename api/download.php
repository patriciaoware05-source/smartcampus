<?php
/**
 * api/download.php
 * Authenticated file download with role/enrollment ownership checks.
 * Supports: material files, submission files.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = get_db_connection();
$user = current_user();
$uid = (int)$user['id'];
$role = $user['role'];
$type = clean_text($_GET['type'] ?? '');
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { http_response_code(400); exit('Invalid request.'); }

$path = null; $downloadName = 'download';
if ($type === 'material') {
    $stmt = $pdo->prepare('SELECT m.id,m.title,m.type,m.file_path_or_url,m.course_id FROM materials m WHERE m.id=? LIMIT 1');
    $stmt->execute([$id]);
    $m = $stmt->fetch();
    if (!$m) { http_response_code(404); exit('Not found.'); }
    if ($m['type'] === 'link') { redirect($m['file_path_or_url']); }
    // Access: admin; lecturer who owns course; student enrolled in course.
    $allowed = ($role === 'admin');
    if ($role === 'lecturer') {
        $own = $pdo->prepare('SELECT 1 FROM courses WHERE id=? AND lecturer_id=?');
        $own->execute([(int)$m['course_id'],$uid]); $allowed = (bool)$own->fetch();
    }
    if ($role === 'student') {
        $en = $pdo->prepare('SELECT 1 FROM enrollments WHERE course_id=? AND student_id=?');
        $en->execute([(int)$m['course_id'],$uid]); $allowed = (bool)$en->fetch();
    }
    if (!$allowed) { http_response_code(403); exit('Access denied.'); }
    $path = $m['file_path_or_url'];
    $downloadName = preg_replace('/[^A-Za-z0-9_\-]/','_', $m['title']) . '.' . pathinfo($path, PATHINFO_EXTENSION);
} elseif ($type === 'submission') {
    $stmt = $pdo->prepare('SELECT s.id,s.file_path,s.assignment_id,a.course_id FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE s.id=? LIMIT 1');
    $stmt->execute([$id]);
    $s = $stmt->fetch();
    if (!$s) { http_response_code(404); exit('Not found.'); }
    $allowed = ($role === 'admin');
    if ($role === 'lecturer') {
        $own = $pdo->prepare('SELECT 1 FROM courses WHERE id=? AND lecturer_id=?');
        $own->execute([(int)$s['course_id'],$uid]); $allowed = (bool)$own->fetch();
    }
    if ($role === 'student') {
        $own = $pdo->prepare('SELECT 1 FROM submissions WHERE id=? AND student_id=?');
        $own->execute([$id,$uid]); $allowed = (bool)$own->fetch();
    }
    if (!$allowed) { http_response_code(403); exit('Access denied.'); }
    $path = $s['file_path'];
    $downloadName = 'submission_' . $id . '.' . pathinfo($path, PATHINFO_EXTENSION);
} else {
    http_response_code(400); exit('Invalid type.');
}

// Prevent path traversal and ensure file is in uploads.
$base = realpath(__DIR__ . '/../uploads');
$full = realpath(__DIR__ . '/../' . ltrim($path,'/'));
if (!$base || !$full || strpos($full, $base) !== 0 || !is_file($full)) { http_response_code(404); exit('File not found.'); }

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($full) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
readfile($full);
exit;
