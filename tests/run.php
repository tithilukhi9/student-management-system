<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$checks = [
    e('<script>alert("x")</script>') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
    strlen(csrf_token()) === 64,
    csrf_token() === csrf_token(),
];
$schema = file_get_contents(__DIR__ . '/../database/student_management.sql') ?: '';
if (!preg_match("/admin@example\\.com', '([^']+)', 'admin'/", $schema, $sampleAdmin)
    || !password_verify('password', $sampleAdmin[1])) {
    fwrite(STDERR, "The sample administrator password hash is invalid.\n");
    exit(1);
}
$checks[] = true;
$_SESSION['user'] = ['id' => 7, 'name' => 'Test Student', 'email' => 'test@example.com', 'role' => 'student'];
$checks[] = current_user()['role'] === 'student';

if (in_array(false, $checks, true)) {
    fwrite(STDERR, "A smoke test failed.\n");
    exit(1);
}
echo 'Smoke tests passed (' . count($checks) . ' checks).' . PHP_EOL;
