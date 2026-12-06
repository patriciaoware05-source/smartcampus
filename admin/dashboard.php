<?php
/**
 * admin/dashboard.php
 * Admin dashboard: shows platform-wide counts.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';

$pdo = get_db_connection();
$user = current_user();
$counts = ['students'=>0,'lecturers'=>0,'courses'=>0,'enrollments'=>0];
try {
    $counts['students'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
    $counts['lecturers'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='lecturer'")->fetchColumn();
    $counts['courses'] = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $counts['enrollments'] = (int)$pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();
} catch (Throwable $e) {
    app_log('Admin dashboard error: ' . $e->getMessage());
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h1 class="h3 mb-1">Admin Dashboard</h1><p class="text-muted mb-0">Welcome, <?php echo e($user['full_name']); ?>.</p></div>
  <span class="badge text-bg-primary">Admin</span>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Students</div><div class="fs-3 fw-bold"><?php echo $counts['students']; ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Lecturers</div><div class="fs-3 fw-bold"><?php echo $counts['lecturers']; ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Courses</div><div class="fs-3 fw-bold"><?php echo $counts['courses']; ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Enrollments</div><div class="fs-3 fw-bold"><?php echo $counts['enrollments']; ?></div></div></div></div>
</div>

<div class="card shadow-sm"><div class="card-body">
  <h2 class="h5">Administration</h2>
  <p class="text-muted">Manage platform users and courses from the links below.</p>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-primary" href="<?php echo e(base_url('admin/users.php')); ?>">Manage Users</a>
    <a class="btn btn-primary" href="<?php echo e(base_url('admin/courses.php')); ?>">Manage Courses</a>
    <a class="btn btn-outline-primary" href="<?php echo e(base_url('admin/courses.php')); ?>">Assign Lecturers</a>
    <a class="btn btn-outline-primary" href="<?php echo e(base_url('admin/reports.php')); ?>">Platform Reports</a>
  </div>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
