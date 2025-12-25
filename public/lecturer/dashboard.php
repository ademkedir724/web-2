<?php
// public/lecturer/dashboard.php
// Lecturer Dashboard

$required_role = 'lecturer';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';
?>

<h1>Lecturer Dashboard</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! From here you can manage your subjects and student attendance.</p>

<div class="dashboard-grid">
    <div class="dashboard-card">
        <h3>Create New Subject</h3>
        <p>Define a new subject with a name and unique code that you will teach.</p>
        <a href="create_subject.php" class="button-secondary">Go to Create</a>
    </div>
    <div class="dashboard-card">
        <h3>Enroll Students</h3>
        <p>Enroll existing students into one of your subjects by using their username.</p>
        <a href="enroll_student.php" class="button-secondary">Go to Enroll</a>
    </div>
    <div class="dashboard-card">
        <h3>Mark Attendance</h3>
        <p>Select a subject and date to mark attendance for all enrolled students.</p>
        <a href="mark_attendance.php" class="button-secondary">Go to Mark</a>
    </div>
    <div class="dashboard-card">
        <h3>View Reports</h3>
        <p>Generate detailed reports to see attendance percentages for each student in a subject.</p>
        <a href="reports.php" class="button-secondary">Go to Reports</a>
    </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
