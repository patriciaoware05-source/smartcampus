<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = get_db_connection();
$user = current_user();
$uid = (int)$user['id'];
$pageTitle = 'Messages';
$users = $pdo->prepare('SELECT id, full_name, role FROM users WHERE id<>? ORDER BY role, full_name');
$users->execute([$uid]);
$contacts = $users->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4"><div class="card shadow-sm"><div class="card-body">
    <h1 class="h5">Send Message</h1>
    <form id="msgForm" data-api="<?php echo e(base_url('api/messages.php')); ?>">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <input type="hidden" name="action" value="send">
      <div class="mb-2"><label class="form-label">To</label><select class="form-select" name="receiver_id" id="receiver_id" required>
        <option value="">Select recipient</option>
        <?php foreach($contacts as $c): ?><option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['full_name'].' ('.$c['role'].')'); ?></option><?php endforeach; ?>
      </select></div>
      <div class="mb-2"><label class="form-label">Message</label><textarea class="form-control" name="body" id="msgBody" rows="4" maxlength="2000" required></textarea></div>
      <button class="btn btn-primary w-100" type="submit">Send</button>
      <div id="msgStatus" class="small mt-2 text-muted"></div>
    </form>
  </div></div></div>
  <div class="col-lg-8"><div class="card shadow-sm"><div class="card-body">
    <div class="d-flex justify-content-between"><h2 class="h5">Inbox</h2><button class="btn btn-sm btn-outline-secondary" id="refreshMsgs">Refresh</button></div>
    <div id="inbox" class="list-group list-group-flush"></div>
  </div></div></div>
</div>
<script src="<?php echo e(base_url('assets/js/messages.js')); ?>" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
