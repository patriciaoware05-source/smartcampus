<?php
/**
 * admin/users.php
 * Admin user management: list, create, edit, delete students/lecturers/admins.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$pdo = get_db_connection();
$pageTitle = 'Manage Users';
$errors = [];
$editUser = null;

// Handle create/update/delete actions via POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    try {
        if ($action === 'create' || $action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $fullName = clean_text($_POST['full_name'] ?? '');
            $email = clean_text($_POST['email'] ?? '');
            $role = clean_text($_POST['role'] ?? '');
            $password = (string) ($_POST['password'] ?? '');
            $allowedRoles = ['student', 'lecturer', 'admin'];

            if ($fullName === '' || strlen($fullName) < 3) $errors[] = 'Full name must be at least 3 characters.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
            if (!in_array($role, $allowedRoles, true)) $errors[] = 'Invalid role selected.';
            if ($action === 'create' && strlen($password) < 8) $errors[] = 'Password must be at least 8 characters for new users.';
            if ($action === 'update' && $password !== '' && strlen($password) < 8) $errors[] = 'New password must be at least 8 characters.';

            // Prevent admin from demoting/deleting self through awkward edits; basic safety.
            if ($action === 'update' && $id === (int) current_user()['id'] && $role !== 'admin') {
                $errors[] = 'You cannot change your own admin role.';
            }

            if (!$errors) {
                if ($action === 'create') {
                    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) $errors[] = 'Email already exists.';
                    if (!$errors) {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)');
                        $stmt->execute([$fullName, $email, $hash, $role]);
                        set_flash('success', 'User created successfully.');
                        redirect(base_url('admin/users.php'));
                    }
                } else {
                    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
                    $stmt->execute([$email, $id]);
                    if ($stmt->fetch()) $errors[] = 'Email already exists for another user.';
                    if (!$errors) {
                        if ($password !== '') {
                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare('UPDATE users SET full_name=?, email=?, role=?, password_hash=? WHERE id=?');
                            $stmt->execute([$fullName, $email, $role, $hash, $id]);
                        } else {
                            $stmt = $pdo->prepare('UPDATE users SET full_name=?, email=?, role=? WHERE id=?');
                            $stmt->execute([$fullName, $email, $role, $id]);
                        }
                        set_flash('success', 'User updated successfully.');
                        redirect(base_url('admin/users.php'));
                    }
                }
            }
            // Preserve form state on error.
            $editUser = ['id'=>$id,'full_name'=>$fullName,'email'=>$email,'role'=>$role];
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id === (int) current_user()['id']) {
                set_flash('danger', 'You cannot delete your own account.');
                redirect(base_url('admin/users.php'));
            }
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'User deleted.');
            redirect(base_url('admin/users.php'));
        }
    } catch (Throwable $e) {
        app_log('Admin users error: ' . $e->getMessage());
        $errors[] = 'An error occurred. Please try again.';
    }
}

// Load user for edit form.
if (isset($_GET['edit']) && !$editUser) {
    $editId = (int) $_GET['edit'];
    $stmt = $pdo->prepare('SELECT id, full_name, email, role FROM users WHERE id = ?');
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch() ?: null;
}

$users = $pdo->query('SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Manage Users</h1>
  <a href="<?php echo e(base_url('admin/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card shadow-sm"><div class="card-body">
      <h2 class="h5"><?php echo $editUser ? 'Edit User' : 'Create User'; ?></h2>
      <form method="post" action="users.php">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="action" value="<?php echo $editUser ? 'update' : 'create'; ?>">
        <input type="hidden" name="id" value="<?php echo e((string)($editUser['id'] ?? 0)); ?>">
        <div class="mb-2"><label class="form-label">Full Name</label><input class="form-control" name="full_name" required minlength="3" value="<?php echo e($editUser['full_name'] ?? ''); ?>"></div>
        <div class="mb-2"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required value="<?php echo e($editUser['email'] ?? ''); ?>"></div>
        <div class="mb-2"><label class="form-label">Role</label>
          <select class="form-select" name="role" required>
            <?php foreach (['student','lecturer','admin'] as $r): ?>
              <option value="<?php echo $r; ?>" <?php echo (($editUser['role'] ?? '') === $r) ? 'selected' : ''; ?>><?php echo ucfirst($r); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label">Password <?php echo $editUser ? '(leave blank to keep)' : ''; ?></label><input class="form-control" type="password" name="password" <?php echo $editUser ? '' : 'required'; ?> minlength="8"></div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit"><?php echo $editUser ? 'Update User' : 'Create User'; ?></button>
          <?php if ($editUser): ?><a class="btn btn-outline-secondary" href="users.php">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div></div>
  </div>

  <div class="col-lg-8">
    <div class="card shadow-sm"><div class="card-body">
      <h2 class="h5">All Users</h2>
      <div class="table-responsive">
        <table class="table table-sm table-striped align-middle">
          <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?php echo e($u['full_name']); ?></td>
              <td><?php echo e($u['email']); ?></td>
              <td><span class="badge text-bg-secondary"><?php echo e($u['role']); ?></span></td>
              <td><?php echo e(date('Y-m-d', strtotime($u['created_at']))); ?></td>
              <td>
                <a class="btn btn-sm btn-outline-primary" href="users.php?edit=<?php echo (int)$u['id']; ?>">Edit</a>
                <?php if ((int)$u['id'] !== (int)current_user()['id']): ?>
                <form method="post" action="users.php" class="d-inline" onsubmit="return confirm('Delete this user?');">
                  <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div></div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
