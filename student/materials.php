<?php
/**
 * student/materials.php
 * Student views/downloads materials for enrolled courses only.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);
$pdo = get_db_connection();
$user = current_user();
$studentId = (int)$user['id'];
$pageTitle = 'Course Materials';

$stmt = $pdo->prepare(
    'SELECT m.id,m.title,m.type,m.file_path_or_url,m.uploaded_at,c.code,c.title AS course_title
     FROM materials m
     JOIN courses c ON c.id=m.course_id
     JOIN enrollments e ON e.course_id=c.id
     WHERE e.student_id=?
     ORDER BY c.code ASC, m.uploaded_at DESC'
);
$stmt->execute([$studentId]);
$materials = $stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 mb-0">Course Materials</h1><a href="<?php echo e(base_url('student/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back</a></div>
<div class="card shadow-sm"><div class="card-body">
<div class="table-responsive"><table class="table table-striped align-middle">
<thead><tr><th>Course</th><th>Title</th><th>Type</th><th>Uploaded</th><th>Access</th></tr></thead><tbody>
<?php foreach($materials as $m): ?>
  <tr>
    <td><span class="badge text-bg-light border"><?php echo e($m['code']); ?></span><div class="small text-muted"><?php echo e($m['course_title']); ?></div></td>
    <td><?php echo e($m['title']); ?></td><td><?php echo e($m['type']); ?></td><td><?php echo e(date('Y-m-d', strtotime($m['uploaded_at']))); ?></td>
    <td>
      <?php if($m['type']==='link'): ?>
        <a class="btn btn-sm btn-outline-primary" href="<?php echo e($m['file_path_or_url']); ?>" target="_blank" rel="noopener">Open Link</a>
      <?php else: ?>
        <a class="btn btn-sm btn-outline-primary" href="<?php echo e(base_url('api/download.php?type=material&id='.(int)$m['id'])); ?>">Download</a>
      <?php endif; ?>
    </td>
  </tr>
<?php endforeach; if(!$materials): ?><tr><td colspan="5" class="text-muted text-center">No materials available. Enroll in courses to access materials.</td></tr><?php endif; ?>
</tbody></table></div>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
