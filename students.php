<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
$user = require_role('admin', 'teacher');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Only administrators can change student records.');
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $studentNumber = trim((string) ($_POST['student_number'] ?? ''));
        $className = trim((string) ($_POST['class_name'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($name === '' || mb_strlen($name) > 120 || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $studentNumber === '' || mb_strlen($studentNumber) > 40 || mb_strlen($className) > 100
            || ($id === 0 && (strlen($password) < 10 || strlen($password) > 72))) {
            $error = 'Enter valid student details and (for new students) a password between 10 and 72 bytes.';
        } else {
            $stmt = $pdo->prepare('SELECT u.id FROM users u LEFT JOIN students s ON s.user_id = u.id WHERE (u.email = ? OR s.student_number = ?) AND (? = 0 OR s.id <> ?)');
            $stmt->execute([$email, $studentNumber, $id, $id]);
            if ($stmt->fetch()) {
                $error = 'That email address or student number is already in use.';
            } else {
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE users u JOIN students s ON s.user_id = u.id SET u.name = ?, u.email = ?, s.student_number = ?, s.class_name = ? WHERE s.id = ?');
                    $stmt->execute([$name, $email, $studentNumber, $className !== '' ? $className : null, $id]);
                    set_flash('Student record updated.');
                } else {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'student']);
                    $stmt = $pdo->prepare('INSERT INTO students (user_id, student_number, class_name) VALUES (?, ?, ?)');
                    $stmt->execute([(int) $pdo->lastInsertId(), $studentNumber, $className !== '' ? $className : null]);
                    $pdo->commit();
                    set_flash('Student added. Share the temporary password securely with the student.');
                }
                redirect_to('students.php');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE u FROM users u JOIN students s ON s.user_id = u.id WHERE s.id = ?');
        $stmt->execute([$id]);
        set_flash('Student record deleted.');
        redirect_to('students.php');
    }
}

$editing = null;
if ($user['role'] === 'admin' && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT s.id, s.student_number, s.class_name, u.name, u.email FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

if ($user['role'] === 'admin') {
    $students = $pdo->query('SELECT s.id, s.student_number, s.class_name, u.name, u.email, u.created_at FROM students s JOIN users u ON u.id = s.user_id ORDER BY u.name')->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT DISTINCT s.id, s.student_number, s.class_name, u.name, u.email, u.created_at FROM students s JOIN users u ON u.id = s.user_id JOIN enrollments en ON en.student_id = s.id JOIN courses c ON c.id = en.course_id JOIN teachers t ON t.id = c.teacher_id WHERE t.user_id = ? ORDER BY u.name');
    $stmt->execute([$user['id']]);
    $students = $stmt->fetchAll();
}

$pageTitle = 'Students';
require __DIR__ . '/includes/header.php';
?>
<div class="section-heading page-intro"><div><span class="eyebrow"><?= $user['role'] === 'admin' ? 'STUDENT DIRECTORY' : 'YOUR CLASSES' ?></span><h2><?= $user['role'] === 'admin' ? 'Student records' : 'Students in your courses' ?></h2><p><?= $user['role'] === 'admin' ? 'Create and maintain student accounts and class information.' : 'You can view students enrolled in your assigned courses.' ?></p></div><span class="count-chip"><?= count($students) ?> students</span></div>

<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($user['role'] === 'admin'): ?>
<section class="content-card mb-4" id="student-form">
    <div class="section-heading"><div><span class="eyebrow"><?= $editing ? 'UPDATE RECORD' : 'NEW RECORD' ?></span><h3><?= $editing ? 'Edit student' : 'Add a student' ?></h3></div><?php if ($editing): ?><a href="students.php" class="btn btn-light btn-sm">Cancel edit</a><?php endif; ?></div>
    <form method="post" action="students.php<?= $editing ? '?edit=' . (int) $editing['id'] : '' ?>" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <div class="col-md-3"><label class="form-label" for="name">Full name</label><input class="form-control" id="name" name="name" maxlength="120" value="<?= e($_POST['name'] ?? $editing['name'] ?? '') ?>" required></div>
        <div class="col-md-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= e($_POST['email'] ?? $editing['email'] ?? '') ?>" required></div>
        <div class="col-md-2"><label class="form-label" for="student_number">Student no.</label><input class="form-control" id="student_number" name="student_number" maxlength="40" value="<?= e($_POST['student_number'] ?? $editing['student_number'] ?? '') ?>" required></div>
        <div class="col-md-2"><label class="form-label" for="class_name">Class / year</label><input class="form-control" id="class_name" name="class_name" maxlength="100" value="<?= e($_POST['class_name'] ?? $editing['class_name'] ?? '') ?>"></div>
        <?php if (!$editing): ?><div class="col-md-2"><label class="form-label" for="password">Temp. password</label><input class="form-control" id="password" name="password" type="password" minlength="10" maxlength="72" required></div><?php endif; ?>
        <div class="col-12"><button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add student' ?></button></div>
    </form>
</section>
<?php endif; ?>

<section class="content-card">
    <div class="table-toolbar"><div><span class="eyebrow">PEOPLE</span><h3>All students</h3></div><div class="search-box"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Search students…" data-table-search="student-table"></div></div>
    <div class="table-responsive"><table class="table align-middle data-table" id="student-table">
        <thead><tr><th>Student</th><th>Student no.</th><th>Class / year</th><th>Email</th><th>Joined</th><?php if ($user['role'] === 'admin'): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($students as $student): ?>
            <tr><td><div class="person-cell"><span class="avatar avatar-small"><?= e(strtoupper(substr($student['name'], 0, 1))) ?></span><strong><?= e($student['name']) ?></strong></div></td><td><span class="table-code"><?= e($student['student_number']) ?></span></td><td><?= e($student['class_name'] ?: '—') ?></td><td><?= e($student['email']) ?></td><td><?= e(date('M j, Y', strtotime($student['created_at']))) ?></td>
            <?php if ($user['role'] === 'admin'): ?><td class="text-end text-nowrap"><a class="btn btn-sm btn-light" href="students.php?edit=<?= (int) $student['id'] ?>#student-form" aria-label="Edit student"><i class="bi bi-pencil"></i></a> <form class="d-inline" method="post" action="students.php" data-confirm="Delete this student and their related records?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $student['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit" aria-label="Delete student"><i class="bi bi-trash"></i></button></form></td><?php endif; ?></tr>
        <?php endforeach; ?>
        <?php if (!$students): ?><tr><td colspan="<?= $user['role'] === 'admin' ? 6 : 5 ?>" class="empty-state">No student records yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
