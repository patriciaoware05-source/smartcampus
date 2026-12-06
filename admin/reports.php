<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$pdo = get_db_connection();
$pageTitle = 'Platform Reports';

// Chart 1: enrollments per course
$enr = $pdo->query('SELECT c.code, COUNT(e.id) cnt FROM courses c LEFT JOIN enrollments e ON e.course_id=c.id GROUP BY c.id,c.code ORDER BY c.code')->fetchAll();
// Chart 2: users by role
$roles = $pdo->query("SELECT role, COUNT(*) cnt FROM users GROUP BY role ORDER BY role")->fetchAll();
// Chart 3: average quiz score per course
$quiz = $pdo->query('SELECT c.code, ROUND(AVG(qa.score),2) avg_score FROM courses c LEFT JOIN quizzes q ON q.course_id=c.id LEFT JOIN quiz_attempts qa ON qa.quiz_id=q.id GROUP BY c.id,c.code ORDER BY c.code')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Platform Reports</h1>
<div class="row g-4">
  <div class="col-lg-6"><div class="card shadow-sm"><div class="card-body"><h2 class="h6">Enrollments per Course</h2><canvas id="enrChart"></canvas></div></div></div>
  <div class="col-lg-6"><div class="card shadow-sm"><div class="card-body"><h2 class="h6">Users by Role</h2><canvas id="roleChart"></canvas></div></div></div>
  <div class="col-lg-12"><div class="card shadow-sm"><div class="card-body"><h2 class="h6">Average Quiz Score per Course (%)</h2><canvas id="quizChart"></canvas></div></div></div>
</div>
<script>
const enrLabels=<?php echo json_encode(array_column($enr,'code')); ?>;
const enrData=<?php echo json_encode(array_map('intval',array_column($enr,'cnt'))); ?>;
const roleLabels=<?php echo json_encode(array_column($roles,'role')); ?>;
const roleData=<?php echo json_encode(array_map('intval',array_column($roles,'cnt'))); ?>;
const quizLabels=<?php echo json_encode(array_column($quiz,'code')); ?>;
const quizData=<?php echo json_encode(array_map(fn($v)=>$v===null?0:(float)$v,array_column($quiz,'avg_score'))); ?>;
new Chart(document.getElementById('enrChart'),{type:'bar',data:{labels:enrLabels,datasets:[{label:'Enrollments',data:enrData,backgroundColor:'#0d6efd'}]}});
new Chart(document.getElementById('roleChart'),{type:'doughnut',data:{labels:roleLabels,datasets:[{data:roleData,backgroundColor:['#0d6efd','#198754','#ffc107']}]}}); 
new Chart(document.getElementById('quizChart'),{type:'line',data:{labels:quizLabels,datasets:[{label:'Avg score',data:quizData,borderColor:'#198754',tension:.2}]} ,options:{scales:{y:{beginAtZero:true,max:100}}}});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
