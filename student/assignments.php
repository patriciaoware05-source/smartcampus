<?php
/**
 * student/assignments.php
 * Student views assignments for enrolled courses, submits/resubmits work, sees grades/feedback.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);
$pdo = get_db_connection();
$user = current_user();
$studentId = (int)$user['id'];
$pageTitle = 'My Assignments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    if ($action === 'submit') {
        try {
            // Ensure assignment belongs to an enrolled course.
            $stmt = $pdo->prepare('SELECT a.id,a.allow_resubmission,a.deadline,c.title AS course_title
                                   FROM assignments a JOIN enrollments e ON e.course_id=a.course_id
                                   JOIN courses c ON c.id=a.course_id
                                   WHERE a.id=? AND e.student_id=? LIMIT 1');
            $stmt->execute([$assignmentId, $studentId]);
            $assignment = $stmt->fetch();
            if (!$assignment) {
                set_flash('danger','Assignment not found or not enrolled.');
                redirect(base_url('student/assignments.php'));
            }

            $existingStmt = $pdo->prepare('SELECT id,file_path FROM submissions WHERE assignment_id=? AND student_id=? LIMIT 1');
            $existingStmt->execute([$assignmentId, $studentId]);
            $existing = $existingStmt->fetch();
            if ($existing && !(int)$assignment['allow_resubmission']) {
                set_flash('warning','Resubmission is not allowed for this assignment.');
                redirect(base_url('student/assignments.php'));
            }

            $file = $_FILES['submission_file'] ?? null;
            if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                set_flash('danger','Please choose a file to upload.');
                redirect(base_url('student/assignments.php'));
            }
            [$ok, $pathOrErr] = save_upload($file, ['pdf','docx','zip','txt','jpg','jpeg','png'], ['application/pdf','application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip','application/x-zip-compressed','text/plain','image/jpeg','image/png'], 'submissions');
            if (!$ok) { set_flash('danger', $pathOrErr); redirect(base_url('student/assignments.php')); }

            if ($existing) {
                $up = $pdo->prepare('UPDATE submissions SET file_path=?, submitted_at=CURRENT_TIMESTAMP, marks=NULL, feedback=NULL WHERE id=?');
                $up->execute([$pathOrErr, (int)$existing['id']]);
                set_flash('success','Assignment resubmitted successfully.');
            } else {
                $ins = $pdo->prepare('INSERT INTO submissions (assignment_id,student_id,file_path) VALUES (?,?,?)');
                $ins->execute([$assignmentId, $studentId, $pathOrErr]);
                set_flash('success','Assignment submitted successfully.');
            }
        } catch (Throwable $e) {
            app_log('Student submission error: ' . $e->getMessage());
            set_flash('danger','Submission failed. Please try again.');
        }
        redirect(base_url('student/assignments.php'));
    }
}

$stmt = $pdo->prepare(
    'SELECT a.id,a.title,a.instructions,a.deadline,a.max_marks,a.allow_resubmission,c.code,c.title AS course_title,
            s.id AS submission_id,s.file_path,s.submitted_at,s.marks,s.feedback
     FROM assignments a
     JOIN courses c ON c.id=a.course_id
     JOIN enrollments e ON e.course_id=a.course_id
     LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=?
     WHERE e.student_id=?
     ORDER BY a.deadline ASC'
);
$stmt->execute([$studentId, $studentId]);
$assignments = $stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">My Assignments</h1>
  <a href="<?php echo e(base_url('student/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back</a>
</div>
<div class="row g-3">
<?php foreach($assignments as $a): $submitted = !empty($a['submission_id']); $canResubmit = !$submitted || (int)$a['allow_resubmission']; ?>
  <div class="col-12">
    <div class="card shadow-sm"><div class="card-body">
      <div class="d-flex justify-content-between flex-wrap gap-2">
        <div>
          <span class="badge text-bg-light border"><?php echo e($a['code']); ?></span>
          <h2 class="h5 mt-2 mb-1"><?php echo e($a['title']); ?></h2>
          <div class="text-muted small">Deadline: <?php echo e(date('Y-m-d H:i', strtotime($a['deadline']))); ?> | Max: <?php echo (int)$a['max_marks']; ?> | <?php echo (int)$a['allow_resubmission'] ? 'Resubmission allowed':'No resubmission'; ?></div>
        </div>
        <div><?php if($submitted): ?><span class="badge text-bg-success">Submitted</span><?php else: ?><span class="badge text-bg-warning">Pending</span><?php endif; ?></div>
      </div>
      <p class="mt-2 mb-2"><?php echo nl2br(e($a['instructions'] ?? '')); ?></p>
      <?php if($submitted): ?>
        <div class="small mb-2">Submitted: <?php echo e(date('Y-m-d H:i', strtotime($a['submitted_at']))); ?> - <a href="<?php echo e(base_url($a['file_path'])); ?>" target="_blank">View file</a></div>
        <div class="small mb-2"><strong>Marks:</strong> <?php echo $a['marks']!==null ? e((string)$a['marks']).'/'.(int)$a['max_marks'] : 'Not graded yet'; ?></div>
        <div class="small mb-2"><strong>Feedback:</strong> <?php echo $a['feedback'] ? e($a['feedback']) : 'No feedback yet'; ?></div>
      <?php endif; ?>
      <?php if($canResubmit): ?>
      <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="action" value="submit">
        <input type="hidden" name="assignment_id" value="<?php echo (int)$a['id']; ?>">
        <div class="col-md-8"><label class="form-label small"><?php echo $submitted ? 'Resubmit file' : 'Upload file'; ?></label><input class="form-control" type="file" name="submission_file" required></div>
        <div class="col-md-4"><button class="btn btn-primary w-100" type="submit"><?php echo $submitted ? 'Resubmit' : 'Submit'; ?></button></div>
      </form>
      <?php endif; ?>
    </div></div>
  </div>
<?php endforeach; if(!$assignments): ?><div class="col-12"><div class="alert alert-info">No assignments found. Enroll in courses first.</div></div><?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
