<?php
/**
 * lecturer/quiz_manage.php
 * Lecturer adds/removes questions for a quiz they own.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['lecturer']);
$pdo = get_db_connection();
$user = current_user();
$lecturerId = (int)$user['id'];
$pageTitle = 'Manage Quiz';

$quizId = (int)($_GET['id'] ?? $_POST['quiz_id'] ?? 0);
$stmt = $pdo->prepare('SELECT q.id,q.title,q.time_limit_minutes,c.code,c.title AS course_title FROM quizzes q JOIN courses c ON c.id=q.course_id WHERE q.id=? AND c.lecturer_id=?');
$stmt->execute([$quizId,$lecturerId]);
$quiz = $stmt->fetch();
if (!$quiz) { set_flash('danger','Quiz not found.'); redirect(base_url('lecturer/quizzes.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    if ($action === 'add_question') {
        $qt = clean_text($_POST['question_text'] ?? '');
        $a = clean_text($_POST['option_a'] ?? '');
        $b = clean_text($_POST['option_b'] ?? '');
        $copt = clean_text($_POST['option_c'] ?? '');
        $dopt = clean_text($_POST['option_d'] ?? '');
        $correct = clean_text($_POST['correct_option'] ?? '');
        $marks = (int)($_POST['marks'] ?? 1);
        if ($qt===''||$a===''||$b==='') { set_flash('danger','Question, option A and B are required.'); redirect(base_url('lecturer/quiz_manage.php?id='.$quizId)); }
        if (!in_array($correct,['A','B','C','D'],true)) $correct='A';
        if (($correct==='C' && $copt==='') || ($correct==='D' && $dopt==='')) { set_flash('danger','Correct option must have a value.'); redirect(base_url('lecturer/quiz_manage.php?id='.$quizId)); }
        if ($marks<1||$marks>100) $marks=1;
        $ins = $pdo->prepare('INSERT INTO quiz_questions (quiz_id,question_text,option_a,option_b,option_c,option_d,correct_option,marks) VALUES (?,?,?,?,?,?,?,?)');
        $ins->execute([$quizId,$qt,$a,$b,$copt!==''?$copt:null,$dopt!==''?$dopt:null,$correct,$marks]);
        set_flash('success','Question added.');
        redirect(base_url('lecturer/quiz_manage.php?id='.$quizId));
    }
    if ($action === 'delete_question') {
        $qid = (int)($_POST['question_id'] ?? 0);
        $del = $pdo->prepare('DELETE qq FROM quiz_questions qq JOIN quizzes q ON q.id=qq.quiz_id JOIN courses c ON c.id=q.course_id WHERE qq.id=? AND q.id=? AND c.lecturer_id=?');
        $del->execute([$qid,$quizId,$lecturerId]);
        set_flash('success','Question deleted.');
        redirect(base_url('lecturer/quiz_manage.php?id='.$quizId));
    }
}

$qstmt = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id=? ORDER BY id ASC');
$qstmt->execute([$quizId]);
$questions = $qstmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><div><h1 class="h3 mb-1">Manage Quiz</h1><p class="text-muted mb-0"><?php echo e($quiz['code'].' - '.$quiz['title']); ?></p></div><a href="<?php echo e(base_url('lecturer/quizzes.php')); ?>" class="btn btn-outline-secondary btn-sm">Back</a></div>
<div class="row g-4">
<div class="col-lg-5"><div class="card shadow-sm"><div class="card-body">
  <h2 class="h5">Add Question</h2>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="add_question"><input type="hidden" name="quiz_id" value="<?php echo $quizId; ?>">
    <div class="mb-2"><label class="form-label">Question</label><textarea class="form-control" name="question_text" required></textarea></div>
    <div class="mb-2"><label class="form-label">Option A</label><input class="form-control" name="option_a" required></div>
    <div class="mb-2"><label class="form-label">Option B</label><input class="form-control" name="option_b" required></div>
    <div class="mb-2"><label class="form-label">Option C (optional)</label><input class="form-control" name="option_c"></div>
    <div class="mb-2"><label class="form-label">Option D (optional)</label><input class="form-control" name="option_d"></div>
    <div class="mb-2"><label class="form-label">Correct Option</label><select class="form-select" name="correct_option"><option>A</option><option>B</option><option>C</option><option>D</option></select></div>
    <div class="mb-3"><label class="form-label">Marks</label><input class="form-control" type="number" name="marks" value="1" min="1" max="100"></div>
    <button class="btn btn-primary w-100" type="submit">Add Question</button>
  </form>
</div></div></div>
<div class="col-lg-7"><div class="card shadow-sm"><div class="card-body">
  <h2 class="h5">Questions (<?php echo count($questions); ?>)</h2>
  <?php foreach($questions as $i=>$q): ?>
    <div class="border rounded p-3 mb-2">
      <div class="d-flex justify-content-between"><strong>Q<?php echo $i+1; ?>. <?php echo e($q['question_text']); ?></strong><span class="badge text-bg-secondary"><?php echo (int)$q['marks']; ?> mark(s)</span></div>
      <div class="small mt-2">A: <?php echo e($q['option_a']); ?></div>
      <div class="small">B: <?php echo e($q['option_b']); ?></div>
      <?php if($q['option_c']): ?><div class="small">C: <?php echo e($q['option_c']); ?></div><?php endif; ?>
      <?php if($q['option_d']): ?><div class="small">D: <?php echo e($q['option_d']); ?></div><?php endif; ?>
      <div class="small mt-1"><span class="text-success fw-semibold">Correct: <?php echo e($q['correct_option']); ?></span></div>
      <form method="post" class="mt-2" onsubmit="return confirm('Delete question?');"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="delete_question"><input type="hidden" name="quiz_id" value="<?php echo $quizId; ?>"><input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
    </div>
  <?php endforeach; if(!$questions): ?><p class="text-muted mb-0">No questions added yet.</p><?php endif; ?>
</div></div></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
