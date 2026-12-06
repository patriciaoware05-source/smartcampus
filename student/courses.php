<?php
/**
 * student/courses.php
 * Student course browsing and enrollment page.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);
$pdo = get_db_connection();
$user = current_user();
$studentId = (int) $user['id'];
$pageTitle = 'Browse Courses';

// Handle enrollment POST action.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    $courseId = (int) ($_POST['course_id'] ?? 0);
    if ($action === 'enroll' && $courseId > 0) {
        try {
            // Verify course exists.
            $chk = $pdo->prepare('SELECT id, title FROM courses WHERE id = ? LIMIT 1');
            $chk->execute([$courseId]);
            $course = $chk->fetch();
            if (!$course) {
                set_flash('danger', 'Course not found.');
            } else {
                // Insert enrollment; UNIQUE(student_id,course_id) prevents duplicates.
                $stmt = $pdo->prepare('INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)');
                $stmt->execute([$studentId, $courseId]);
                set_flash('success', 'Enrolled in ' . $course['title'] . ' successfully.');
            }
        } catch (PDOException $e) {
            // Duplicate enrollment (MySQL integrity constraint violation).
            if ($e->getCode() === '23000') {
                set_flash('warning', 'You are already enrolled in this course.');
            } else {
                app_log('Enrollment error: ' . $e->getMessage());
                set_flash('danger', 'Could not enroll. Please try again.');
            }
        }
        redirect(base_url('student/courses.php'));
    }
}

// Fetch all courses with lecturer name and enrollment status for this student.
$stmt = $pdo->prepare(
    'SELECT c.id, c.code, c.title, c.description, u.full_name AS lecturer_name,
            e.id AS enrollment_id, e.enrolled_at
     FROM courses c
     LEFT JOIN users u ON u.id = c.lecturer_id
     LEFT JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
     ORDER BY c.code ASC'
);
$stmt->execute([$studentId]);
$courses = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h3 mb-1">Browse Courses</h1>
    <p class="text-muted mb-0">View available courses and enroll.</p>
  </div>
  <a href="<?php echo e(base_url('student/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
</div>

<div class="row g-3">
  <?php foreach ($courses as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card shadow-sm h-100">
        <div class="card-body d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="badge text-bg-light border"><?php echo e($c['code']); ?></span>
            <?php if ($c['enrollment_id']): ?>
              <span class="badge text-bg-success">Enrolled</span>
            <?php endif; ?>
          </div>
          <h2 class="h6 mb-1"><?php echo e($c['title']); ?></h2>
          <p class="text-muted small mb-2">Lecturer: <?php echo e($c['lecturer_name'] ?? 'Unassigned'); ?></p>
          <p class="small flex-grow-1"><?php echo e($c['description'] ?? 'No description available.'); ?></p>
          <?php if ($c['enrollment_id']): ?>
            <div class="small text-muted mb-2">Enrolled: <?php echo e(date('Y-m-d', strtotime($c['enrolled_at']))); ?></div>
            <button class="btn btn-success btn-sm" disabled>Already Enrolled</button>
          <?php else: ?>
            <form method="post" action="courses.php">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
              <input type="hidden" name="action" value="enroll">
              <input type="hidden" name="course_id" value="<?php echo (int) $c['id']; ?>">
              <button class="btn btn-primary btn-sm" type="submit">Enroll</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$courses): ?>
    <div class="col-12"><div class="alert alert-info">No courses available yet.</div></div>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
