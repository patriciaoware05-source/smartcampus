<?php
/**
 * student/dashboard.php
 * Student dashboard: shows summary counts and quick links.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);
$pageTitle = 'Student Dashboard';
require_once __DIR__ . '/../includes/header.php';

$pdo = get_db_connection();
$user = current_user();
$studentId = (int) $user['id'];

// Simple counts for dashboard cards.
$counts = ['courses' => 0, 'assignments' => 0, 'quizzes' => 0, 'messages' => 0];
try {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM enrollments WHERE student_id = ?');
    $stmt->execute([$studentId]); $counts['courses'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM assignments a JOIN enrollments e ON e.course_id = a.course_id WHERE e.student_id = ?');
    $stmt->execute([$studentId]); $counts['assignments'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM quizzes q JOIN enrollments e ON e.course_id = q.course_id WHERE e.student_id = ?');
    $stmt->execute([$studentId]); $counts['quizzes'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
    $stmt->execute([$studentId]); $counts['messages'] = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    app_log('Student dashboard error: ' . $e->getMessage());
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h3 mb-1">Student Dashboard</h1>
    <p class="text-muted mb-0">Welcome, <?php echo e($user['full_name']); ?>.</p>
  </div>
  <span class="badge text-bg-primary">Student</span>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Enrolled Courses</div><div class="fs-3 fw-bold"><?php echo $counts['courses']; ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Assignments</div><div class="fs-3 fw-bold"><?php echo $counts['assignments']; ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Quizzes</div><div class="fs-3 fw-bold"><?php echo $counts['quizzes']; ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Unread Messages</div><div class="fs-3 fw-bold"><?php echo $counts['messages']; ?></div></div></div></div>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <h2 class="h5">Quick Access</h2>
    <p class="text-muted">Module pages will be connected in upcoming stages.</p>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-primary" href="<?php echo e(base_url('student/courses.php')); ?>">Browse Courses</a>
      <a class="btn btn-outline-primary" href="<?php echo e(base_url('student/assignments.php')); ?>">My Assignments</a>
      <a class="btn btn-outline-primary" href="<?php echo e(base_url('student/quizzes.php')); ?>">Quizzes</a>
      <a class="btn btn-outline-primary" href="<?php echo e(base_url('student/messages.php')); ?>">Messages</a>
      <a class="btn btn-outline-primary" href="<?php echo e(base_url('student/transcript.php')); ?>">Transcript</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
