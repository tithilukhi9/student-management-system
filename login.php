<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (current_user()) {
    redirect_to('dashboard.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, role, password_hash, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $record = $stmt->fetch();
        if ($record && (int) $record['is_active'] === 1 && password_verify($password, $record['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $record['id'],
                'name' => $record['name'],
                'email' => $record['email'],
                'role' => $record['role'],
            ];
            redirect_to('dashboard.php');
        }
        $error = 'Those sign-in details were not recognized.';
    }
}

$pageTitle = 'Welcome back';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-layout">
    <section class="auth-story">
        <a class="brand brand-light" href="index.php"><span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span><span>CampusDesk</span></a>
        <div class="story-copy">
            <span class="eyebrow">ONE CAMPUS. ONE CLEAR VIEW.</span>
            <h1>Make every student milestone count.</h1>
            <p>A calm, connected workspace for the people who make learning happen.</p>
        </div>
        <div class="story-foot"><i class="bi bi-shield-check"></i> Built for your campus community</div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <span class="eyebrow">CAMPUSDESK PORTAL</span>
            <h2>Sign in to your account</h2>
            <p class="text-muted mb-4">Use your campus email to continue.</p>
            <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="login.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control form-control-lg mb-3" id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" required>
                <label class="form-label" for="password">Password</label>
                <input class="form-control form-control-lg mb-4" id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="btn btn-primary btn-lg w-100" type="submit">Sign in <i class="bi bi-arrow-right ms-2"></i></button>
            </form>
            <p class="text-center mt-4 mb-0 text-muted">New student? <a href="register.php">Create an account</a></p>
            <div class="demo-note"><i class="bi bi-info-circle"></i> First time? Ask your administrator to create a staff account.</div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
