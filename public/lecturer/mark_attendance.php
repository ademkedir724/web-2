<?php
// public/lecturer/mark_attendance.php
// Allows lecturers to mark attendance for students in their subjects.

$required_role = 'lecturer';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/header.php';

$lecturer_id = $_SESSION['user_id'];
$message = '';
$error = '';

// --- Fetch Lecturer's Subjects ---
$subjects_sql = "SELECT subject_id, subject_name, subject_code FROM subjects WHERE lecturer_id = $1 ORDER BY subject_name";
$subjects_result = pg_query_params($db_conn, $subjects_sql, [$lecturer_id]);
$lecturer_subjects = pg_fetch_all($subjects_result);

if (!$lecturer_subjects) {
    $error = "You have not created any subjects yet. Please create a subject first.";
}

$selected_subject_id = filter_input(INPUT_GET, 'subject_id', FILTER_VALIDATE_INT);
$selected_date = filter_input(INPUT_GET, 'attendance_date', FILTER_SANITIZE_STRING);

// If no date is selected, default to today
if (empty($selected_date)) {
    $selected_date = date('Y-m-d');
}

// --- Handle Attendance Marking (POST Request) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $post_subject_id = filter_input(INPUT_POST, 'subject_id', FILTER_VALIDATE_INT);
    $post_attendance_date = filter_input(INPUT_POST, 'attendance_date', FILTER_SANITIZE_STRING);
    $student_statuses = $_POST['student_status'] ?? []; // Array of student_id => status

    if (!$post_subject_id || empty($post_attendance_date) || empty($student_statuses)) {
        $error = "Invalid form submission. Please ensure all fields are selected.";
    } else {
        // --- Validation Layer ---
        // 1. Get a definitive list of enrolled students for this subject from the DB
        $enrolled_sql = "SELECT user_id FROM users u JOIN enrollments e ON u.user_id = e.student_id WHERE e.subject_id = $1";
        $enrolled_result = pg_query_params($db_conn, $enrolled_sql, [$post_subject_id]);
        // BUG FIX: The student IDs from the database are strings, so we cast them to integers
        // to ensure the strict type comparison below works correctly (integer vs. integer).
        $enrolled_student_ids = array_map('intval', array_column(pg_fetch_all($enrolled_result), 'user_id'));

        $valid_statuses = ['Present', 'Absent', 'Late'];
        $validated_statuses = [];

        // 2. Loop through submitted data and validate it against the definitive list
        foreach ($student_statuses as $student_id => $status) {
            $student_id_int = (int)$student_id;
            // Check if the submitted student ID is actually enrolled
            if (!in_array($student_id_int, $enrolled_student_ids, true)) {
                $error = "Invalid submission: Contains data for a student not enrolled in this class.";
                break; // Halt on first invalid student
            }
            // Check if the status is one of the allowed values
            if (!in_array($status, $valid_statuses, true)) {
                $error = "Invalid submission: Status '{$status}' is not a valid option.";
                break; // Halt on first invalid status
            }
            $validated_statuses[$student_id_int] = $status;
        }

        // 3. Ensure all enrolled students were accounted for in the submission
        if (!$error && count($validated_statuses) !== count($enrolled_student_ids)) {
            $error = "Invalid submission: Not all students were assigned an attendance status.";
        }
        // --- End Validation Layer ---

        if (!$error) {
            // Check for existing attendance records for this subject and date
            $check_attendance_sql = "SELECT attendance_id FROM attendance WHERE subject_id = $1 AND attendance_date = $2";
            $check_attendance_result = pg_query_params($db_conn, $check_attendance_sql, [$post_subject_id, $post_attendance_date]);

            if (pg_num_rows($check_attendance_result) > 0) {
                $error = "Attendance has already been marked for this subject on " . htmlspecialchars($post_attendance_date) . ".";
                // In a real application, you might offer an option to 'edit' attendance here.
            } elseif (strtotime($post_attendance_date) > strtotime(date('Y-m-d'))) {
                $error = "Cannot mark attendance for a future date.";
            } else {
                // Begin transaction for atomic attendance marking
                pg_query($db_conn, "BEGIN");
                $all_inserted = true;

                // Use the validated data array
                foreach ($validated_statuses as $student_id => $status) {
                    $insert_sql = "INSERT INTO attendance (subject_id, student_id, attendance_date, status) VALUES ($1, $2, $3, $4)";
                    $insert_result = pg_query_params($db_conn, $insert_sql, [$post_subject_id, $student_id, $post_attendance_date, $status]);

                    if (!$insert_result) {
                        $all_inserted = false;
                        error_log("Failed to insert attendance for student {$student_id}: " . pg_last_error($db_conn));
                        break; // Exit loop on first error
                    }
                }

                if ($all_inserted) {
                    pg_query($db_conn, "COMMIT");
                    $_SESSION['message'] = "Attendance successfully marked for " . htmlspecialchars($post_attendance_date) . ".";
                    header('Location: mark_attendance.php?subject_id=' . $post_subject_id . '&attendance_date=' . $post_attendance_date);
                    exit();
                } else {
                    pg_query($db_conn, "ROLLBACK");
                    $error = "Failed to mark attendance for some students. Please try again.";
                }
            }
        }
    }
    if ($error) {
        $_SESSION['error'] = $error;
        // Redirect back to avoid form resubmission issues, preserving selected subject/date if possible
        header('Location: mark_attendance.php?subject_id=' . $post_subject_id . '&attendance_date=' . $post_attendance_date);
        exit();
    }
}

?>

<div class="content-card">
    <h1>Mark Attendance</h1>
<div style="margin-bottom: 1.5rem;"><button onclick="history.back()" class="button-secondary">&laquo; Go Back</button></div>

    <form action="mark_attendance.php" method="GET">
        <div>
            <label for="subject_id">Select Subject:</label>
            <select id="subject_id" name="subject_id" required>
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
        <div>
            <label for="attendance_date">Date:</label>
            <input type="date" id="attendance_date" name="attendance_date" required value="<?php echo htmlspecialchars($selected_date); ?>" max="<?php echo date('Y-m-d'); ?>">
        </div>
        <button type="submit" class="button-primary">Select Subject & Date</button>
    </form>

    <?php
    // Display student list for attendance marking if a subject and date are selected
    if ($selected_subject_id && $selected_date && !$error) {
        // Fetch students enrolled in the selected subject
        $students_sql = "
            SELECT u.user_id, u.full_name, u.username
            FROM users u
            JOIN enrollments e ON u.user_id = e.student_id
            WHERE e.subject_id = $1 AND u.role = 'student'
            ORDER BY u.full_name";
        $students_result = pg_query_params($db_conn, $students_sql, [$selected_subject_id]);
        $enrolled_students = pg_fetch_all($students_result);

        if ($enrolled_students) {
            // Check if attendance already marked for this subject and date
            $check_attendance_sql = "SELECT attendance_id FROM attendance WHERE subject_id = $1 AND attendance_date = $2";
            $check_attendance_result = pg_query_params($db_conn, $check_attendance_sql, [$selected_subject_id, $selected_date]);

            if (pg_num_rows($check_attendance_result) > 0) {
                echo '<p class="message error">Attendance has already been marked for this subject on ' . htmlspecialchars($selected_date) . '. You cannot resubmit.</p>';
                echo '<p><a href="mark_attendance.php">Mark attendance for another day/subject.</a></p>';
            } else {
                ?>
                <hr>
                <h2>Mark Attendance for
                    <?php
                    foreach ($lecturer_subjects as $subject) {
                        if ((int)$subject['subject_id'] === (int)$selected_subject_id) {
                            echo htmlspecialchars("{$subject['subject_name']} ({$subject['subject_code']})");
                            break;
                        }
                    }
                    ?>
                    on <?php echo htmlspecialchars($selected_date); ?>
                </h2>
                <form action="mark_attendance.php" method="POST">
                    <input type="hidden" name="subject_id" value="<?php echo htmlspecialchars($selected_subject_id); ?>">
                    <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($selected_date); ?>">
                    <table>
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Username</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrolled_students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['username']); ?></td>
                                    <td>
                                        <div class="status-pills">
                                        <label><input type="radio" name="student_status[<?php echo $student['user_id']; ?>]" value="Present" required><span>Present</span></label>
                                        <label><input type="radio" name="student_status[<?php echo $student['user_id']; ?>]" value="Absent"><span>Absent</span></label>
                                        <label><input type="radio" name="student_status[<?php echo $student['user_id']; ?>]" value="Late"><span>Late</span></label>
                                    </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <br>
                    <button type="submit" class="button-primary">Submit Attendance</button>
                </form>
                <?php
            }
        } else {
            echo '<p class="message orange">No students are enrolled in this subject yet. Please <a href="enroll_student.php">enroll students</a> first.</p>';
        }
    } else if ($selected_subject_id && $selected_date && $error) {
        // Error already displayed at the top.
    }
    ?>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>