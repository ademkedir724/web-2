<?php
// public/lecturer/dashboard.php
// Lecturer Dashboard
$required_role = 'lecturer';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';
?>

<h1>Lecturer Dashboard</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>

<h2>Lecturer Actions:</h2>
<ul>
    <li><a href="create_subject.php">Create New Subject</a></li>
    <li><a href="enroll_student.php">Enroll Students in Subject</a></li>
    <li><a href="mark_attendance.php">Mark Attendance</a></li>
    <li><a href="mark_attendance.php">Mark Attendance</a></li>
    <li><a href="reports.php">View Attendance Reports</a></li>
</ul>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>