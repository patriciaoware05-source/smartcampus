<?php
/**
 * includes/header.php
 * Shared HTML head and top navigation. Expects $pageTitle optional.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user = $_SESSION['user'] ?? null;
$title = isset($pageTitle) ? $pageTitle . ' | SmartCampus Learning' : 'SmartCampus Learning';
$current = basename($_SERVER['PHP_SELF']);
$role = $user['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/smartcampus/assets/css/style.css" rel="stylesheet">
    <script src="/smartcampus/assets/js/main.js" defer></script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand fw-bold" href="/smartcampus/index.php">SmartCampus Learning</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php if ($role === 'student'): ?>
          <li class="nav-item"><a class="nav-link <?php echo $current==='dashboard.php'?'active':''; ?>" href="/smartcampus/student/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='courses.php'?'active':''; ?>" href="/smartcampus/student/courses.php">Courses</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='assignments.php'?'active':''; ?>" href="/smartcampus/student/assignments.php">Assignments</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='materials.php'?'active':''; ?>" href="/smartcampus/student/materials.php">Materials</a></li>
          <li class="nav-item"><a class="nav-link <?php echo in_array($current,['quizzes.php','quiz_take.php'])?'active':''; ?>" href="/smartcampus/student/quizzes.php">Quizzes</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='messages.php'?'active':''; ?>" href="/smartcampus/student/messages.php">Messages</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='notifications.php'?'active':''; ?>" href="/smartcampus/student/notifications.php">Notifications</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='transcript.php'?'active':''; ?>" href="/smartcampus/student/transcript.php">Transcript</a></li>
        <?php elseif ($role === 'lecturer'): ?>
          <li class="nav-item"><a class="nav-link <?php echo $current==='dashboard.php'?'active':''; ?>" href="/smartcampus/lecturer/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='courses.php'?'active':''; ?>" href="/smartcampus/lecturer/courses.php">Courses</a></li>
          <li class="nav-item"><a class="nav-link <?php echo in_array($current,['assignments.php','submissions.php'])?'active':''; ?>" href="/smartcampus/lecturer/assignments.php">Assignments</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='materials.php'?'active':''; ?>" href="/smartcampus/lecturer/materials.php">Materials</a></li>
          <li class="nav-item"><a class="nav-link <?php echo in_array($current,['quizzes.php','quiz_manage.php'])?'active':''; ?>" href="/smartcampus/lecturer/quizzes.php">Quizzes</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='messages.php'?'active':''; ?>" href="/smartcampus/lecturer/messages.php">Messages</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='notifications.php'?'active':''; ?>" href="/smartcampus/lecturer/notifications.php">Notifications</a></li>
        <?php elseif ($role === 'admin'): ?>
          <li class="nav-item"><a class="nav-link <?php echo $current==='dashboard.php'?'active':''; ?>" href="/smartcampus/admin/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='users.php'?'active':''; ?>" href="/smartcampus/admin/users.php">Users</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='courses.php'?'active':''; ?>" href="/smartcampus/admin/courses.php">Courses</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='reports.php'?'active':''; ?>" href="/smartcampus/admin/reports.php">Reports</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='messages.php'?'active':''; ?>" href="/smartcampus/admin/messages.php">Messages</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='notifications.php'?'active':''; ?>" href="/smartcampus/admin/notifications.php">Notifications</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto">
        <?php if ($user): ?>
          <li class="nav-item"><span class="nav-link">Hello, <?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?>)</span></li>
          <li class="nav-item"><a class="nav-link" href="/smartcampus/logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link <?php echo $current==='index.php'?'active':''; ?>" href="/smartcampus/index.php">Login</a></li>
          <li class="nav-item"><a class="nav-link <?php echo $current==='register.php'?'active':''; ?>" href="/smartcampus/register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php
$flash = $_SESSION['flash'] ?? null;
if ($flash):
    unset($_SESSION['flash']);
?>
  <div class="alert alert-<?php echo htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8'); ?> alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>
