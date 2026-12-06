<?php
/**
 * register.php
 * Student registration page. Admins create lecturer/admin accounts later.
 */
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged_in();

$pageTitle = 'Register';
$errors = [];
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fullName = clean_text($_POST['full_name'] ?? '');
    $email = clean_text($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    // Server-side validation.
    if ($fullName === '' || strlen($fullName) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        try {
            [$ok, $msg] = register_student($fullName, $email, $password);
            if ($ok) {
                set_flash('success', $msg);
                redirect(base_url('index.php'));
            }
            $errors[] = $msg;
        } catch (Throwable $e) {
            app_log('Registration error: ' . $e->getMessage());
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 mb-3">Create Student Account</h1>
        <p class="text-muted">Students can self-register. Lecturer and admin accounts are created by the administrator.</p>

        <?php if ($errors): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="register.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="mb-3">
            <label class="form-label" for="full_name">Full Name</label>
            <input class="form-control" id="full_name" name="full_name" required minlength="3" value="<?php echo e($fullName); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" id="email" name="email" type="email" required value="<?php echo e($email); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" id="password" name="password" type="password" required minlength="8">
          </div>
          <div class="mb-3">
            <label class="form-label" for="confirm_password">Confirm Password</label>
            <input class="form-control" id="confirm_password" name="confirm_password" type="password" required minlength="8">
          </div>
          <button class="btn btn-primary w-100" type="submit">Register</button>
        </form>
        <p class="mt-3 mb-0 small">Already have an account? <a href="<?php echo e(base_url('index.php')); ?>">Login</a>.</p>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
