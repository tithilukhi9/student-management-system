<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
$user = require_role('admin', 'teacher', 'student');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Only administrators can change courses and enrollment.');
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $teacherCheck = $pdo->prepare('SELECT id FROM teachers WHERE id = ?');
        $teacherCheck->execute([$teacherId]);
        $teacherExists = (bool) $teacherCheck->fetchColumn();
        if ($code === '' || mb_strlen($code) > 20 || $name === '' || mb_strlen($name) > 120
            || mb_strlen($description) > 1000 || !$teacherExists) {
            $error = 'Enter a valid course code, name, and assigned teacher.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM courses WHERE code = ? AND id <> ?');
            $stmt->execute([$code, $id]);
            if ($stmt->fetch()) {
                $error = 'That course code is already in use.';
            } elseif ($id > 0) {
                $stmt = $pdo->prepare('UPDATE courses SET code = ?, name = ?, description = ?, teacher_id = ? WHERE id = ?');
                $stmt->execute([$code, $name, $description !== '' ? $description : null, $teacherId, $id]);
                set_flash('Course updated.');
                redirect_to('courses.php');
            } else {
                $stmt = $pdo->prepare('INSERT INTO courses (code, name, description, teacher_id) VALUES (?, ?, ?, ?)');
                $stmt->execute([$code, $name, $description !== '' ? $description : null, $teacherId]);
                set_flash('Course created.');
                redirect_to('courses.php');
            }
        }
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM courses WHERE id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0)]);
        set_flash('Course and its enrollment, attendance, and results were deleted.');
        redirect_to('courses.php');
    } elseif ($action === 'enroll') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM courses c CROSS JOIN students s WHERE c.id = ? AND s.id = ?');
        $stmt->execute([$courseId, $studentId]);
        if (!(int) $stmt->fetchColumn()) {
            $error = 'Choose an existing course and student.';
        } else {
            $stmt = $pdo->prepare('INSERT IGNORE INTO enrollments (course_id, student_id) VALUES (?, ?)');
            $stmt->execute([$courseId, $studentId]);
            set_flash($stmt->rowCount() ? 'Student enrolled in the course.' : 'That student is already enrolled.');
            redirect_to('courses.php');
        }
    } elseif ($action === 'unenroll') {
        $stmt = $pdo->prepare('DELETE FROM enrollments WHERE course_id = ? AND student_id = ?');
        $stmt->execute([(int) ($_POST['course_id'] ?? 0), (int) ($_POST['student_id'] ?? 0)]);
        set_flash('Student removed from the course.');
        redirect_to('courses.php');
    }
}

$editing = null;
if ($user['role'] === 'admin' && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$teachers = $pdo->query('SELECT t.id, u.name FROM teachers t JOIN users u ON u.id = t.user_id ORDER BY u.name')->fetchAll();
if ($user['role'] === 'admin') {
    $courses = $pdo->query("SELECT c.*, COALESCE(u.name, 'Unassigned') AS teacher_name, (SELECT COUNT(*) FROM enrollments en WHERE en.course_id = c.id) AS student_count FROM courses c LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id ORDER BY c.name")->fetchAll();
} elseif ($user['role'] === 'teacher') {
    $stmt = $pdo->prepare('SELECT c.*, u.name AS teacher_name, (SELECT COUNT(*) FROM enrollments en WHERE en.course_id = c.id) AS student_count FROM courses c JOIN teachers t ON t.id = c.teacher_id JOIN users u ON u.id = t.user_id WHERE t.user_id = ? ORDER BY c.name');
    $stmt->execute([$user['id']]);
    $courses = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT c.*, COALESCE(u.name, 'Unassigned') AS teacher_name, (SELECT COUNT(*) FROM enrollments en2 WHERE en2.course_id = c.id) AS student_count FROM enrollments en JOIN courses c ON c.id = en.course_id LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id WHERE en.student_id = (SELECT id FROM students WHERE user_id = ?) ORDER BY c.name");
    $stmt->execute([$user['id']]);
    $courses = $stmt->fetchAll();
}
$students = $user['role'] === 'admin' ? $pdo->query('SELECT s.id, s.student_number, u.name FROM students s JOIN users u ON u.id = s.user_id ORDER BY u.name')->fetchAll() : [];
$enrollments = $user['role'] === 'admin' ? $pdo->query('SELECT en.course_id, en.student_id, s.student_number, u.name AS student_name, c.code FROM enrollments en JOIN students s ON s.id = en.student_id JOIN users u ON u.id = s.user_id JOIN courses c ON c.id = en.course_id ORDER BY c.code, u.name')->fetchAll() : [];

$pageTitle = 'Courses';
require __DIR__ . '/includes/header.php';
?>
<div class="section-heading page-intro"><div><span class="eyebrow">ACADEMIC PROGRAM</span><h2><?= $user['role'] === 'student' ? 'My courses' : 'Course management' ?></h2><p><?= $user['role'] === 'admin' ? 'Create courses, assign teachers, and enroll students.' : 'Review the courses available to you.' ?></p></div><span class="count-chip"><?= count($courses) ?> courses</span></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($user['role'] === 'admin'): ?>
<section class="content-card mb-4" id="course-form"><div class="section-heading"><div><span class="eyebrow"><?= $editing ? 'UPDATE COURSE' : 'COURSE SETUP' ?></span><h3><?= $editing ? 'Edit course' : 'Add a course' ?></h3></div><?php if ($editing): ?><a href="courses.php" class="btn btn-light btn-sm">Cancel edit</a><?php endif; ?></div>
<?php if (!$teachers): ?><div class="alert alert-warning mb-0">Add a teacher before creating a course.</div><?php else: ?>
<form method="post" action="courses.php<?= $editing ? '?edit=' . (int) $editing['id'] : '' ?>" class="row g-3"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
<div class="col-md-2"><label class="form-label" for="code">Course code</label><input class="form-control" id="code" name="code" maxlength="20" value="<?= e($_POST['code'] ?? $editing['code'] ?? '') ?>" required></div>
<div class="col-md-3"><label class="form-label" for="name">Course name</label><input class="form-control" id="name" name="name" maxlength="120" value="<?= e($_POST['name'] ?? $editing['name'] ?? '') ?>" required></div>
<div class="col-md-3"><label class="form-label" for="teacher_id">Teacher</label><select class="form-select" id="teacher_id" name="teacher_id" required><option value="">Choose teacher</option><?php foreach ($teachers as $teacher): ?><option value="<?= (int) $teacher['id'] ?>" <?= (int) ($_POST['teacher_id'] ?? $editing['teacher_id'] ?? 0) === (int) $teacher['id'] ? 'selected' : '' ?>><?= e($teacher['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label" for="description">Description</label><input class="form-control" id="description" name="description" maxlength="1000" value="<?= e($_POST['description'] ?? $editing['description'] ?? '') ?>"></div>
<div class="col-12"><button class="btn btn-primary" type="submit"><?= $editing ? 'Save course' : 'Create course' ?></button></div></form><?php endif; ?></section>
<?php endif; ?>
<section class="content-card mb-4"><div class="table-toolbar"><div><span class="eyebrow">CATALOG</span><h3>Course list</h3></div><div class="search-box"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Search courses…" data-table-search="course-table"></div></div>
<div class="table-responsive"><table class="table align-middle data-table" id="course-table"><thead><tr><th>Course</th><th>Course name</th><th>Teacher</th><th>Students enrolled</th><?php if ($user['role'] === 'admin'): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($courses as $course): ?><tr><td><span class="table-code"><?= e($course['code']) ?></span></td><td><strong><?= e($course['name']) ?></strong><div class="small text-muted"><?= e($course['description'] ?? '') ?></div></td><td><?= e($course['teacher_name']) ?></td><td><?= (int) $course['student_count'] ?></td><?php if ($user['role'] === 'admin'): ?><td class="text-end text-nowrap"><a class="btn btn-sm btn-light" href="courses.php?edit=<?= (int) $course['id'] ?>#course-form" aria-label="Edit course"><i class="bi bi-pencil"></i></a> <form class="d-inline" method="post" action="courses.php" data-confirm="Delete this course and its related records?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit" aria-label="Delete course"><i class="bi bi-trash"></i></button></form></td><?php endif; ?></tr><?php endforeach; ?>
<?php if (!$courses): ?><tr><td colspan="<?= $user['role'] === 'admin' ? 5 : 4 ?>" class="empty-state">No courses to show yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php if ($user['role'] === 'admin'): ?>
<section class="content-card mb-4"><div class="section-heading"><div><span class="eyebrow">ENROLLMENT</span><h3>Enroll a student</h3></div></div>
<?php if (!$courses || !$students): ?><p class="text-muted mb-0">Create at least one course and one student to manage enrollment.</p><?php else: ?><form method="post" action="courses.php" class="row g-3 align-items-end"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="enroll"><div class="col-md-5"><label class="form-label" for="enroll-course">Course</label><select class="form-select" id="enroll-course" name="course_id" required><option value="">Choose course</option><?php foreach ($courses as $course): ?><option value="<?= (int) $course['id'] ?>"><?= e($course['code'] . ' — ' . $course['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-5"><label class="form-label" for="enroll-student">Student</label><select class="form-select" id="enroll-student" name="student_id" required><option value="">Choose student</option><?php foreach ($students as $student): ?><option value="<?= (int) $student['id'] ?>"><?= e($student['student_number'] . ' — ' . $student['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Enroll</button></div></form><?php endif; ?>
<?php if ($enrollments): ?><div class="table-responsive mt-4"><table class="table align-middle"><thead><tr><th>Course</th><th>Student</th><th class="text-end">Action</th></tr></thead><tbody><?php foreach ($enrollments as $enrollment): ?><tr><td><span class="table-code"><?= e($enrollment['code']) ?></span></td><td><?= e($enrollment['student_number'] . ' · ' . $enrollment['student_name']) ?></td><td class="text-end"><form method="post" action="courses.php" data-confirm="Remove this student from the course?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="unenroll"><input type="hidden" name="course_id" value="<?= (int) $enrollment['course_id'] ?>"><input type="hidden" name="student_id" value="<?= (int) $enrollment['student_id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit">Remove</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
