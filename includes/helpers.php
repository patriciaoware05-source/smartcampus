<?php
/**
 * includes/helpers.php
 * Small reusable helper functions used across the application.
 */

// Start session for all pages that include helpers/auth.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape output for safe HTML display. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Return a JSON response and stop execution. */
function json_response(bool $success, $data = null, string $message = ''): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'data'    => $data,
        'message' => $message,
    ]);
    exit;
}

/** Get current logged-in user array or null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Check if user is logged in. */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/** Base path helper for links. */
function base_url(string $path = ''): string
{
    $base = '/smartcampus';
    $path = '/' . ltrim($path, '/');
    return $base . ($path === '/' ? '' : $path);
}

/** Redirect helper. */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Get dashboard path by role. */
function role_dashboard(string $role): string
{
    $map = [
        'student'  => base_url('student/dashboard.php'),
        'lecturer' => base_url('lecturer/dashboard.php'),
        'admin'    => base_url('admin/dashboard.php'),
    ];
    return $map[$role] ?? base_url('index.php');
}

/** Require login; optionally require a specific role. */
function require_login(?string $role = null): void
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please log in to continue.');
        redirect(base_url('index.php'));
    }
    if ($role !== null && $user['role'] !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }
}

/** Generate or return CSRF token for the session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Validate CSRF token from POST requests. */
function verify_csrf(): bool
{
    $posted = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($posted) && is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $posted);
}

/** Require valid CSRF token for form submissions. */
function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(400);
        set_flash('danger', 'Invalid or missing CSRF token. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? base_url('index.php'));
    }
}

/** Set a one-time flash message. */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Read and clear flash message. */
function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Simple file logger for application errors. */
function app_log(string $message): void
{
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($logDir . '/app.log', $line, FILE_APPEND);
}

/** Sanitize plain text input. */
function clean_text($value): string
{
    return trim((string) ($value ?? ''));
}

/** Validate and store an uploaded file. Returns [bool, pathOrError]. */
function save_upload(array $file, array $allowedExt, array $allowedMime, string $subdir): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return [false, 'File upload failed.'];
    }
    $maxBytes = 50 * 1024 * 1024; // 50MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return [false, 'File exceeds 50MB limit.'];
    }

    $original = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return [false, 'File type not allowed.'];
    }

    $tmp = (string) $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    if (!in_array($mime, $allowedMime, true)) {
        return [false, 'Invalid file MIME type.'];
    }

    $baseDir = __DIR__ . '/../uploads/' . trim($subdir, '/');
    if (!is_dir($baseDir)) {
        mkdir($baseDir, 0775, true);
    }
    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $baseDir . '/' . $safeName;
    if (!move_uploaded_file($tmp, $dest)) {
        return [false, 'Could not save uploaded file.'];
    }
    return [true, 'uploads/' . trim($subdir, '/') . '/' . $safeName];
}

/** Convert a percentage score to a letter grade. */
function grade_letter(?float $overall): string
{
    if ($overall === null) return 'N/A';
    if ($overall >= 80) return 'A';
    if ($overall >= 70) return 'B';
    if ($overall >= 60) return 'C';
    if ($overall >= 50) return 'D';
    return 'F';
}

/** Build transcript rows for a student's enrolled courses. */
function get_student_transcript_rows(PDO $pdo, int $studentId): array
{
    $stmt = $pdo->prepare(
        'SELECT c.id, c.code, c.title,
                (SELECT AVG(s.marks / NULLIF(a.max_marks,0) * 100)
                   FROM submissions s
                   JOIN assignments a ON a.id = s.assignment_id
                  WHERE a.course_id = c.id AND s.student_id = ? AND s.marks IS NOT NULL) AS assignment_avg,
                (SELECT AVG(qa.score)
                   FROM quiz_attempts qa
                   JOIN quizzes q ON q.id = qa.quiz_id
                  WHERE q.course_id = c.id AND qa.student_id = ?) AS quiz_avg
         FROM enrollments e
         JOIN courses c ON c.id = e.course_id
         WHERE e.student_id = ?
         ORDER BY c.code'
    );
    $stmt->execute([$studentId, $studentId, $studentId]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$r) {
        $a = $r['assignment_avg'] !== null ? (float)$r['assignment_avg'] : null;
        $q = $r['quiz_avg'] !== null ? (float)$r['quiz_avg'] : null;
        if ($a !== null && $q !== null) {
            $overall = ($a + $q) / 2;
        } elseif ($a !== null) {
            $overall = $a;
        } elseif ($q !== null) {
            $overall = $q;
        } else {
            $overall = null;
        }
        $r['assignment_avg'] = $a;
        $r['quiz_avg'] = $q;
        $r['overall'] = $overall;
        $r['grade'] = grade_letter($overall);
    }
    unset($r);

    return $rows;
}
