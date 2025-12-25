<?php
// public/student/view_attendance.php
// Shows detailed attendance history for a single subject.

$required_role = 'student';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/header.php';

$student_id = $_SESSION['user_id'];
$subject_id = filter_input(INPUT_GET, 'subject_id', FILTER_VALIDATE_INT);

if (!$subject_id) {
    die("Invalid subject specified.");
}

// --- Security Check ---
// Verify the student is actually enrolled in the requested subject.
$enrollment_check_sql = "SELECT subject_id FROM enrollments WHERE student_id = $1 AND subject_id = $2";
$enrollment_check_result = pg_query_params($db_conn, $enrollment_check_sql, [$student_id, $subject_id]);

if (pg_num_rows($enrollment_check_result) === 0) {
    http_response_code(403);
    die("Access Denied: You are not enrolled in this subject.");
}

// --- Fetch Subject Details ---
$subject_sql = "SELECT subject_name, subject_code FROM subjects WHERE subject_id = $1";
$subject_result = pg_query_params($db_conn, $subject_sql, [$subject_id]);
$subject_info = pg_fetch_assoc($subject_result);

// --- Fetch Detailed Attendance History ---
$history_sql = "SELECT attendance_date, status FROM attendance WHERE student_id = $1 AND subject_id = $2 ORDER BY attendance_date DESC";
$history_result = pg_query_params($db_conn, $history_sql, [$student_id, $subject_id]);
$attendance_history = pg_fetch_all($history_result);

// --- Calculate Statistics ---
// Total classes held for this subject
$total_classes_sql = "SELECT COUNT(DISTINCT attendance_date) FROM attendance WHERE subject_id = $1";
$total_classes_result = pg_query_params($db_conn, $total_classes_sql, [$subject_id]);
$total_classes_held = pg_fetch_result($total_classes_result, 0, 0);

// Total classes attended by this student
$attended_classes_sql = "SELECT COUNT(*) FROM attendance WHERE student_id = $1 AND subject_id = $2 AND status IN ('Present', 'Late')";
$attended_classes_result = pg_query_params($db_conn, $attended_classes_sql, [$student_id, $subject_id]);
$classes_attended = pg_fetch_result($attended_classes_result, 0, 0);

// Calculate percentage
$percentage = 0;
if ($total_classes_held > 0) {
    $percentage = ($classes_attended / $total_classes_held) * 100;
}
?>

<h1>Attendance History</h1>
<div style="margin-bottom: 1.5rem;"><button onclick="history.back()" class="button-secondary">&laquo; Go Back</button></div>
<h2><?php echo htmlspecialchars($subject_info['subject_name'] . ' (' . $subject_info['subject_code'] . ')'); ?></h2>

<div class="statistics-summary">
    <h3>Summary</h3>
    <p><strong>Total Classes Held:</strong> <?php echo (int)$total_classes_held; ?></p>
    <p><strong>Classes You Attended:</strong> <?php echo (int)$classes_attended; ?> ('Present' or 'Late')</p>
    <p><strong>Your Attendance Percentage:</strong> <?php echo number_format($percentage, 2); ?>%</p>
</div>

<h3>Detailed Log</h3>
<?php if (empty($attendance_history)): ?>
    <p>No attendance has been recorded for this subject yet.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($attendance_history as $record): ?>
                <tr>
                    <td><?php echo htmlspecialchars(date('D, M j, Y', strtotime($record['attendance_date']))); ?></td>
                    <td><?php echo htmlspecialchars($record['status']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<br>
<a href="dashboard.php">Back to Dashboard</a>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
