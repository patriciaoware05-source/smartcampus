<?php
/**
 * student/quizzes.php
 * Student lists quizzes for enrolled courses and sees attempt history.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);
$pdo = get_db_connection();
$user = current_user();
$studentId = (int)$user['id'];
$pageTitle = 'Quizzes';

$stmt = $pdo->prepare(
    'SELECT q.id,q.title,q.time_limit_minutes,c.code,c.title AS course_title,
            (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id=q.id) AS question_count,
            (SELECT qa.score FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.student_id=? ORDER BY qa.attempted_at DESC LIMIT 1) AS last_score,
            (SELECT qa.attempted_at FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.student_id=? ORDER BY qa.attempted_at DESC LIMIT 1) AS last_attempted_at,
            (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.student_id=?) AS attempt_count
     FROM quizzes q
     JOIN courses c ON c.id=q.course_id
     JOIN enrollments e ON e.course_id=c.id
     WHERE e.student_id=?
     ORDER BY q.created_at DESC'
);
$stmt->execute([$studentId,$studentId,$studentId,$studentId]);
$quizzes = $stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 mb-0">Quizzes</h1><a href="<?php echo e(base_url('student/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back</a></div>
<div class="card shadow-sm"><div class="card-body"><div class="table-responsive"><table class="table table-striped align-middle">
<thead><tr><th>Course</th><th>Quiz</th><th>Questions</th><th>Last Score</th><th>Action</th></tr></thead><tbody>
<?php foreach($quizzes as $q): ?>
<tr>
  <td><span class="badge text-bg-light border"><?php echo e($q['code']); ?></span></td>
  <td><?php echo e($q['title']); ?><div class="small text-muted"><?php echo (int)$q['time_limit_minutes']; ?> min</div></td>
  <td><?php echo (int)$q['question_count']; ?></td>
  <td><?php echo $q['last_score']!==null ? e((string)$q['last_score']) : '<span class="text-muted">Not attempted</span>'; ?><?php if($q['last_attempted_at']): ?><div class="small text-muted"><?php echo e(date('Y-m-d H:i', strtotime($q['last_attempted_at']))); ?></div><?php endif; ?></td>
  <td>
    <?php if((int)$q['question_count']>0): ?>
      <a class="btn btn-sm btn-primary" href="quiz_take.php?id=<?php echo (int)$q['id']; ?>"><?php echo ((int)$q['attempt_count']>0)?'Attempt Again':'Take Quiz'; ?></a>
    <?php else: ?><span class="text-muted small">No questions</span><?php endif; ?>
  </td>
</tr>
<?php endforeach; if(!$quizzes): ?><tr><td colspan="5" class="text-muted text-center">No quizzes available. Enroll in courses first.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
