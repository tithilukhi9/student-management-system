<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
$user = require_role('admin', 'teacher', 'student');
$error = '';

$teacherId = null;
$studentId = null;
if ($user['role'] === 'teacher') {
    $stmt = $pdo->prepare('SELECT id FROM teachers WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $teacherId = $stmt->fetchColumn() ?: 0;
}
if ($user['role'] === 'student') {
    $stmt = $pdo->prepare('SELECT id FROM students WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $studentId = $stmt->fetchColumn() ?: 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($user['role'] === 'student') {
        http_response_code(403);
        exit('Students can view attendance but cannot record it.');
    }
    $courseId = (int) ($_POST['course_id'] ?? 0);
    $studentToMark = (int) ($_POST['student_id'] ?? 0);
    $date = (string) ($_POST['attendance_date'] ?? '');
    $status = (string) ($_POST['status'] ?? '');
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || !in_array($status, ['present', 'absent', 'late', 'excused'], true)) {
        $error = 'Choose a valid date and attendance status.';
    } else {
        $stmt = $pdo->prepare('SELECT c.id FROM courses c JOIN enrollments en ON en.course_id = c.id WHERE c.id = ? AND en.student_id = ? AND (? = 0 OR c.teacher_id = ?)');
        $stmt->execute([$courseId, $studentToMark, (int) $teacherId, (int) $teacherId]);
        if (!$stmt->fetch()) {
            $error = 'Choose a student enrolled in one of your courses.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO attendance (course_id, student_id, attendance_date, status, marked_by) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by)');
            $stmt->execute([$courseId, $studentToMark, $date, $status, $user['id']]);
            set_flash('Attendance saved.');
            redirect_to('attendance.php');
        }
    }
}

if ($user['role'] === 'admin') {
    $courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();
    $roster = $pdo->query('SELECT en.course_id, en.student_id, c.code, s.student_number, u.name FROM enrollments en JOIN courses c ON c.id = en.course_id JOIN students s ON s.id = en.student_id JOIN users u ON u.id = s.user_id ORDER BY c.code, u.name')->fetchAll();
    $records = $pdo->query('SELECT a.attendance_date, a.status, c.code, c.name AS course_name, s.student_number, u.name AS student_name, marker.name AS marked_by_name FROM attendance a JOIN courses c ON c.id = a.course_id JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id LEFT JOIN users marker ON marker.id = a.marked_by ORDER BY a.attendance_date DESC, u.name LIMIT 250')->fetchAll();
} elseif ($user['role'] === 'teacher') {
    $stmt = $pdo->prepare('SELECT id, code, name FROM courses WHERE teacher_id = ? ORDER BY code');
    $stmt->execute([$teacherId]);
    $courses = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT en.course_id, en.student_id, c.code, s.student_number, u.name FROM enrollments en JOIN courses c ON c.id = en.course_id JOIN students s ON s.id = en.student_id JOIN users u ON u.id = s.user_id WHERE c.teacher_id = ? ORDER BY c.code, u.name');
    $stmt->execute([$teacherId]);
    $roster = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT a.attendance_date, a.status, c.code, c.name AS course_name, s.student_number, u.name AS student_name, marker.name AS marked_by_name FROM attendance a JOIN courses c ON c.id = a.course_id JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id LEFT JOIN users marker ON marker.id = a.marked_by WHERE c.teacher_id = ? ORDER BY a.attendance_date DESC, u.name LIMIT 250');
    $stmt->execute([$teacherId]);
    $records = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT id, code, name FROM courses WHERE id IN (SELECT course_id FROM enrollments WHERE student_id = ?) ORDER BY code');
    $stmt->execute([$studentId]);
    $courses = $stmt->fetchAll();
    $roster = [];
    $stmt = $pdo->prepare('SELECT a.attendance_date, a.status, c.code, c.name AS course_name, s.student_number, u.name AS student_name, marker.name AS marked_by_name FROM attendance a JOIN courses c ON c.id = a.course_id JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id LEFT JOIN users marker ON marker.id = a.marked_by WHERE a.student_id = ? ORDER BY a.attendance_date DESC LIMIT 250');
    $stmt->execute([$studentId]);
    $records = $stmt->fetchAll();
}

$pageTitle = 'Attendance';
require __DIR__ . '/includes/header.php';
?>
<div class="section-heading page-intro"><div><span class="eyebrow">CLASS REGISTER</span><h2><?= $user['role'] === 'student' ? 'My attendance' : 'Attendance records' ?></h2><p><?= $user['role'] === 'student' ? 'Review your attendance by course and date.' : 'Record and review student attendance.' ?></p></div><span class="count-chip"><?= count($records) ?> recent records</span></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($user['role'] !== 'student'): ?>
<section class="content-card mb-4"><div class="section-heading"><div><span class="eyebrow">TAKE ATTENDANCE</span><h3>Mark a student</h3></div></div>
<?php if (!$courses || !$roster): ?><div class="alert alert-info mb-0">Create courses and enroll students before taking attendance.</div><?php else: ?>
<form method="post" action="attendance.php" class="row g-3 align-items-end"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="col-lg-3"><label class="form-label" for="course_id">Course</label><select class="form-select" id="course_id" name="course_id" required><option value="">Choose course</option><?php foreach ($courses as $course): ?><option value="<?= (int) $course['id'] ?>"><?= e($course['code'] . ' — ' . $course['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-lg-4"><label class="form-label" for="student_id">Student</label><select class="form-select" id="student_id" name="student_id" required><option value="">Choose student</option><?php foreach ($roster as $entry): ?><option value="<?= (int) $entry['student_id'] ?>" data-course="<?= (int) $entry['course_id'] ?>"><?= e($entry['code'] . ' · ' . $entry['student_number'] . ' · ' . $entry['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-sm-4 col-lg-2"><label class="form-label" for="attendance_date">Date</label><input class="form-control" id="attendance_date" name="attendance_date" type="date" value="<?= e(date('Y-m-d')) ?>" required></div>
<div class="col-sm-4 col-lg-2"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status" required><option value="present">Present</option><option value="absent">Absent</option><option value="late">Late</option><option value="excused">Excused</option></select></div>
<div class="col-sm-4 col-lg-1"><button class="btn btn-primary w-100" type="submit" title="Save attendance"><i class="bi bi-check-lg"></i></button></div></form><?php endif; ?></section>
<?php endif; ?>
<section class="content-card"><div class="table-toolbar"><div><span class="eyebrow">RECORDS</span><h3>Recent attendance</h3></div><div class="search-box"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Search records…" data-table-search="attendance-table"></div></div>
<div class="table-responsive"><table class="table align-middle data-table" id="attendance-table"><thead><tr><th>Date</th><th>Student</th><th>Course</th><th>Status</th><?php if ($user['role'] !== 'student'): ?><th>Recorded by</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($records as $record): ?><tr><td><?= e(date('M j, Y', strtotime($record['attendance_date']))) ?></td><td><strong><?= e($record['student_name']) ?></strong><div class="small text-muted"><?= e($record['student_number']) ?></div></td><td><span class="table-code"><?= e($record['code']) ?></span><div class="small text-muted"><?= e($record['course_name']) ?></div></td><td><span class="status-pill status-<?= e($record['status']) ?>"><?= e(ucfirst($record['status'])) ?></span></td><?php if ($user['role'] !== 'student'): ?><td><?= e($record['marked_by_name'] ?? '—') ?></td><?php endif; ?></tr><?php endforeach; ?>
<?php if (!$records): ?><tr><td colspan="<?= $user['role'] === 'student' ? 4 : 5 ?>" class="empty-state">No attendance records found.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
