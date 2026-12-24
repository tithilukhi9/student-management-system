<?php
$role = $user['role'];
$navigation = [
    ['dashboard.php', 'grid-1x2', 'Dashboard', ['admin', 'teacher', 'student']],
    ['students.php', 'people', 'Students', ['admin', 'teacher']],
    ['teachers.php', 'person-badge', 'Teachers', ['admin']],
    ['courses.php', 'journal-bookmark', 'Courses', ['admin', 'teacher', 'student']],
    ['attendance.php', 'calendar-check', 'Attendance', ['admin', 'teacher', 'student']],
    ['results.php', 'clipboard-data', 'Results', ['admin', 'teacher', 'student']],
    ['profile.php', 'person-circle', 'My profile', ['admin', 'teacher', 'student']],
];
?>
<aside class="sidebar" data-sidebar>
    <a class="brand" href="dashboard.php"><span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span><span>Campus<span class="brand-light">Desk</span></span></a>
    <div class="sidebar-label">WORKSPACE</div>
    <nav class="nav flex-column">
        <?php foreach ($navigation as [$url, $icon, $label, $roles]): ?>
            <?php if (in_array($role, $roles, true)): ?>
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === $url ? 'active' : '' ?>" href="<?= e($url) ?>">
                    <i class="bi bi-<?= e($icon) ?>"></i><span><?= e($label) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="help-card">
            <i class="bi bi-lightbulb"></i>
            <strong>Need a hand?</strong>
            <span>Check the setup guide in README.md.</span>
        </div>
        <span class="sidebar-version">CampusDesk · Student Management</span>
    </div>
</aside>
