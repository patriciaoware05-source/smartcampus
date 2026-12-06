<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);
$pdo = get_db_connection();
$user = current_user();
$studentId = (int)$user['id'];
$pageTitle = 'Transcript';

$rows = get_student_transcript_rows($pdo, $studentId);
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h1 class="h3 mb-1">Transcript</h1><p class="text-muted mb-0"><?php echo e($user['full_name']); ?> (<?php echo e($user['email']); ?>)</p></div>
  <a class="btn btn-primary" href="<?php echo e(base_url('student/transcript_export.php')); ?>">Download PDF</a>
</div>
<div class="card shadow-sm"><div class="card-body"><div class="table-responsive"><table class="table table-striped align-middle">
<thead><tr><th>Code</th><th>Course</th><th>Assignment Avg</th><th>Quiz Avg</th><th>Overall</th><th>Grade</th></tr></thead><tbody>
<?php foreach($rows as $r): ?>
<tr>
  <td><?php echo e($r['code']); ?></td><td><?php echo e($r['title']); ?></td>
  <td><?php echo $r['assignment_avg']!==null?e(number_format((float)$r['assignment_avg'],2)).'%':'N/A'; ?></td>
  <td><?php echo $r['quiz_avg']!==null?e(number_format((float)$r['quiz_avg'],2)).'%':'N/A'; ?></td>
  <td><?php echo $r['overall']!==null?e(number_format((float)$r['overall'],2)).'%':'N/A'; ?></td>
  <td><span class="badge text-bg-<?php echo $r['grade']==='N/A'?'secondary':($r['grade']==='F'?'danger':'success'); ?>"><?php echo e($r['grade']); ?></span></td>
</tr>
<?php endforeach; if(!$rows): ?><tr><td colspan="6" class="text-muted text-center">No enrolled courses found.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
