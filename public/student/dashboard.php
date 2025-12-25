<?php
// public/student/dashboard.php
// The main dashboard for students.

$required_role = 'student';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/header.php';

$student_id = $_SESSION['user_id'];
$subjects = [];

// This complex query fetches all subjects a student is enrolled in
// and calculates their attendance percentage for each subject on the fly.
$sql = "
    SELECT 
        s.subject_id, 
        s.subject_name, 
        s.subject_code,
        COALESCE(
            (
                -- Numerator: Count of 'Present' or 'Late' statuses for this student in this subject
                (SELECT COUNT(*) 
                 FROM attendance 
                 WHERE student_id = e.student_id AND subject_id = s.subject_id AND status IN ('Present', 'Late'))
                /
                -- Denominator: Count of distinct attendance days held for this subject
                -- NULLIF prevents division by zero if no classes have been held
                NULLIF((SELECT COUNT(DISTINCT attendance_date) 
                        FROM attendance 
                        WHERE subject_id = s.subject_id), 0)::float
            ) * 100, 
        0) AS attendance_percentage -- If calculation results in NULL (e.g., no classes held), default to 0
    FROM subjects s
    JOIN enrollments e ON s.subject_id = e.subject_id
    WHERE e.student_id = $1
    ORDER BY s.subject_name;
";

$result = pg_query_params($db_conn, $sql, [$student_id]);

if ($result) {
    $subjects = pg_fetch_all($result);
} else {
    error_log("Student dashboard query failed: " . pg_last_error($db_conn));
}
?>

<h1>Student Dashboard</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>

<h2>My Enrolled Subjects</h2>

<?php if (empty($subjects)): ?>
    <p>You are not yet enrolled in any subjects. Please contact your lecturer.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Subject Code</th>
                <th>Subject Name</th>
                <th>Attendance Percentage</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subjects as $subject): ?>
                <tr>
                    <td><?php echo htmlspecialchars($subject['subject_code']); ?></td>
                    <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                    <td>
                        <?php 
                            // Format the percentage to 2 decimal places
                            echo number_format((float)$subject['attendance_percentage'], 2) . '%';
                        ?>
                    </td>
                    <td>
                        <a href="view_attendance.php?subject_id=<?php echo htmlspecialchars($subject['subject_id']); ?>">
                            View History
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
