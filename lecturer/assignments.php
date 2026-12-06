<?php
/**
 * lecturer/assignments.php
 * Lecturer assignment management: create assignments and view submissions to grade.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['lecturer']);
$pdo = get_db_connection();
$user = current_user();
$lecturerId = (int) $user['id'];
$pageTitle = 'Manage Assignments';
$errors = [];

// Get lecturer courses for dropdown.
$cstmt = $pdo->prepare('SELECT id, code, title FROM courses WHERE lecturer_id = ? ORDER BY code');
$cstmt->execute([$lecturerId]);
$courses = $cstmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    if ($action === 'create') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $title = clean_text($_POST['title'] ?? '');
        $instructions = clean_text($_POST['instructions'] ?? '');
        $deadline = clean_text($_POST['deadline'] ?? '');
        $maxMarks = (int) ($_POST['max_marks'] ?? 100);
        $allowResub = isset($_POST['allow_resubmission']) ? 1 : 0;

        // Validate ownership and inputs.
        $own = $pdo->prepare('SELECT id FROM courses WHERE id=? AND lecturer_id=?');
        $own->execute([$courseId, $lecturerId]);
        if (!$own->fetch()) $errors[] = 'Invalid course selection.';
        if ($title === '' || strlen($title) < 3) $errors[] = 'Title must be at least 3 characters.';
        if ($deadline === '' || strtotime($deadline) === false) $errors[] = 'Valid deadline is required.';
        if ($maxMarks < 1 || $maxMarks > 1000) $errors[] = 'Max marks must be between 1 and 1000.';

        if (!$errors) {
            $stmt = $pdo->prepare('INSERT INTO assignments (course_id,title,instructions,deadline,max_marks,allow_resubmission) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$courseId, $title, $instructions, date('Y-m-d H:i:s', strtotime($deadline)), $maxMarks, $allowResub]);
            set_flash('success', 'Assignment created.');
            redirect(base_url('lecturer/assignments.php'));
        }
    }
}

$stmt = $pdo->prepare(
    'SELECT a.id,a.title,a.deadline,a.max_marks,a.allow_resubmission,c.code,c.title AS course_title,
            (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id=a.id) AS submission_count
     FROM assignments a JOIN courses c ON c.id=a.course_id
     WHERE c.lecturer_id=? ORDER BY a.deadline DESC'
);
$stmt->execute([$lecturerId]);
$assignments = $stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Assignments</h1>
  <a href="<?php echo e(base_url('lecturer/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back</a>
</div>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card shadow-sm"><div class="card-body">
      <h2 class="h5">Create Assignment</h2>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="action" value="create">
        <div class="mb-2"><label class="form-label">Course</label><select class="form-select" name="course_id" required>
          <option value="">Select course</option>
          <?php foreach($courses as $c): ?><option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['code'].' - '.$c['title']); ?></option><?php endforeach; ?>
        </select></div>
        <div class="mb-2"><label class="form-label">Title</label><input class="form-control" name="title" required minlength="3"></div>
        <div class="mb-2"><label class="form-label">Instructions</label><textarea class="form-control" name="instructions" rows="3"></textarea></div>
        <div class="mb-2"><label class="form-label">Deadline</label><input class="form-control" type="datetime-local" name="deadline" required></div>
        <div class="mb-2"><label class="form-label">Max Marks</label><input class="form-control" type="number" name="max_marks" value="100" min="1" max="1000" required></div>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="allow_resubmission" id="allow_resubmission"><label class="form-check-label" for="allow_resubmission">Allow resubmission</label></div>
        <button class="btn btn-primary w-100" type="submit">Create Assignment</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-8">
    <div class="card shadow-sm"><div class="card-body">
      <h2 class="h5">Your Assignments</h2>
      <div class="table-responsive"><table class="table table-sm table-striped align-middle">
        <thead><tr><th>Course</th><th>Title</th><th>Deadline</th><th>Submissions</th><th></th></tr></thead>
        <tbody>
        <?php foreach($assignments as $a): ?>
          <tr>
            <td><?php echo e($a['code']); ?></td>
            <td><?php echo e($a['title']); ?><div class="small text-muted">Max: <?php echo (int)$a['max_marks']; ?> <?php echo $a['allow_resubmission']?'| Resubmission':'| No resubmission'; ?></div></td>
            <td><?php echo e(date('Y-m-d H:i', strtotime($a['deadline']))); ?></td>
            <td><?php echo (int)$a['submission_count']; ?></td>
            <td><a class="btn btn-sm btn-outline-primary" href="submissions.php?assignment_id=<?php echo (int)$a['id']; ?>">Review</a></td>
          </tr>
        <?php endforeach; if(!$assignments): ?><tr><td colspan="5" class="text-muted text-center">No assignments yet.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </div></div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
