<?php
// public/admin/create_users.php
// Allows admins to bulk-create new lecturer or student accounts.

$required_role = 'admin';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/header.php';

$success_log = [];
$error_log = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role_to_create = $_POST['role_to_create'] ?? '';
    $user_data_raw = trim($_POST['user_data'] ?? '');

    // Validate the selected role
    if (!in_array($role_to_create, ['lecturer', 'student'])) {
        $error_log[] = "Invalid role selected. Please choose 'lecturer' or 'student'.";
    } else {
        $lines = explode("\n", $user_data_raw);
        $line_number = 0;

        foreach ($lines as $line) {
            $line_number++;
            $line = trim($line);
            if (empty($line)) continue;

            // Use str_getcsv for robust parsing
            $data = str_getcsv($line);

            if (count($data) !== 4) {
                $error_log[] = "Line {$line_number}: Invalid format. Expected 4 fields (username,FullName,email,id_number), but found " . count($data) . ".";
                continue;
            }

            [$username, $full_name, $email, $id_number] = $data;
            $plain_password = $id_number; // Temporary password is the ID number as requested.

            // --- Data Validation ---
            if (empty($username) || empty($full_name) || empty($plain_password) || empty($email)) {
                $error_log[] = "Line {$line_number} ('{$username}'): Missing required fields. Username, Full Name, Password, and Email are all mandatory.";
                continue;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error_log[] = "Line {$line_number} ('{$username}'): Invalid email format for '{$email}'.";
                continue;
            }

            // --- Check for Duplicates ---
            $check_sql = "SELECT user_id FROM users WHERE username = $1 OR email = $2";
            $check_result = pg_query_params($db_conn, $check_sql, [$username, $email]);

            if (pg_num_rows($check_result) > 0) {
                $error_log[] = "Line {$line_number}: User with username '{$username}' or email '{$email}' already exists. Skipping.";
                continue;
            }

            // --- Hash and Insert ---
            $password_hash = password_hash($plain_password, PASSWORD_DEFAULT);
            $id_number_to_insert = empty($id_number) ? null : $id_number;

            $insert_sql = "INSERT INTO users (username, password_hash, full_name, role, email, id_number) VALUES ($1, $2, $3, $4, $5, $6)";
            $params = [$username, $password_hash, $full_name, $role_to_create, $email, $id_number_to_insert];
            $insert_result = pg_query_params($db_conn, $insert_sql, $params);

            if ($insert_result) {
                $success_log[] = "Successfully created user '{$username}' ('{$full_name}') with role '{$role_to_create}'.";
            } else {
                $error_log[] = "Line {$line_number} ('{$username}'): Database error on insert. " . pg_last_error($db_conn);
            }
        }
    }
}
?>

<h1>Bulk Create Users</h1>
<div style="margin-bottom: 1.5rem;"><button onclick="history.back()" class="button-secondary">&laquo; Go Back</button></div>

<form action="create_users.php" method="POST">
    <div>
        <label for="role_to_create">Role for all new users:</label>
        <select id="role_to_create" name="role_to_create" required>
            <option value="student">Student</option>
            <option value="lecturer">Lecturer</option>
        </select>
    </div>
    
    <div>
        <label for="user_data">User Data:</label>
        <p style="font-size: 0.9em; color: #666;">
            Enter one user per line in the following format (password will be set to ID Number):<br>
            <code>username,FullName,email,id_number</code>
        </p>
        <textarea id="user_data" name="user_data" rows="10" style="width: 100%; font-family: monospace;" required placeholder="jdoe,John Doe,jdoe@example.com,STU12345
asmith,Alice Smith,asmith@example.com,STU12346"></textarea>
    </div>

    <button type="submit">Create Users</button>
</form>

<?php if (!empty($success_log) || !empty($error_log)): ?>
    <hr>
    <h2>Creation Summary</h2>
    
    <?php if (!empty($success_log)): ?>
        <h3>Success</h3>
        <ul style="color: green;">
            <?php foreach ($success_log as $message): ?>
                <li><?php echo htmlspecialchars($message); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if (!empty($error_log)): ?>
        <h3>Errors</h3>
        <ul style="color: red;">
            <?php foreach ($error_log as $message): ?>
                <li><?php echo htmlspecialchars($message); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

<?php endif; ?>


<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
