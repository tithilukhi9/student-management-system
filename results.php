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
        exit('Students can view results but cannot record marks.');
    }
    $courseId = (int) ($_POST['course_id'] ?? 0);
    $studentToMark = (int) ($_POST['student_id'] ?? 0);
    $examName = trim((string) ($_POST['exam_name'] ?? ''));
    $marksValue = $_POST['marks'] ?? '';
    $maxValue = $_POST['max_marks'] ?? '';
    $examDate = (string) ($_POST['exam_date'] ?? '');
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $examDate);
    $validMarks = is_numeric($marksValue) && is_numeric($maxValue) && (float) $maxValue > 0
        && (float) $maxValue <= 99999.99 && (float) $marksValue >= 0
        && (float) $marksValue <= (float) $maxValue;
    if ($examName === '' || mb_strlen($examName) > 120 || !$validMarks
        || !$parsedDate || $parsedDate->format('Y-m-d') !== $examDate) {
        $error = 'Enter a valid exam name, date, and mark between zero and the maximum mark.';
    } else {
        $stmt = $pdo->prepare('SELECT c.id FROM courses c JOIN enrollments en ON en.course_id = c.id WHERE c.id = ? AND en.student_id = ? AND (? = 0 OR c.teacher_id = ?)');
        $stmt->execute([$courseId, $studentToMark, (int) $teacherId, (int) $teacherId]);
        if (!$stmt->fetch()) {
            $error = 'Choose a student enrolled in one of your courses.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO results (course_id, student_id, exam_name, marks, max_marks, exam_date, entered_by) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE marks = VALUES(marks), max_marks = VALUES(max_marks), exam_date = VALUES(exam_date), entered_by = VALUES(entered_by)');
            $stmt->execute([$courseId, $studentToMark, $examName, $marksValue, $maxValue, $examDate, $user['id']]);
            set_flash('Examination result saved.');
            redirect_to('results.php');
        }
    }
}

if ($user['role'] === 'admin') {
    $courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();
    $roster = $pdo->query('SELECT en.course_id, en.student_id, c.code, s.student_number, u.name FROM enrollments en JOIN courses c ON c.id = en.course_id JOIN students s ON s.id = en.student_id JOIN users u ON u.id = s.user_id ORDER BY c.code, u.name')->fetchAll();
    $stmt = $pdo->query('SELECT r.exam_name, r.marks, r.max_marks, r.exam_date, c.code, c.name AS course_name, s.student_number, u.name AS student_name FROM results r JOIN courses c ON c.id = r.course_id JOIN students s ON s.id = r.student_id JOIN users u ON u.id = s.user_id ORDER BY r.exam_date DESC, u.name LIMIT 250');
    $records = $stmt->fetchAll();
} elseif ($user['role'] === 'teacher') {
    $stmt = $pdo->prepare('SELECT id, code, name FROM courses WHERE teacher_id = ? ORDER BY code');
    $stmt->execute([$teacherId]);
    $courses = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT en.course_id, en.student_id, c.code, s.student_number, u.name FROM enrollments en JOIN courses c ON c.id = en.course_id JOIN students s ON s.id = en.student_id JOIN users u ON u.id = s.user_id WHERE c.teacher_id = ? ORDER BY c.code, u.name');
    $stmt->execute([$teacherId]);
    $roster = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT r.exam_name, r.marks, r.max_marks, r.exam_date, c.code, c.name AS course_name, s.student_number, u.name AS student_name FROM results r JOIN courses c ON c.id = r.course_id JOIN students s ON s.id = r.student_id JOIN users u ON u.id = s.user_id WHERE c.teacher_id = ? ORDER BY r.exam_date DESC, u.name LIMIT 250');
    $stmt->execute([$teacherId]);
    $records = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT id, code, name FROM courses WHERE id IN (SELECT course_id FROM enrollments WHERE student_id = ?) ORDER BY code');
    $stmt->execute([$studentId]);
    $courses = $stmt->fetchAll();
    $roster = [];
    $stmt = $pdo->prepare('SELECT r.exam_name, r.marks, r.max_marks, r.exam_date, c.code, c.name AS course_name, s.student_number, u.name AS student_name FROM results r JOIN courses c ON c.id = r.course_id JOIN students s ON s.id = r.student_id JOIN users u ON u.id = s.user_id WHERE r.student_id = ? ORDER BY r.exam_date DESC LIMIT 250');
    $stmt->execute([$studentId]);
    $records = $stmt->fetchAll();
}
$pageTitle = 'Results';
require __DIR__ . '/includes/header.php';
?>
<div class="section-heading page-intro"><div><span class="eyebrow">EXAMINATIONS</span><h2><?= $user['role'] === 'student' ? 'My results' : 'Results management' ?></h2><p><?= $user['role'] === 'student' ? 'See your marks and progress by course.' : 'Record examination marks and review recent results.' ?></p></div><span class="count-chip"><?= count($records) ?> recent results</span></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($user['role'] !== 'student'): ?>
<section class="content-card mb-4"><div class="section-heading"><div><span class="eyebrow">MARKS ENTRY</span><h3>Record an examination result</h3></div></div>
<?php if (!$courses || !$roster): ?><div class="alert alert-info mb-0">Create courses and enroll students before entering marks.</div><?php else: ?>
<form method="post" action="results.php" class="row g-3 align-items-end"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="col-lg-3"><label class="form-label" for="course_id">Course</label><select class="form-select" id="course_id" name="course_id" required><option value="">Choose course</option><?php foreach ($courses as $course): ?><option value="<?= (int) $course['id'] ?>"><?= e($course['code'] . ' — ' . $course['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-lg-3"><label class="form-label" for="student_id">Student</label><select class="form-select" id="student_id" name="student_id" required><option value="">Choose student</option><?php foreach ($roster as $entry): ?><option value="<?= (int) $entry['student_id'] ?>" data-course="<?= (int) $entry['course_id'] ?>"><?= e($entry['code'] . ' · ' . $entry['student_number'] . ' · ' . $entry['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-lg-2"><label class="form-label" for="exam_name">Examination</label><input class="form-control" id="exam_name" name="exam_name" maxlength="120" placeholder="Midterm" required></div>
<div class="col-sm-4 col-lg-1"><label class="form-label" for="marks">Marks</label><input class="form-control" id="marks" name="marks" type="number" min="0" step="0.01" required></div>
<div class="col-sm-4 col-lg-1"><label class="form-label" for="max_marks">Out of</label><input class="form-control" id="max_marks" name="max_marks" type="number" min="0.01" step="0.01" value="100" required></div>
<div class="col-sm-4 col-lg-1"><label class="form-label" for="exam_date">Date</label><input class="form-control" id="exam_date" name="exam_date" type="date" value="<?= e(date('Y-m-d')) ?>" required></div>
<div class="col-12"><button class="btn btn-primary" type="submit">Save result</button></div></form><?php endif; ?></section>
<?php endif; ?>
<section class="content-card"><div class="table-toolbar"><div><span class="eyebrow">GRADEBOOK</span><h3>Recent results</h3></div><div class="search-box"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Search results…" data-table-search="results-table"></div></div>
<div class="table-responsive"><table class="table align-middle data-table" id="results-table"><thead><tr><th>Exam</th><th>Date</th><th>Student</th><th>Course</th><th>Score</th><th>Percentage</th></tr></thead><tbody>
<?php foreach ($records as $record): $percentage = (float) $record['max_marks'] > 0 ? ((float) $record['marks'] / (float) $record['max_marks']) * 100 : 0; ?><tr><td><strong><?= e($record['exam_name']) ?></strong></td><td><?= e(date('M j, Y', strtotime($record['exam_date']))) ?></td><td><strong><?= e($record['student_name']) ?></strong><div class="small text-muted"><?= e($record['student_number']) ?></div></td><td><span class="table-code"><?= e($record['code']) ?></span><div class="small text-muted"><?= e($record['course_name']) ?></div></td><td><?= e(rtrim(rtrim(number_format((float) $record['marks'], 2, '.', ''), '0'), '.')) ?> / <?= e(rtrim(rtrim(number_format((float) $record['max_marks'], 2, '.', ''), '0'), '.')) ?></td><td><span class="score-value"><?= e(number_format($percentage, 1)) ?>%</span></td></tr><?php endforeach; ?>
<?php if (!$records): ?><tr><td colspan="6" class="empty-state">No examination results found.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
