<?php
/**
 * public/login.php
 *
 * Login page for all users.
 * Processes login credentials and redirects on success.
 */

// Start the session to manage user login state.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If user is already logged in, redirect them to their dashboard.
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: /admin/dashboard.php');
    } elseif ($_SESSION['role'] === 'lecturer') {
        header('Location: /lecturer/dashboard.php');
    } else {
        header('Location: /student/dashboard.php');
    }
    exit();
}

$error_message = '';

// Check if the form has been submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Include the database connection.
    require_once __DIR__ . '/../config/db.php';

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error_message = "Username and password are required.";
    } else {
        // Prepare a parameterized query to prevent SQL injection.
        $sql = "SELECT user_id, username, password_hash, full_name, role FROM users WHERE username = $1";
        $result = pg_query_params($db_conn, $sql, [$username]);

        if ($result && pg_num_rows($result) === 1) {
            $user = pg_fetch_assoc($result);

            // Verify the submitted password against the stored hash.
            if (password_verify($password, $user['password_hash'])) {
                // Password is correct. Store user data in the session.
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];

                // Regenerate session ID to prevent session fixation attacks.
                session_regenerate_id(true);

                // Role-based redirection.
                if ($user['role'] === 'admin') {
                    header('Location: /admin/dashboard.php');
                } elseif ($user['role'] === 'lecturer') {
                    header('Location: /lecturer/dashboard.php');
                } else {
                    header('Location: /student/dashboard.php');
                }
                exit();
            }
        }
        
        // If we reach here, login failed.
        $error_message = "Invalid username or password.";
    }
}

// --- Start HTML Output ---
require_once __DIR__ . '/../includes/header.php'; // Include the header
?>

<div class="content-card">
    <h1>Attendance Management System</h1>
    <h2>Login</h2>

    <?php
    // Display login status messages (e.g., from logout or session expiry).
    if (isset($_GET['status']) && $_GET['status'] === 'logged_out') {
        echo '<p class="message success">You have been successfully logged out.</p>';
    }
    if (isset($_GET['error']) && $_GET['error'] === 'not_logged_in') {
        echo '<p class="message error">You must be logged in to view that page.</p>';
    }
    if ($error_message) {
        echo '<p class="message error">' . htmlspecialchars($error_message) . '</p>';
    }
    ?>

    <form action="login.php" method="POST">
        <div>
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
        </div>
        <div>
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="button-primary">Login</button>
    </form>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php'; // Include the footer
?>