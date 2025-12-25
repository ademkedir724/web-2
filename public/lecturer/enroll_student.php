<?php
// public/lecturer/enroll_student.php
// Allows lecturers to enroll students into their subjects.

$required_role = 'lecturer';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/header.php';

$lecturer_id = $_SESSION['user_id'];
$message = '';
$error = '';

// --- Fetch Lecturer's Subjects ---
// Get all subjects taught by the logged-in lecturer
$subjects_sql = "SELECT subject_id, subject_name, subject_code FROM subjects WHERE lecturer_id = $1 ORDER BY subject_name";
$subjects_result = pg_query_params($db_conn, $subjects_sql, [$lecturer_id]);
$lecturer_subjects = pg_fetch_all($subjects_result);

if (!$lecturer_subjects) {
    $error = "You have not created any subjects yet. Please create a subject first.";
}

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $subject_id = filter_input(INPUT_POST, 'subject_id', FILTER_VALIDATE_INT);
    $student_username = trim(filter_input(INPUT_POST, 'student_username', FILTER_SANITIZE_STRING));

    if (!$subject_id || empty($student_username)) {
        $error = "Subject and Student Username are required.";
    } else {
        // 1. Verify subject belongs to the lecturer
        $subject_valid = false;
        foreach ($lecturer_subjects as $sub) {
            if ((int)$sub['subject_id'] === $subject_id) {
                $subject_valid = true;
                break;
            }
        }

        if (!$subject_valid) {
            $error = "Invalid subject selected or subject does not belong to you.";
        } else {
            // 2. Find student by username and verify they are a student
            $student_sql = "SELECT user_id FROM users WHERE username = $1 AND role = 'student'";
            $student_result = pg_query_params($db_conn, $student_sql, [$student_username]);
            $student_data = pg_fetch_assoc($student_result);

            if (!$student_data) {
                $error = "Student with username '{$student_username}' not found or is not a student.";
            } else {
                $student_id = $student_data['user_id'];

                // 3. Attempt to enroll the student
                $enroll_sql = "INSERT INTO enrollments (student_id, subject_id) VALUES ($1, $2)";
                $enroll_result = pg_query_params($db_conn, $enroll_sql, [$student_id, $subject_id]);

                if ($enroll_result) {
                    $_SESSION['message'] = "Student '{$student_username}' enrolled successfully.";
                    header('Location: enroll_student.php');
                    exit();
                } else {
                    // Check for unique constraint violation (duplicate enrollment)
                    $pg_error = pg_last_error($db_conn);
                    if (strpos($pg_error, 'duplicate key value violates unique constraint "enrollments_student_id_subject_id_key"') !== false) {
                        $error = "Student '{$student_username}' is already enrolled in this subject.";
                    } else {
                        $error = "Failed to enroll student: " . $pg_error;
                        error_log("Enrollment failed: " . $pg_error);
                    }
                }
            }
        }
    }
    // If there's an error during POST, store it in session to display after refresh
    if ($error) {
        $_SESSION['error'] = $error;
        header('Location: enroll_student.php');
        exit();
    }
}
?>

<div class="content-card">
    <h1>Enroll Student in Subject</h1>
<div style="margin-bottom: 1.5rem;"><button onclick="history.back()" class="button-secondary">&laquo; Go Back</button></div>

    <?php if ($error): ?>
        <p class="message error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if (!$lecturer_subjects): ?>
        <p class="message orange">You must create subjects before you can enroll students. <a href="create_subject.php">Create Subject</a></p>
    <?php else: ?>
        <form action="enroll_student.php" method="POST">
            <div>
                <label for="subject_id">Select Subject:</label>
                <select id="subject_id" name="subject_id" required>
                    <?php foreach ($lecturer_subjects as $subject): ?>
                        <option value="<?php echo htmlspecialchars($subject['subject_id']); ?>">
                            <?php echo htmlspecialchars("{$subject['subject_code']} - {$subject['subject_name']}"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="student_username">Student Username:</label>
                <input type="text" id="student_username" name="student_username" required value="<?php echo htmlspecialchars($_POST['student_username'] ?? ''); ?>">
            </div>
            <button type="submit" class="button-primary">Enroll Student</button>
        </form>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>