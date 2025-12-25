<?php
// public/lecturer/reports.php
// Provides detailed attendance reports for a lecturer's subjects.

$required_role = 'lecturer';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/header.php';

$lecturer_id = $_SESSION['user_id'];
$report_data = [];
$subject_info = null;

// --- Fetch Lecturer's Subjects for the dropdown ---
$subjects_sql = "SELECT subject_id, subject_name, subject_code FROM subjects WHERE lecturer_id = $1 ORDER BY subject_name";
$subjects_result = pg_query_params($db_conn, $subjects_sql, [$lecturer_id]);
$lecturer_subjects = pg_fetch_all($subjects_result);

$selected_subject_id = filter_input(INPUT_GET, 'subject_id', FILTER_VALIDATE_INT);

// --- If a subject is selected, generate the report ---
if ($selected_subject_id) {
    // Security check: ensure the selected subject belongs to the lecturer
    $is_lecturer_subject = false;
    foreach ($lecturer_subjects as $sub) {
        if ((int)$sub['subject_id'] === $selected_subject_id) {
            $is_lecturer_subject = true;
            $subject_info = $sub;
            break;
        }
    }

    if ($is_lecturer_subject) {
        // Use the optimized query from the explanation
        $report_sql = "
            SELECT
                u.full_name, u.username,
                COALESCE(att_stats.attended_count, 0) AS attended_classes,
                (SELECT COUNT(DISTINCT attendance_date) FROM attendance WHERE subject_id = $1) AS total_classes_held,
                COALESCE((att_stats.attended_count / NULLIF((SELECT COUNT(DISTINCT attendance_date) FROM attendance WHERE subject_id = $1), 0)::float) * 100, 0) AS attendance_percentage
            FROM users u
            JOIN enrollments e ON u.user_id = e.student_id
            LEFT JOIN (
                SELECT student_id, COUNT(*) AS attended_count
                FROM attendance
                WHERE subject_id = $1 AND status IN ('Present', 'Late')
                GROUP BY student_id
            ) AS att_stats ON u.user_id = att_stats.student_id
            WHERE e.subject_id = $1
            ORDER BY u.full_name;
        ";
        
        $report_result = pg_query_params($db_conn, $report_sql, [$selected_subject_id]);
        if ($report_result) {
            $report_data = pg_fetch_all($report_result);
        } else {
            $_SESSION['error'] = "Failed to generate report: " . pg_last_error($db_conn);
            error_log("Report generation failed: " . pg_last_error($db_conn));
        }
    } else {
        $_SESSION['error'] = "You are not authorized to view reports for this subject.";
    }
}
?>

<div class="content-card">
    <h1>Attendance Reports</h1>
<div style="margin-bottom: 1.5rem;"><button onclick="history.back()" class="button-secondary">&laquo; Go Back</button></div>

    <form action="reports.php" method="GET">
        <div>
            <label for="subject_id">Select a Subject to Generate Report:</label>
            <select id="subject_id" name="subject_id" onchange="this.form.submit()">
                <option value="">-- Select Subject --</option>
                <?php if ($lecturer_subjects): ?>
                    <?php foreach ($lecturer_subjects as $subject): ?>
                        <option value="<?php echo htmlspecialchars($subject['subject_id']); ?>"
                                <?php echo ((int)$selected_subject_id === (int)$subject['subject_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars("{$subject['subject_code']} - {$subject['subject_name']}"); ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
    </form>

    <?php if ($selected_subject_id && $subject_info): ?>
        <hr>
        <h2>Report for <?php echo htmlspecialchars($subject_info['subject_name']); ?></h2>

        <?php if (empty($report_data)): ?>
            <p class="message orange">No students are enrolled in this subject, or no attendance has been marked yet.</p>
        <?php else: 
            // Get total classes held from the first row (it's the same for all)
            $total_classes_held = $report_data[0]['total_classes_held'];
        ?>
            <h3>Summary</h3>
            <p><strong>Total Classes Held:</strong> <?php echo (int)$total_classes_held; ?></p>
            <p><strong>Total Students Enrolled:</strong> <?php echo count($report_data); ?></p>
            
            <h3>Student Breakdown</h3>
            <table>
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Username</th>
                        <th>Attended Classes</th>
                        <th>Attendance Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report_data as $student_row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student_row['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($student_row['username']); ?></td>
                            <td><?php echo htmlspecialchars($student_row['attended_classes']); ?> / <?php echo (int)$total_classes_held; ?></td>
                            <td><?php echo number_format((float)$student_row['attendance_percentage'], 2); ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</div>


<?php
require_once __DIR__ . '/../../includes/footer.php';
?>