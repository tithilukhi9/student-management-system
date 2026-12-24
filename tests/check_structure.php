<?php
declare(strict_types=1);

$requiredFiles = [
    'index.html', 'index.php', 'login.php', 'register.php', 'logout.php',
    'dashboard.php', 'students.php', 'teachers.php', 'courses.php',
    'attendance.php', 'results.php', 'profile.php',
    'config/database.php', 'config/.htaccess', 'includes/.htaccess',
    'database/.htaccess', 'includes/header.php', 'includes/sidebar.php',
    'includes/footer.php', 'includes/auth.php', 'assets/css/style.css',
    'assets/js/script.js', 'database/student_management.sql',
    '.github/workflows/cicd.yml', 'README.md', 'tests/run.php',
];

$missing = array_filter($requiredFiles, static fn(string $file): bool => !is_file(__DIR__ . '/../' . $file));
if ($missing) {
    fwrite(STDERR, 'Missing required project files: ' . implode(', ', $missing) . PHP_EOL);
    exit(1);
}
echo 'Project structure check passed.' . PHP_EOL;
