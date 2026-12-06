<?php
/**
 * index.php
 * Landing/login page. Handles user authentication.
 */
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged_in();

$pageTitle = 'Login';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = clean_text($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    // Server-side validation.
    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $user = attempt_login($email, $password);
        if ($user) {
            login_user($user);
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect(role_dashboard($user['role']));
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 mb-3">SmartCampus Learning</h1>
        <p class="text-muted">Department of Information Technology Education, USTED. Sign in to access your dashboard.</p>

        <?php if ($error): ?>
          <div class="alert alert-danger"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="post" action="index.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" required value="<?php echo e($email); ?>">
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
          </div>
          <button type="submit" class="btn btn-primary w-100">Login</button>
        </form>
        <p class="mt-3 mb-0 small">No account? <a href="<?php echo e(base_url('register.php')); ?>">Register as student</a>.</p>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
