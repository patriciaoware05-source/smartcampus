<?php
/**
 * student/quiz_take.php
 * Student attempts a quiz; answers auto-graded on submit; score stored.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);
$pdo = get_db_connection();
$user = current_user();
$studentId = (int)$user['id'];
$pageTitle = 'Take Quiz';

$quizId = (int)($_GET['id'] ?? $_POST['quiz_id'] ?? 0);
// Verify student is enrolled in quiz course.
$stmt = $pdo->prepare('SELECT q.id,q.title,q.time_limit_minutes,c.code,c.title AS course_title
                       FROM quizzes q JOIN courses c ON c.id=q.course_id
                       JOIN enrollments e ON e.course_id=c.id
                       WHERE q.id=? AND e.student_id=? LIMIT 1');
$stmt->execute([$quizId,$studentId]);
$quiz = $stmt->fetch();
if (!$quiz) { set_flash('danger','Quiz not found or not enrolled.'); redirect(base_url('student/quizzes.php')); }

$qstmt = $pdo->prepare('SELECT id,question_text,option_a,option_b,option_c,option_d,correct_option,marks FROM quiz_questions WHERE quiz_id=? ORDER BY id ASC');
$qstmt->execute([$quizId]);
$questions = $qstmt->fetchAll();
if (!$questions) { set_flash('warning','This quiz has no questions yet.'); redirect(base_url('student/quizzes.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $total = 0.0; $earned = 0.0;
    foreach ($questions as $q) {
        $total += (float)$q['marks'];
        $ans = clean_text($_POST['q_' . $q['id']] ?? '');
        if (in_array($ans,['A','B','C','D'],true) && $ans === $q['correct_option']) {
            $earned += (float)$q['marks'];
        }
    }
    $score = $total > 0 ? round(($earned / $total) * 100, 2) : 0.00;
    $ins = $pdo->prepare('INSERT INTO quiz_attempts (quiz_id,student_id,score) VALUES (?,?,?)');
    $ins->execute([$quizId,$studentId,$score]);
    set_flash('success', 'Quiz submitted. Score: ' . $score . '% (' . $earned . '/' . $total . ' marks).');
    redirect(base_url('student/quizzes.php'));
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h1 class="h3 mb-1"><?php echo e($quiz['title']); ?></h1><p class="text-muted mb-0"><?php echo e($quiz['code'].' - '.$quiz['course_title']); ?> | Time limit: <?php echo (int)$quiz['time_limit_minutes']; ?> min</p></div>
  <a href="<?php echo e(base_url('student/quizzes.php')); ?>" class="btn btn-outline-secondary btn-sm">Back</a>
</div>
<form method="post">
  <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
  <input type="hidden" name="quiz_id" value="<?php echo $quizId; ?>">
  <?php foreach($questions as $i=>$q): ?>
    <div class="card shadow-sm mb-3"><div class="card-body">
      <p class="fw-semibold mb-2">Q<?php echo $i+1; ?>. <?php echo e($q['question_text']); ?> <span class="text-muted small">(<?php echo (int)$q['marks']; ?> mark)</span></p>
      <?php foreach(['A'=>$q['option_a'],'B'=>$q['option_b'],'C'=>$q['option_c'],'D'=>$q['option_d']] as $opt=>$txt): if($txt===null||$txt==='') continue; ?>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="q_<?php echo (int)$q['id']; ?>" id="q<?php echo (int)$q['id'].$opt; ?>" value="<?php echo $opt; ?>" required>
          <label class="form-check-label" for="q<?php echo (int)$q['id'].$opt; ?>"><?php echo $opt . '. ' . e($txt); ?></label>
        </div>
      <?php endforeach; ?>
    </div></div>
  <?php endforeach; ?>
  <button class="btn btn-primary" type="submit">Submit Quiz</button>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
