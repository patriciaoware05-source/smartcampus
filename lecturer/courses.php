<?php
/**
 * lecturer/courses.php
 * Lecturer view of assigned courses with enrollment and activity counts.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['lecturer']);
$pdo = get_db_connection();
$user = current_user();
$lecturerId = (int) $user['id'];
$pageTitle = 'My Courses';

$stmt = $pdo->prepare(
    'SELECT c.id, c.code, c.title, c.description, c.created_at,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count,
            (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS assignment_count,
            (SELECT COUNT(*) FROM quizzes q WHERE q.course_id = c.id) AS quiz_count,
            (SELECT COUNT(*) FROM materials m WHERE m.course_id = c.id) AS material_count
     FROM courses c
     WHERE c.lecturer_id = ?
     ORDER BY c.code ASC'
);
$stmt->execute([$lecturerId]);
$courses = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h3 mb-1">My Assigned Courses</h1>
    <p class="text-muted mb-0">Courses assigned to you by the administrator.</p>
  </div>
  <a href="<?php echo e(base_url('lecturer/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>Code</th><th>Title</th><th>Students</th><th>Assignments</th><th>Quizzes</th><th>Materials</th></tr></thead>
        <tbody>
        <?php foreach ($courses as $c): ?>
          <tr>
            <td><span class="badge text-bg-light border"><?php echo e($c['code']); ?></span></td>
            <td>
              <div class="fw-semibold"><?php echo e($c['title']); ?></div>
              <div class="small text-muted"><?php echo e(mb_strimwidth((string)$c['description'], 0, 80, '...')); ?></div>
            </td>
            <td><?php echo (int) $c['student_count']; ?></td>
            <td><?php echo (int) $c['assignment_count']; ?></td>
            <td><?php echo (int) $c['quiz_count']; ?></td>
            <td><?php echo (int) $c['material_count']; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$courses): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No courses assigned yet. Contact the administrator.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
