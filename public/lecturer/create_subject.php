<?php
// public/lecturer/create_subject.php
// Allows lecturers to create new subjects.

$required_role = 'lecturer';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/header.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_name = trim($_POST['subject_name'] ?? '');
    $subject_code = trim($_POST['subject_code'] ?? '');
    $lecturer_id = $_SESSION['user_id'];

    if (empty($subject_name) || empty($subject_code)) {
        $error = "Subject name and code are required.";
    } else {
        // Check for duplicate subject code
        $check_sql = "SELECT subject_id FROM subjects WHERE subject_code = $1";
        $check_result = pg_query_params($db_conn, $check_sql, [$subject_code]);
        if ($check_result && pg_num_rows($check_result) > 0) {
            $error = "Subject code '{$subject_code}' already exists. Please choose a unique code.";
        } else {
            $sql = "INSERT INTO subjects (subject_name, subject_code, lecturer_id) VALUES ($1, $2, $3)";
            $result = pg_query_params($db_conn, $sql, [$subject_name, $subject_code, $lecturer_id]);

            if ($result) {
                $_SESSION['message'] = "Subject '{$subject_name}' ({$subject_code}) created successfully!";
                header('Location: dashboard.php'); // Redirect to prevent form resubmission
                exit();
            } else {
                $error = "Failed to create subject: " . pg_last_error($db_conn);
                error_log("Subject creation failed: " . pg_last_error($db_conn));
            }
        }
    }
    // If there's an error, store it in session to display after refresh
    if ($error) {
        $_SESSION['error'] = $error;
        header('Location: create_subject.php');
        exit();
    }
}
?>

<div class="content-card">
    <h1>Create New Subject</h1>
<div style="margin-bottom: 1.5rem;"><button onclick="history.back()" class="button-secondary">&laquo; Go Back</button></div>

    <form action="create_subject.php" method="POST">
        <div>
            <label for="subject_name">Subject Name:</label>
            <input type="text" id="subject_name" name="subject_name" required value="<?php echo htmlspecialchars($_POST['subject_name'] ?? ''); ?>">
        </div>
        <br>
        <div>
            <label for="subject_code">Subject Code:</label>
            <input type="text" id="subject_code" name="subject_code" required value="<?php echo htmlspecialchars($_POST['subject_code'] ?? ''); ?>">
        </div>
        <br>
        <button type="submit" class="button-primary">Create Subject</button>
    </form>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
