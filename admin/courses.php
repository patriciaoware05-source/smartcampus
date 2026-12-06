<?php
/**
 * admin/courses.php
 * Admin course management: create, edit, delete, assign lecturers.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$pdo = get_db_connection();
$pageTitle = 'Manage Courses';
$errors = [];
$editCourse = null;

// Lecturers for assignment dropdown.
$lecturers = $pdo->query("SELECT id, full_name FROM users WHERE role='lecturer' ORDER BY full_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    try {
        if ($action === 'create' || $action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $code = strtoupper(clean_text($_POST['code'] ?? ''));
            $title = clean_text($_POST['title'] ?? '');
            $description = clean_text($_POST['description'] ?? '');
            $lecturerId = (int) ($_POST['lecturer_id'] ?? 0);
            $lecturerId = $lecturerId > 0 ? $lecturerId : null;

            if ($code === '' || !preg_match('/^[A-Z0-9-]{3,30}$/', $code)) $errors[] = 'Course code must be 3-30 chars (letters/numbers/dash).';
            if ($title === '' || strlen($title) < 3) $errors[] = 'Course title must be at least 3 characters.';
            if ($lecturerId !== null) {
                $chk = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='lecturer'");
                $chk->execute([$lecturerId]);
                if (!$chk->fetch()) $errors[] = 'Selected lecturer is invalid.';
            }

            if (!$errors) {
                if ($action === 'create') {
                    $stmt = $pdo->prepare('SELECT id FROM courses WHERE code = ? LIMIT 1');
                    $stmt->execute([$code]);
                    if ($stmt->fetch()) $errors[] = 'Course code already exists.';
                    if (!$errors) {
                        $stmt = $pdo->prepare('INSERT INTO courses (code,title,description,lecturer_id) VALUES (?,?,?,?)');
                        $stmt->execute([$code, $title, $description, $lecturerId]);
                        set_flash('success', 'Course created successfully.');
                        redirect(base_url('admin/courses.php'));
                    }
                } else {
                    $stmt = $pdo->prepare('SELECT id FROM courses WHERE code = ? AND id <> ? LIMIT 1');
                    $stmt->execute([$code, $id]);
                    if ($stmt->fetch()) $errors[] = 'Course code already used by another course.';
                    if (!$errors) {
                        $stmt = $pdo->prepare('UPDATE courses SET code=?, title=?, description=?, lecturer_id=? WHERE id=?');
                        $stmt->execute([$code, $title, $description, $lecturerId, $id]);
                        set_flash('success', 'Course updated successfully.');
                        redirect(base_url('admin/courses.php'));
                    }
                }
            }
            $editCourse = ['id'=>$id,'code'=>$code,'title'=>$title,'description'=>$description,'lecturer_id'=>$lecturerId];
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM courses WHERE id=?');
            $stmt->execute([$id]);
            set_flash('success', 'Course deleted.');
            redirect(base_url('admin/courses.php'));
        }
    } catch (Throwable $e) {
        app_log('Admin courses error: ' . $e->getMessage());
        $errors[] = 'An error occurred. Please try again.';
    }
}

if (isset($_GET['edit']) && !$editCourse) {
    $editId = (int) $_GET['edit'];
    $stmt = $pdo->prepare('SELECT id, code, title, description, lecturer_id FROM courses WHERE id=?');
    $stmt->execute([$editId]);
    $editCourse = $stmt->fetch() ?: null;
}

$courses = $pdo->query('SELECT c.id,c.code,c.title,c.description,c.created_at,u.full_name AS lecturer_name
                        FROM courses c LEFT JOIN users u ON u.id=c.lecturer_id
                        ORDER BY c.created_at DESC')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Manage Courses</h1>
  <a href="<?php echo e(base_url('admin/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card shadow-sm"><div class="card-body">
      <h2 class="h5"><?php echo $editCourse ? 'Edit Course' : 'Create Course'; ?></h2>
      <form method="post" action="courses.php">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="action" value="<?php echo $editCourse ? 'update' : 'create'; ?>">
        <input type="hidden" name="id" value="<?php echo e((string)($editCourse['id'] ?? 0)); ?>">
        <div class="mb-2"><label class="form-label">Course Code</label><input class="form-control" name="code" required value="<?php echo e($editCourse['code'] ?? ''); ?>" placeholder="e.g. ITE301"></div>
        <div class="mb-2"><label class="form-label">Title</label><input class="form-control" name="title" required minlength="3" value="<?php echo e($editCourse['title'] ?? ''); ?>"></div>
        <div class="mb-2"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"><?php echo e($editCourse['description'] ?? ''); ?></textarea></div>
        <div class="mb-3"><label class="form-label">Assign Lecturer</label>
          <select class="form-select" name="lecturer_id">
            <option value="0">-- Unassigned --</option>
            <?php foreach ($lecturers as $l): ?>
              <option value="<?php echo (int)$l['id']; ?>" <?php echo ((int)($editCourse['lecturer_id'] ?? 0) === (int)$l['id']) ? 'selected' : ''; ?>><?php echo e($l['full_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit"><?php echo $editCourse ? 'Update Course' : 'Create Course'; ?></button>
          <?php if ($editCourse): ?><a class="btn btn-outline-secondary" href="courses.php">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div></div>
  </div>

  <div class="col-lg-8">
    <div class="card shadow-sm"><div class="card-body">
      <h2 class="h5">All Courses</h2>
      <div class="table-responsive">
        <table class="table table-sm table-striped align-middle">
          <thead><tr><th>Code</th><th>Title</th><th>Lecturer</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($courses as $c): ?>
            <tr>
              <td><?php echo e($c['code']); ?></td>
              <td><?php echo e($c['title']); ?><div class="small text-muted"><?php echo e(mb_strimwidth((string)$c['description'], 0, 60, '...')); ?></div></td>
              <td><?php echo e($c['lecturer_name'] ?? 'Unassigned'); ?></td>
              <td>
                <a class="btn btn-sm btn-outline-primary" href="courses.php?edit=<?php echo (int)$c['id']; ?>">Edit</a>
                <form method="post" action="courses.php" class="d-inline" onsubmit="return confirm('Delete this course? Related records will also be removed.');">
                  <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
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
