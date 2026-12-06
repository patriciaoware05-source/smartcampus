<?php
/**
 * includes/auth.php
 * Authentication and session helpers. Included by protected pages/APIs.
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/db.php';

/** Regenerate session ID on login to prevent session fixation. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'],
        'role'      => $user['role'],
    ];
}

/** Destroy session data on logout. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/** Require a logged-in user with one of the allowed roles. */
function require_role(array $roles): void
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please log in to continue.');
        redirect(base_url('index.php'));
    }
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied. You do not have permission to view this page.');
    }
}

/** Redirect logged-in users away from guest-only pages. */
function redirect_if_logged_in(): void
{
    $user = current_user();
    if ($user) {
        redirect(role_dashboard($user['role']));
    }
}

/** Attempt login with email/password; returns user array or null. */
function attempt_login(string $email, string $password): ?array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        return null;
    }
    if (!password_verify($password, $user['password_hash'])) {
        return null;
    }
    return $user;
}

/** Register a new student account. Returns [success, message]. */
function register_student(string $fullName, string $email, string $password): array
{
    $pdo = get_db_connection();

    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        return [false, 'An account with this email already exists.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$fullName, $email, $hash, 'student']);

    return [true, 'Account created successfully. You can now log in.'];
}
