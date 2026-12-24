<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_role('admin');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $employeeNumber = trim((string) ($_POST['employee_number'] ?? ''));
        $department = trim((string) ($_POST['department'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($name === '' || mb_strlen($name) > 120 || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $employeeNumber === '' || mb_strlen($employeeNumber) > 40 || mb_strlen($department) > 100
            || ($id === 0 && (strlen($password) < 10 || strlen($password) > 72))) {
            $error = 'Enter valid teacher details and a password between 10 and 72 bytes for new accounts.';
        } else {
            $stmt = $pdo->prepare('SELECT u.id FROM users u LEFT JOIN teachers t ON t.user_id = u.id WHERE (u.email = ? OR t.employee_number = ?) AND (? = 0 OR t.id <> ?)');
            $stmt->execute([$email, $employeeNumber, $id, $id]);
            if ($stmt->fetch()) {
                $error = 'That email address or employee number is already in use.';
            } elseif ($id > 0) {
                $stmt = $pdo->prepare('UPDATE users u JOIN teachers t ON t.user_id = u.id SET u.name = ?, u.email = ?, t.employee_number = ?, t.department = ? WHERE t.id = ?');
                $stmt->execute([$name, $email, $employeeNumber, $department !== '' ? $department : null, $id]);
                set_flash('Teacher record updated.');
                redirect_to('teachers.php');
            } else {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'teacher']);
                $stmt = $pdo->prepare('INSERT INTO teachers (user_id, employee_number, department) VALUES (?, ?, ?)');
                $stmt->execute([(int) $pdo->lastInsertId(), $employeeNumber, $department !== '' ? $department : null]);
                $pdo->commit();
                set_flash('Teacher account created. Share the temporary password securely.');
                redirect_to('teachers.php');
            }
        }
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE u FROM users u JOIN teachers t ON t.user_id = u.id WHERE t.id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0)]);
        set_flash('Teacher record deleted.');
        redirect_to('teachers.php');
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT t.id, t.employee_number, t.department, u.name, u.email FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$teachers = $pdo->query('SELECT t.id, t.employee_number, t.department, u.name, u.email, u.created_at, (SELECT COUNT(*) FROM courses c WHERE c.teacher_id = t.id) AS course_count FROM teachers t JOIN users u ON u.id = t.user_id ORDER BY u.name')->fetchAll();
$pageTitle = 'Teachers';
require __DIR__ . '/includes/header.php';
?>
<div class="section-heading page-intro"><div><span class="eyebrow">TEACHING TEAM</span><h2>Teacher records</h2><p>Manage staff accounts and their department information.</p></div><span class="count-chip"><?= count($teachers) ?> teachers</span></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<section class="content-card mb-4" id="teacher-form">
    <div class="section-heading"><div><span class="eyebrow"><?= $editing ? 'UPDATE RECORD' : 'NEW RECORD' ?></span><h3><?= $editing ? 'Edit teacher' : 'Add a teacher' ?></h3></div><?php if ($editing): ?><a href="teachers.php" class="btn btn-light btn-sm">Cancel edit</a><?php endif; ?></div>
    <form method="post" action="teachers.php<?= $editing ? '?edit=' . (int) $editing['id'] : '' ?>" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <div class="col-md-3"><label class="form-label" for="name">Full name</label><input class="form-control" id="name" name="name" maxlength="120" value="<?= e($_POST['name'] ?? $editing['name'] ?? '') ?>" required></div>
        <div class="col-md-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= e($_POST['email'] ?? $editing['email'] ?? '') ?>" required></div>
        <div class="col-md-2"><label class="form-label" for="employee_number">Employee no.</label><input class="form-control" id="employee_number" name="employee_number" maxlength="40" value="<?= e($_POST['employee_number'] ?? $editing['employee_number'] ?? '') ?>" required></div>
        <div class="col-md-2"><label class="form-label" for="department">Department</label><input class="form-control" id="department" name="department" maxlength="100" value="<?= e($_POST['department'] ?? $editing['department'] ?? '') ?>"></div>
        <?php if (!$editing): ?><div class="col-md-2"><label class="form-label" for="password">Temp. password</label><input class="form-control" id="password" name="password" type="password" minlength="10" maxlength="72" required></div><?php endif; ?>
        <div class="col-12"><button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add teacher' ?></button></div>
    </form>
</section>
<section class="content-card">
    <div class="table-toolbar"><div><span class="eyebrow">PEOPLE</span><h3>All teachers</h3></div><div class="search-box"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Search teachers…" data-table-search="teacher-table"></div></div>
    <div class="table-responsive"><table class="table align-middle data-table" id="teacher-table"><thead><tr><th>Teacher</th><th>Employee no.</th><th>Department</th><th>Courses</th><th>Email</th><th class="text-end">Actions</th></tr></thead><tbody>
    <?php foreach ($teachers as $teacher): ?><tr><td><div class="person-cell"><span class="avatar avatar-small avatar-teal"><?= e(strtoupper(substr($teacher['name'], 0, 1))) ?></span><strong><?= e($teacher['name']) ?></strong></div></td><td><span class="table-code"><?= e($teacher['employee_number']) ?></span></td><td><?= e($teacher['department'] ?: '—') ?></td><td><?= (int) $teacher['course_count'] ?></td><td><?= e($teacher['email']) ?></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-light" href="teachers.php?edit=<?= (int) $teacher['id'] ?>#teacher-form" aria-label="Edit teacher"><i class="bi bi-pencil"></i></a> <form class="d-inline" method="post" action="teachers.php" data-confirm="Delete this teacher and their related records?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $teacher['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit" aria-label="Delete teacher"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
    <?php if (!$teachers): ?><tr><td colspan="6" class="empty-state">No teacher records yet.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
