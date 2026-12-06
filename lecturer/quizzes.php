<?php
/**
 * lecturer/quizzes.php
 * Lecturer creates quizzes for assigned courses and views quiz stats.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['lecturer']);
$pdo = get_db_connection();
$user = current_user();
$lecturerId = (int)$user['id'];
$pageTitle = 'Quizzes';

$cstmt = $pdo->prepare('SELECT id, code, title FROM courses WHERE lecturer_id=? ORDER BY code');
$cstmt->execute([$lecturerId]);
$courses = $cstmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    if ($action === 'create') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $title = clean_text($_POST['title'] ?? '');
        $timeLimit = (int)($_POST['time_limit_minutes'] ?? 15);
        $own = $pdo->prepare('SELECT id FROM courses WHERE id=? AND lecturer_id=?');
        $own->execute([$courseId,$lecturerId]);
        if (!$own->fetch()) { set_flash('danger','Invalid course.'); redirect(base_url('lecturer/quizzes.php')); }
        if ($title === '' || strlen($title) < 3) { set_flash('danger','Title must be at least 3 characters.'); redirect(base_url('lecturer/quizzes.php')); }
        if ($timeLimit < 1 || $timeLimit > 180) $timeLimit = 15;
        $stmt = $pdo->prepare('INSERT INTO quizzes (course_id,title,time_limit_minutes) VALUES (?,?,?)');
        $stmt->execute([$courseId,$title,$timeLimit]);
        set_flash('success','Quiz created. Add questions now.');
        redirect(base_url('lecturer/quiz_manage.php?id=' . (int)$pdo->lastInsertId()));
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $own = $pdo->prepare(
            'SELECT q.id FROM quizzes q
             JOIN courses c ON c.id = q.course_id
             WHERE q.id = ? AND c.lecturer_id = ? LIMIT 1'
        );
        $own->execute([$id, $lecturerId]);
        if (!$own->fetch()) {
            set_flash('danger', 'Quiz not found.');
            redirect(base_url('lecturer/quizzes.php'));
        }
        $stmt = $pdo->prepare('DELETE FROM quizzes WHERE id = ?');
        $stmt->execute([$id]);
        set_flash('success', 'Quiz deleted.');
        redirect(base_url('lecturer/quizzes.php'));
    }
}

$stmt = $pdo->prepare(
    'SELECT q.id,q.title,q.time_limit_minutes,q.created_at,c.code,c.title AS course_title,
            (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id=q.id) AS question_count,
            (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id=q.id) AS attempt_count
     FROM quizzes q JOIN courses c ON c.id=q.course_id
     WHERE c.lecturer_id=? ORDER BY q.created_at DESC'
);
$stmt->execute([$lecturerId]);
$quizzes = $stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 mb-0">Quizzes</h1><a href="<?php echo e(base_url('lecturer/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back</a></div>
<div class="row g-4">
<div class="col-lg-4"><div class="card shadow-sm"><div class="card-body">
  <h2 class="h5">Create Quiz</h2>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="create">
    <div class="mb-2"><label class="form-label">Course</label><select class="form-select" name="course_id" required><option value="">Select course</option><?php foreach($courses as $c): ?><option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['code'].' - '.$c['title']); ?></option><?php endforeach; ?></select></div>
    <div class="mb-2"><label class="form-label">Title</label><input class="form-control" name="title" required minlength="3"></div>
    <div class="mb-3"><label class="form-label">Time Limit (minutes)</label><input class="form-control" type="number" name="time_limit_minutes" value="15" min="1" max="180"></div>
    <button class="btn btn-primary w-100" type="submit">Create Quiz</button>
  </form>
</div></div></div>
<div class="col-lg-8"><div class="card shadow-sm"><div class="card-body">
  <h2 class="h5">Your Quizzes</h2>
  <div class="table-responsive"><table class="table table-sm table-striped align-middle"><thead><tr><th>Course</th><th>Title</th><th>Questions</th><th>Attempts</th><th>Actions</th></tr></thead><tbody>
  <?php foreach($quizzes as $q): ?>
    <tr>
      <td><?php echo e($q['code']); ?></td>
      <td><?php echo e($q['title']); ?><div class="small text-muted"><?php echo (int)$q['time_limit_minutes']; ?> min</div></td>
      <td><?php echo (int)$q['question_count']; ?></td>
      <td><?php echo (int)$q['attempt_count']; ?></td>
      <td>
        <a class="btn btn-sm btn-outline-primary" href="quiz_manage.php?id=<?php echo (int)$q['id']; ?>">Manage</a>
        <form method="post" class="d-inline" onsubmit="return confirm('Delete quiz?');"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$q['id']; ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
      </td>
    </tr>
  <?php endforeach; if(!$quizzes): ?><tr><td colspan="5" class="text-muted text-center">No quizzes yet.</td></tr><?php endif; ?>
  </tbody></table></div>
</div></div></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
