<?php
/**
 * lecturer/materials.php
 * Lecturer uploads and manages course materials for assigned courses.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['lecturer']);
$pdo = get_db_connection();
$user = current_user();
$lecturerId = (int)$user['id'];
$pageTitle = 'Course Materials';

$cstmt = $pdo->prepare('SELECT id, code, title FROM courses WHERE lecturer_id=? ORDER BY code');
$cstmt->execute([$lecturerId]);
$courses = $cstmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = clean_text($_POST['action'] ?? '');
    if ($action === 'upload') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $title = clean_text($_POST['title'] ?? '');
        $type = clean_text($_POST['type'] ?? 'other');
        $url = clean_text($_POST['url'] ?? '');
        $allowedTypes = ['pdf','docx','image','video','link','other'];
        $own = $pdo->prepare('SELECT id FROM courses WHERE id=? AND lecturer_id=?');
        $own->execute([$courseId,$lecturerId]);
        if (!$own->fetch()) { set_flash('danger','Invalid course.'); redirect(base_url('lecturer/materials.php')); }
        if ($title === '') { set_flash('danger','Title is required.'); redirect(base_url('lecturer/materials.php')); }
        if (!in_array($type,$allowedTypes,true)) $type='other';

        $pathOrUrl = '';
        if ($type === 'link') {
            if (!filter_var($url, FILTER_VALIDATE_URL)) { set_flash('danger','A valid URL is required for link materials.'); redirect(base_url('lecturer/materials.php')); }
            $pathOrUrl = $url;
        } else {
            $file = $_FILES['material_file'] ?? null;
            if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { set_flash('danger','Please choose a file.'); redirect(base_url('lecturer/materials.php')); }
            [$ok,$res] = save_upload($file, ['pdf','doc','docx','ppt','pptx','jpg','jpeg','png','mp4','zip','txt'], ['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/vnd.ms-powerpoint','application/vnd.openxmlformats-officedocument.presentationml.presentation','image/jpeg','image/png','video/mp4','application/zip','application/x-zip-compressed','text/plain'], 'materials');
            if (!$ok) { set_flash('danger',$res); redirect(base_url('lecturer/materials.php')); }
            $pathOrUrl = $res;
        }
        $stmt = $pdo->prepare('INSERT INTO materials (course_id,title,type,file_path_or_url,uploaded_by) VALUES (?,?,?,?,?)');
        $stmt->execute([$courseId,$title,$type,$pathOrUrl,$lecturerId]);
        set_flash('success','Material added.');
        redirect(base_url('lecturer/materials.php'));
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT m.id,m.file_path_or_url,m.type FROM materials m JOIN courses c ON c.id=m.course_id WHERE m.id=? AND c.lecturer_id=?');
        $stmt->execute([$id,$lecturerId]);
        $mat = $stmt->fetch();
        if ($mat) {
            $pdo->prepare('DELETE FROM materials WHERE id=?')->execute([$id]);
            if ($mat['type'] !== 'link') {
                $full = __DIR__ . '/../' . ltrim($mat['file_path_or_url'],'/');
                $realBase = realpath(__DIR__ . '/../uploads/materials');
                $realFile = realpath($full);
                if ($realBase && $realFile && strpos($realFile, $realBase) === 0 && is_file($realFile)) @unlink($realFile);
            }
            set_flash('success','Material deleted.');
        }
        redirect(base_url('lecturer/materials.php'));
    }
}

$stmt = $pdo->prepare('SELECT m.id,m.title,m.type,m.file_path_or_url,m.uploaded_at,c.code,c.title AS course_title
                       FROM materials m JOIN courses c ON c.id=m.course_id WHERE c.lecturer_id=? ORDER BY m.uploaded_at DESC');
$stmt->execute([$lecturerId]);
$materials = $stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 mb-0">Course Materials</h1><a href="<?php echo e(base_url('lecturer/dashboard.php')); ?>" class="btn btn-outline-secondary btn-sm">Back</a></div>
<div class="row g-4">
  <div class="col-lg-4"><div class="card shadow-sm"><div class="card-body">
    <h2 class="h5">Upload Material</h2>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="upload">
      <div class="mb-2"><label class="form-label">Course</label><select class="form-select" name="course_id" required><option value="">Select course</option><?php foreach($courses as $c): ?><option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['code'].' - '.$c['title']); ?></option><?php endforeach; ?></select></div>
      <div class="mb-2"><label class="form-label">Title</label><input class="form-control" name="title" required></div>
      <div class="mb-2"><label class="form-label">Type</label><select class="form-select" name="type" id="matType"><option value="pdf">PDF</option><option value="docx">DOCX</option><option value="image">Image</option><option value="video">Video</option><option value="link">Link</option><option value="other">Other</option></select></div>
      <div class="mb-2" id="fileWrap"><label class="form-label">File</label><input class="form-control" type="file" name="material_file"></div>
      <div class="mb-2 d-none" id="urlWrap"><label class="form-label">URL</label><input class="form-control" type="url" name="url" placeholder="https://..."></div>
      <button class="btn btn-primary w-100" type="submit">Add Material</button>
    </form>
  </div></div></div>
  <div class="col-lg-8"><div class="card shadow-sm"><div class="card-body">
    <h2 class="h5">Uploaded Materials</h2>
    <div class="table-responsive"><table class="table table-sm table-striped align-middle"><thead><tr><th>Course</th><th>Title</th><th>Type</th><th>Date</th><th>Action</th></tr></thead><tbody>
    <?php foreach($materials as $m): ?>
      <tr><td><?php echo e($m['code']); ?></td><td><?php echo e($m['title']); ?></td><td><?php echo e($m['type']); ?></td><td><?php echo e(date('Y-m-d', strtotime($m['uploaded_at']))); ?></td><td>
        <?php if($m['type']==='link'): ?><a class="btn btn-sm btn-outline-primary" href="<?php echo e($m['file_path_or_url']); ?>" target="_blank" rel="noopener">Open</a>
        <?php else: ?><a class="btn btn-sm btn-outline-primary" href="<?php echo e(base_url('api/download.php?type=material&id='.(int)$m['id'])); ?>">Download</a><?php endif; ?>
        <form method="post" class="d-inline" onsubmit="return confirm('Delete material?');"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
      </td></tr>
    <?php endforeach; if(!$materials): ?><tr><td colspan="5" class="text-muted text-center">No materials yet.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div></div></div>
</div>
<script>
document.getElementById('matType').addEventListener('change',function(){
  const isLink=this.value==='link';
  document.getElementById('urlWrap').classList.toggle('d-none',!isLink);
  document.getElementById('fileWrap').classList.toggle('d-none',isLink);
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
