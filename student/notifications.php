<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Notifications';
require_once __DIR__ . '/../includes/header.php';
?>
<div id="notificationsPage" data-api="<?php echo e(base_url('api/notifications.php')); ?>" data-csrf="<?php echo e(csrf_token()); ?>">
  <div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 mb-0">Notifications</h1><button id="markAll" class="btn btn-sm btn-outline-primary">Mark all read</button></div>
  <div class="card shadow-sm"><div class="card-body"><div id="notifList" class="list-group list-group-flush"></div></div></div>
</div>
<script src="<?php echo e(base_url('assets/js/notifications.js')); ?>" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
