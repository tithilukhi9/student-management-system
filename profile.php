<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
$user = require_login();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    if ($name === '' || mb_strlen($name) > 120 || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid name and email address.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) {
            $error = 'That email address is already in use.';
        } elseif ($newPassword !== '' && (strlen($newPassword) < 10 || strlen($newPassword) > 72)) {
            $error = 'Your new password must contain between 10 and 72 bytes.';
        } elseif ($newPassword !== '' && $currentPassword === '') {
            $error = 'Enter your current password to set a new one.';
        } else {
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$user['id']]);
            $passwordHash = $stmt->fetchColumn();
            if ($newPassword !== '' && !password_verify($currentPassword, (string) $passwordHash)) {
                $error = 'Your current password is incorrect.';
            } else {
                if ($newPassword === '') {
                    $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
                    $stmt->execute([$name, $email, $user['id']]);
                } else {
                    $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, password_hash = ? WHERE id = ?');
                    $stmt->execute([$name, $email, password_hash($newPassword, PASSWORD_DEFAULT), $user['id']]);
                }
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
                set_flash('Your profile has been updated.');
                redirect_to('profile.php');
            }
        }
    }
}

$pageTitle = 'My profile';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-xl-8">
        <section class="content-card">
            <div class="section-heading"><div><span class="eyebrow">ACCOUNT SETTINGS</span><h3>Your personal details</h3></div><span class="role-pill"><?= e(ucfirst($user['role'])) ?></span></div>
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="profile.php" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="col-md-6"><label class="form-label" for="name">Full name</label><input class="form-control" id="name" name="name" maxlength="120" value="<?= e($_POST['name'] ?? $user['name']) ?>" required></div>
                <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= e($_POST['email'] ?? $user['email']) ?>" required></div>
                <div class="col-12"><hr><h4 class="h6">Change password <span class="text-muted fw-normal">(optional)</span></h4></div>
                <div class="col-md-6"><label class="form-label" for="current_password">Current password</label><input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password"></div>
                <div class="col-md-6"><label class="form-label" for="new_password">New password</label><input class="form-control" id="new_password" name="new_password" type="password" minlength="10" maxlength="72" autocomplete="new-password"></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Save profile</button></div>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
