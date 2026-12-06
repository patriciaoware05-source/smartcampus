<?php
/**
 * lecturer/dashboard.php
 * Lecturer dashboard: shows assigned courses and activity counts.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['lecturer']);
$pageTitle = 'Lecturer Dashboard';
require_once __DIR__ . '/../includes/header.php';

$pdo = get_db_connection();
$user = current_user();
$lecturerId = (int) $user['id'];

$counts = ['courses' => 0, 'assignments' => 0, 'quizzes' => 0, 'submissions' => 0];
try {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE lecturer_id = ?');
    $stmt->execute([$lecturerId]); $counts['courses'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM assignments a JOIN courses c ON c.id=a.course_id WHERE c.lecturer_id = ?');
    $stmt->execute([$lecturerId]); $counts['assignments'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM quizzes q JOIN courses c ON c.id=q.course_id WHERE c.lecturer_id = ?');
    $stmt->execute([$lecturerId]); $counts['quizzes'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM submissions s JOIN assignments a ON a.id=s.assignment_id JOIN courses c ON c.id=a.course_id WHERE c.lecturer_id = ? AND s.marks IS NULL');
    $stmt->execute([$lecturerId]); $counts['submissions'] = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    app_log('Lecturer dashboard error: ' . $e->getMessage());
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h1 class="h3 mb-1">Lecturer Dashboard</h1><p class="text-muted mb-0">Welcome, <?php echo e($user['full_name']); ?>.</p></div>
  <span class="badge text-bg-primary">Lecturer</span>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Assigned Courses</div><div class="fs-3 fw-bold"><?php echo $counts['courses']; ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Assignments</div><div class="fs-3 fw-bold"><?php echo $counts['assignments']; ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Quizzes</div><div class="fs-3 fw-bold"><?php echo $counts['quizzes']; ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Ungraded Submissions</div><div class="fs-3 fw-bold"><?php echo $counts['submissions']; ?></div></div></div></div>
</div>

<div class="card shadow-sm"><div class="card-body">
  <h2 class="h5">Quick Access</h2>
  <p class="text-muted">Module pages will be connected in upcoming stages.</p>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-primary" href="<?php echo e(base_url('lecturer/courses.php')); ?>">My Courses</a>
    <a class="btn btn-outline-primary" href="<?php echo e(base_url('lecturer/assignments.php')); ?>">Create Assignment</a>
    <a class="btn btn-outline-primary" href="<?php echo e(base_url('lecturer/quizzes.php')); ?>">Create Quiz</a>
    <a class="btn btn-outline-primary" href="<?php echo e(base_url('lecturer/materials.php')); ?>">Upload Material</a>
    <a class="btn btn-outline-primary" href="<?php echo e(base_url('lecturer/messages.php')); ?>">Messages</a>
  </div>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
