<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);
require_once __DIR__ . '/../libs/simple_pdf.php';
$pdo = get_db_connection();
$user = current_user();
$studentId = (int)$user['id'];

$rows = get_student_transcript_rows($pdo, $studentId);

$pdf = new SimplePDF();
$pdf->addPage();
$pdf->setFont(18); $pdf->text(40, 'SmartCampus Learning - Academic Transcript'); $pdf->ln(26);
$pdf->setFont(11); $pdf->text(40, 'Student: ' . $user['full_name']); $pdf->ln(16);
$pdf->text(40, 'Email: ' . $user['email']); $pdf->ln(16);
$pdf->text(40, 'Generated: ' . date('Y-m-d H:i:s')); $pdf->ln(20);
$pdf->line(40, $pdf->getY()+10, 555, $pdf->getY()+10); $pdf->ln(18);
$pdf->setFont(10);
$pdf->cellRow(['Code','Course','Assign','Quiz','Overall','Grade'], [60,210,60,60,65,40]);
$pdf->line(40, $pdf->getY()+10, 555, $pdf->getY()+10); $pdf->ln(10);
foreach ($rows as $r) {
    $a = $r['assignment_avg'];
    $q = $r['quiz_avg'];
    $course = mb_strimwidth($r['title'], 0, 34, '...');
    $pdf->cellRow([
        $r['code'], $course,
        $a !== null ? number_format($a, 1) . '%' : 'N/A',
        $q !== null ? number_format($q, 1) . '%' : 'N/A',
        $r['overall'] !== null ? number_format($r['overall'], 1) . '%' : 'N/A',
        $r['grade']
    ], [60, 210, 60, 60, 65, 40]);
}
if (!$rows) { $pdf->text(40,'No enrolled courses found.'); $pdf->ln(16); }
$pdf->ln(10); $pdf->setFont(9); $pdf->text(40, 'This is a system-generated transcript for academic project use.');
$pdf->output('transcript_' . preg_replace('/[^A-Za-z0-9_\-]/','_', $user['full_name']) . '.pdf');
