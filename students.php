<?php
require_once 'common.php';
require_page_access('students');
$p = db();
$msg = '';
$err = '';
$campusAdmin = is_campus_admin();
$canManage = in_array($_SESSION['user']['role'] ?? '', ['super_admin', 'campus_admin'], true);
$assignedCampus = (int)($_SESSION['user']['campus_id'] ?? 0);
if ($campusAdmin && $assignedCampus < 1) {
	http_response_code(403);
	exit('Campus assignment required.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	require_student_manager();
	verify_csrf();
	if (isset($_POST['toggle'])) {
	$sql = 'UPDATE students SET is_active=1-is_active WHERE id=?';
	$args = [(int)$_POST['toggle']];
	if ($campusAdmin) {
			$sql .= ' AND campus_id=?';
			$args[] = $assignedCampus;
		}
	$p->prepare($sql)->execute($args);
	header('Location:students.php');
	exit;
	}

	$studentId = trim($_POST['student_id'] ?? '');
	$campusId = $campusAdmin ? $assignedCampus : ((int)($_POST['campus_id'] ?? 0) ?: null);
	$rowId = (int)($_POST['row_id'] ?? 0);
	if ($studentId === '') {
		$err = 'Student ID is required.';
	} else {
		try {
			if ($rowId > 0) {
				$sql = 'UPDATE students SET student_id=?,student_name=?,department=?,course=?,campus_id=? WHERE id=?';
				$args = [$studentId, $_POST['student_name'] ?: null, $_POST['department'] ?: null, $_POST['course'] ?: null, $campusId, $rowId];
				if ($campusAdmin) {
					$sql .= ' AND campus_id=?';
					$args[] = $assignedCampus;
				}
				$p->prepare($sql)->execute($args);
			} else {
				$q = $p->prepare('INSERT INTO students(student_id,student_name,department,course,campus_id) VALUES(?,?,?,?,?)');
				$q->execute([$studentId, $_POST['student_name'] ?: null, $_POST['department'] ?: null, $_POST['course'] ?: null, $campusId]);
			}
			$msg = 'Student saved.';
		} catch (Throwable $e) {
			$err = 'Could not save. Student ID may already exist.';
		}
	}
}

$edit = null;
if ($canManage && isset($_GET['edit'])) {
	$sql = 'SELECT * FROM students WHERE id=?';
	$args = [(int)$_GET['edit']];
	if ($campusAdmin) {
		$sql .= ' AND campus_id=?';
		$args[] = $assignedCampus;
	}
	$q = $p->prepare($sql);
	$q->execute($args);
	$edit = $q->fetch();
}

if ($campusAdmin) {
	$q = $p->prepare('SELECT id,campus_name FROM campuses WHERE is_active=1 AND id=? ORDER BY campus_name');
	$q->execute([$assignedCampus]);
} else {
	$q = $p->query('SELECT id,campus_name FROM campuses WHERE is_active=1 ORDER BY campus_name');
}
$campuses = $q->fetchAll();
$term = trim($_GET['q'] ?? '');
$campusId = $campusAdmin ? $assignedCampus : (int)($_GET['campus_id'] ?? 0);
$sql = "SELECT s.*,c.campus_name FROM students s LEFT JOIN campuses c ON c.id=s.campus_id WHERE (s.student_id LIKE ? OR COALESCE(s.student_name,'') LIKE ?)";
$args = ["%$term%", "%$term%"];
if ($campusId) {
	$sql .= ' AND s.campus_id=?';
	$args[] = $campusId;
}
$sql .= ' ORDER BY s.student_id LIMIT 500';
$q = $p->prepare($sql);
$q->execute($args);
$rows = $q->fetchAll();
page_header('Student Management');
?>
<?php if($msg):?><p class="notice"><?=h($msg)?></p><?php endif;?>
<?php if($err):?><p class="error"><?=h($err)?></p><?php endif;?>
<?php if($canManage):?>
<div class="twocol"><section class="panel"><h2><?= $edit?'Edit student':'Add student'?></h2><form method="post" class="formgrid"><?=csrf_field()?><input type="hidden" name="row_id" value="<?=h($edit['id']??'')?>"><label>Student ID *<input required name="student_id" value="<?=h($edit['student_id']??'')?>"></label><label>Student name<input name="student_name" value="<?=h($edit['student_name']??'')?>"></label><label>Department<input name="department" value="<?=h($edit['department']??'')?>"></label><label>Course<input name="course" value="<?=h($edit['course']??'')?>"></label><?php if($campusAdmin):?><input type="hidden" name="campus_id" value="<?=$assignedCampus?>"><label>Campus<input value="<?=h($campuses[0]['campus_name']??'')?>" disabled></label><?php else:?><label>Campus<select name="campus_id"><option value="0">Select campus</option><?php foreach($campuses as $campus):?><option value="<?=$campus['id']?>" <?=((int)($edit['campus_id']??0)===$campus['id'])?'selected':''?>><?=h($campus['campus_name'])?></option><?php endforeach;?></select></label><?php endif;?><button>Save student</button></form></section><section class="panel"><h2>Student master</h2><p>Student ID is the matching key for future biometric synchronization. Add official student IDs and assign each student to a campus.</p><p>Fields: ID, name, department, course and campus.</p></section></div>
<?php endif;?>
<form class="filters"><label>Search<input name="q" value="<?=h($term)?>" placeholder="Student ID or name"></label><?php if(!$campusAdmin):?><label>Campus<select name="campus_id"><option value="0">All campuses</option><?php foreach($campuses as $campus):?><option value="<?=$campus['id']?>" <?=$campusId===$campus['id']?'selected':''?>><?=h($campus['campus_name'])?></option><?php endforeach;?></select></label><?php endif;?><button>Search</button><a class="button secondary" href="students.php">Clear</a></form>
<section class="panel"><div class="between"><h2>Student records (maximum 500)</h2><a href="student_export.php">Export CSV</a></div><div class="scroll"><table><tr><th>ID</th><th>Name</th><th>Department</th><th>Course</th><th>Campus</th><th>Status</th><?php if($canManage):?><th>Actions</th><?php endif;?></tr><?php foreach($rows as $row):?><tr><td><?=h($row['student_id'])?></td><td><?=h($row['student_name'])?></td><td><?=h($row['department'])?></td><td><?=h($row['course'])?></td><td><?=h($row['campus_name'])?></td><td><?=$row['is_active']?'Active':'Inactive'?></td><?php if($canManage):?><td><a href="?edit=<?=$row['id']?>">Edit</a> · <form method="post" style="display:inline"><?=csrf_field()?><input type="hidden" name="toggle" value="<?=$row['id']?>"><button>Toggle</button></form></td><?php endif;?></tr><?php endforeach;?></table></div><?php if(!$rows):?><p class="muted">No students found.</p><?php endif;?></section><?php page_footer();?>