<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (current_user()) {
    redirect_to('dashboard.php');
}

$error = '';
$name = '';
$email = '';
$studentNumber = '';
$className = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $studentNumber = trim((string) ($_POST['student_number'] ?? ''));
    $className = trim((string) ($_POST['class_name'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '' || mb_strlen($name) > 120 || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $studentNumber === '' || mb_strlen($studentNumber) > 40
        || mb_strlen($className) > 100 || strlen($password) < 10 || strlen($password) > 72) {
        $error = 'Complete all required fields. Passwords must contain between 10 and 72 bytes.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? UNION SELECT user_id AS id FROM students WHERE student_number = ?');
        $stmt->execute([$email, $studentNumber]);
        if ($stmt->fetch()) {
            $error = 'That email address or student number is already registered.';
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'student']);
                $userId = (int) $pdo->lastInsertId();
                $stmt = $pdo->prepare('INSERT INTO students (user_id, student_number, class_name) VALUES (?, ?, ?)');
                $stmt->execute([$userId, $studentNumber, $className !== '' ? $className : null]);
                $pdo->commit();
                set_flash('Your student account is ready. Please sign in.');
                redirect_to('login.php');
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
        }
    }
}

$pageTitle = 'Create student account';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-layout">
    <section class="auth-story">
        <a class="brand brand-light" href="index.php"><span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span><span>CampusDesk</span></a>
        <div class="story-copy">
            <span class="eyebrow">YOUR LEARNING, IN VIEW</span>
            <h1>Everything you need to stay on track.</h1>
            <p>Keep your courses, attendance, and results together in one simple place.</p>
        </div>
        <div class="story-foot"><i class="bi bi-lock"></i> Your account details stay protected</div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <span class="eyebrow">STUDENT REGISTRATION</span>
            <h2>Create your account</h2>
            <p class="text-muted mb-4">Register with the student number provided by your campus.</p>
            <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="register.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label class="form-label" for="name">Full name</label>
                <input class="form-control mb-3" id="name" name="name" maxlength="120" value="<?= e($name) ?>" required>
                <div class="row">
                    <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control mb-3" id="email" name="email" type="email" maxlength="190" value="<?= e($email) ?>" required></div>
                    <div class="col-md-6"><label class="form-label" for="student_number">Student number</label><input class="form-control mb-3" id="student_number" name="student_number" maxlength="40" value="<?= e($studentNumber) ?>" required></div>
                </div>
                <label class="form-label" for="class_name">Class or year <span class="text-muted">(optional)</span></label>
                <input class="form-control mb-3" id="class_name" name="class_name" maxlength="100" value="<?= e($className) ?>">
                <label class="form-label" for="password">Password <span class="text-muted">(10–72 bytes)</span></label>
                <input class="form-control mb-4" id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required>
                <button class="btn btn-primary btn-lg w-100" type="submit">Create account <i class="bi bi-arrow-right ms-2"></i></button>
            </form>
            <p class="text-center mt-4 mb-0 text-muted">Already registered? <a href="login.php">Sign in</a></p>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
