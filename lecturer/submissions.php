<?php
/**
 * lecturer/submissions.php
 * Lecturer reviews submissions, awards marks, and provides feedback.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['lecturer']);
$pdo = get_db_connection();
$user = current_user();
$lecturerId = (int)$user['id'];
$pageTitle = 'Review Submissions';

$assignmentId = (int)($_GET['assignment_id'] ?? $_POST['assignment_id'] ?? 0);
// Verify assignment belongs to lecturer.
$astmt = $pdo->prepare('SELECT a.id,a.title,a.max_marks,a.deadline,c.code,c.title AS course_title FROM assignments a JOIN courses c ON c.id=a.course_id WHERE a.id=? AND c.lecturer_id=?');
$astmt->execute([$assignmentId, $lecturerId]);
$assignment = $astmt->fetch();
if (!$assignment) { set_flash('danger','Assignment not found.'); redirect(base_url('lecturer/assignments.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $submissionId = (int)($_POST['submission_id'] ?? 0);
    $marks = $_POST['marks'] === '' ? null : (float)$_POST['marks'];
    $feedback = clean_text($_POST['feedback'] ?? '');
    $max = (float)$assignment['max_marks'];
    if ($marks !== null && ($marks < 0 || $marks > $max)) {
        set_flash('danger', 'Marks must be between 0 and ' . $max . '.');
    } else {
        // Ensure submission belongs to this assignment.
        $stmt = $pdo->prepare('UPDATE submissions SET marks=?, feedback=? WHERE id=? AND assignment_id=?');
        $stmt->execute([$marks, $feedback, $submissionId, $assignmentId]);
        set_flash('success', 'Grade/feedback saved.');
    }
    redirect(base_url('lecturer/submissions.php?assignment_id=' . $assignmentId));
}

$stmt = $pdo->prepare('SELECT s.id,s.file_path,s.submitted_at,s.marks,s.feedback,u.full_name,u.email
                       FROM submissions s JOIN users u ON u.id=s.student_id
                       WHERE s.assignment_id=? ORDER BY s.submitted_at DESC');
$stmt->execute([$assignmentId]);
$subs = $stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h3 mb-1">Review Submissions</h1>
    <p class="text-muted mb-0"><?php echo e($assignment['code'].' - '.$assignment['title']); ?> | Max: <?php echo (int)$assignment['max_marks']; ?></p>
  </div>
  <a href="<?php echo e(base_url('lecturer/assignments.php')); ?>" class="btn btn-outline-secondary btn-sm">Back</a>
</div>
<div class="card shadow-sm"><div class="card-body">
<div class="table-responsive"><table class="table table-striped align-middle">
<thead><tr><th>Student</th><th>Submitted</th><th>File</th><th>Marks</th><th>Feedback</th><th>Save</th></tr></thead>
<tbody>
<?php foreach($subs as $s): ?>
<tr>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
    <input type="hidden" name="assignment_id" value="<?php echo $assignmentId; ?>">
    <input type="hidden" name="submission_id" value="<?php echo (int)$s['id']; ?>">
    <td><div><?php echo e($s['full_name']); ?></div><div class="small text-muted"><?php echo e($s['email']); ?></div></td>
    <td><?php echo e(date('Y-m-d H:i', strtotime($s['submitted_at']))); ?></td>
    <td><a href="<?php echo e(base_url($s['file_path'])); ?>" target="_blank">Download</a></td>
    <td style="min-width:120px"><input class="form-control form-control-sm" type="number" step="0.01" min="0" max="<?php echo (int)$assignment['max_marks']; ?>" name="marks" value="<?php echo $s['marks']!==null?e((string)$s['marks']):''; ?>"></td>
    <td style="min-width:220px"><input class="form-control form-control-sm" type="text" name="feedback" value="<?php echo e($s['feedback'] ?? ''); ?>"></td>
    <td><button class="btn btn-sm btn-primary" type="submit">Save</button></td>
  </form>
</tr>
<?php endforeach; if(!$subs): ?><tr><td colspan="6" class="text-center text-muted">No submissions yet.</td></tr><?php endif; ?>
</tbody></table></div>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
