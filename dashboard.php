<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
$user = require_login();

$stats = [];
if ($user['role'] === 'admin') {
    $stats = [
        ['Students', 'people', $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(), 'Registered learners'],
        ['Teachers', 'person-badge', $pdo->query('SELECT COUNT(*) FROM teachers')->fetchColumn(), 'Teaching staff'],
        ['Courses', 'journal-bookmark', $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn(), 'Active courses'],
        ['Attendance today', 'calendar-check', $pdo->query('SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE()')->fetchColumn(), 'Records for today'],
    ];
} elseif ($user['role'] === 'teacher') {
    $stmt = $pdo->prepare('SELECT id FROM teachers WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $teacherId = $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE teacher_id = ?');
    $stmt->execute([$teacherId ?: 0]);
    $courseCount = $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(DISTINCT en.student_id) FROM enrollments en JOIN courses c ON c.id = en.course_id WHERE c.teacher_id = ?');
    $stmt->execute([$teacherId ?: 0]);
    $studentCount = $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM attendance a JOIN courses c ON c.id = a.course_id WHERE c.teacher_id = ? AND a.attendance_date = CURDATE()');
    $stmt->execute([$teacherId ?: 0]);
    $todayCount = $stmt->fetchColumn();
    $stats = [
        ['My courses', 'journal-bookmark', $courseCount, 'Courses assigned to you'],
        ['My students', 'people', $studentCount, 'Across your courses'],
        ['Attendance today', 'calendar-check', $todayCount, 'Marked in your courses'],
    ];
} else {
    $stmt = $pdo->prepare('SELECT id FROM students WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $studentId = $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM enrollments WHERE student_id = ?');
    $stmt->execute([$studentId ?: 0]);
    $courseCount = $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM attendance WHERE student_id = ? AND status = ?');
    $stmt->execute([$studentId ?: 0, 'present']);
    $presentCount = $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM results WHERE student_id = ?');
    $stmt->execute([$studentId ?: 0]);
    $resultCount = $stmt->fetchColumn();
    $stats = [
        ['My courses', 'journal-bookmark', $courseCount, 'Courses you are enrolled in'],
        ['Classes attended', 'calendar-check', $presentCount, 'Attendance marked present'],
        ['Examinations', 'clipboard-data', $resultCount, 'Results recorded'],
    ];
}

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="welcome-banner">
    <div><span class="eyebrow">YOUR CAMPUS OVERVIEW</span><h2>Hello, <?= e($user['name']) ?> <span aria-hidden="true">✦</span></h2><p>Here’s what’s happening in your learning community today.</p></div>
    <div class="welcome-icon"><i class="bi bi-mortarboard"></i></div>
</div>
<div class="row g-3 stat-grid">
    <?php foreach ($stats as [$label, $icon, $value, $caption]): ?>
        <div class="col-sm-6 <?= count($stats) === 4 ? 'col-xl-3' : 'col-xl-4' ?>">
            <article class="stat-card">
                <div class="stat-icon"><i class="bi bi-<?= e($icon) ?>"></i></div>
                <span class="stat-label"><?= e($label) ?></span>
                <strong class="stat-value"><?= e((string) $value) ?></strong>
                <span class="stat-caption"><?= e($caption) ?></span>
            </article>
        </div>
    <?php endforeach; ?>
</div>
<div class="row g-4 mt-1">
    <div class="col-lg-7">
        <section class="content-card h-100">
            <div class="section-heading"><div><span class="eyebrow">QUICK ACCESS</span><h3>Keep things moving</h3></div></div>
            <div class="quick-links">
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="students.php"><i class="bi bi-person-plus"></i><span><strong>Add a student</strong><small>Create a learner record</small></span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="teachers.php"><i class="bi bi-person-badge"></i><span><strong>Manage teachers</strong><small>Update the teaching team</small></span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="courses.php"><i class="bi bi-journal-plus"></i><span><strong>Manage courses</strong><small>Set up classes and enrollment</small></span><i class="bi bi-arrow-up-right"></i></a>
                <?php elseif ($user['role'] === 'teacher'): ?>
                    <a href="attendance.php"><i class="bi bi-calendar2-check"></i><span><strong>Mark attendance</strong><small>Record a class register</small></span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="results.php"><i class="bi bi-clipboard2-data"></i><span><strong>Record results</strong><small>Enter examination marks</small></span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="students.php"><i class="bi bi-people"></i><span><strong>View my students</strong><small>See learners in your courses</small></span><i class="bi bi-arrow-up-right"></i></a>
                <?php else: ?>
                    <a href="courses.php"><i class="bi bi-journal-bookmark"></i><span><strong>My courses</strong><small>Review your enrolled courses</small></span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="attendance.php"><i class="bi bi-calendar2-check"></i><span><strong>My attendance</strong><small>Check your class record</small></span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="results.php"><i class="bi bi-clipboard2-data"></i><span><strong>My results</strong><small>Review examination marks</small></span><i class="bi bi-arrow-up-right"></i></a>
                <?php endif; ?>
            </div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="content-card highlight-card h-100">
            <span class="eyebrow">A LITTLE REMINDER</span>
            <h3>Small steps build great progress.</h3>
            <p>Keep student details up to date and record attendance regularly so everyone has a clear picture of the term.</p>
            <div class="highlight-art"><i class="bi bi-stars"></i><span>Learn · Grow · Succeed</span></div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
