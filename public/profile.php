<?php
// public/profile.php
// Allows logged-in users (admin, lecturer, student) to view and update their profile information and change their password.

require_once __DIR__ . '/../includes/auth_check.php'; // Ensures user is logged in
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$user_id = $_SESSION['user_id'];
$user_data = [];
$error = '';
$message = '';

// --- Fetch current user data ---
$fetch_user_sql = "SELECT username, full_name, email, id_number, password_hash FROM users WHERE user_id = $1";
$fetch_user_result = pg_query_params($db_conn, $fetch_user_sql, [$user_id]);
if ($fetch_user_result && pg_num_rows($fetch_user_result) > 0) {
    $user_data = pg_fetch_assoc($fetch_user_result);
} else {
    // This should ideally not happen if auth_check.php is working
    $error = "User data not found. Please log in again.";
}


// --- Handle Profile Update Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_full_name = trim($_POST['full_name'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $new_id_number = trim($_POST['id_number'] ?? '');
    $new_id_number_insert = empty($new_id_number) ? null : $new_id_number;

    if (empty($new_full_name) || empty($new_email)) {
        $error = "Full Name and Email cannot be empty.";
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check for duplicate email (if changed)
        if ($new_email !== $user_data['email']) {
            $check_email_sql = "SELECT user_id FROM users WHERE email = $1 AND user_id != $2";
            $check_email_result = pg_query_params($db_conn, $check_email_sql, [$new_email, $user_id]);
            if (pg_num_rows($check_email_result) > 0) {
                $error = "Another account already uses that email address.";
            }
        }
        // Check for duplicate id_number (if changed and not null)
        if ($new_id_number_insert !== $user_data['id_number'] && $new_id_number_insert !== null) {
            $check_id_sql = "SELECT user_id FROM users WHERE id_number = $1 AND user_id != $2";
            $check_id_result = pg_query_params($db_conn, $check_id_sql, [$new_id_number_insert, $user_id]);
            if (pg_num_rows($check_id_result) > 0) {
                $error = "Another account already uses that ID Number.";
            }
        }
        
        if (empty($error)) {
            $update_sql = "UPDATE users SET full_name = $1, email = $2, id_number = $3 WHERE user_id = $4";
            $update_result = pg_query_params($db_conn, $update_sql, [$new_full_name, $new_email, $new_id_number_insert, $user_id]);

            if ($update_result) {
                $_SESSION['full_name'] = $new_full_name; // Update session data immediately
                $message = "Profile updated successfully!";
                // Re-fetch user data to display the latest changes
                $fetch_user_result = pg_query_params($db_conn, $fetch_user_sql, [$user_id]);
                if ($fetch_user_result) $user_data = pg_fetch_assoc($fetch_user_result);
            } else {
                $error = "Failed to update profile: " . pg_last_error($db_conn);
                error_log("Profile update failed for user {$user_id}: " . pg_last_error($db_conn));
            }
        }
    }
}

// --- Handle Change Password Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
        $error = "All password fields are required.";
    } elseif ($new_password !== $confirm_new_password) {
        $error = "New password and confirmation do not match.";
    } elseif (strlen($new_password) < 8) { // Basic password strength check
        $error = "New password must be at least 8 characters long.";
    } else {
        // Verify current password
        if (password_verify($current_password, $user_data['password_hash'])) {
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_password_sql = "UPDATE users SET password_hash = $1 WHERE user_id = $2";
            $update_password_result = pg_query_params($db_conn, $update_password_sql, [$new_password_hash, $user_id]);

            if ($update_password_result) {
                $message = "Password changed successfully!";
                // Clear password fields from form
                $_POST['current_password'] = $_POST['new_password'] = $_POST['confirm_new_password'] = '';
            } else {
                $error = "Failed to change password: " . pg_last_error($db_conn);
                error_log("Password change failed for user {$user_id}: " . pg_last_error($db_conn));
            }
        } else {
            $error = "Current password is incorrect.";
        }
    }
}
?>

<h1>User Profile</h1>
<div style="margin-bottom: 1.5rem;"><button onclick="history.back()" class="button-secondary">&laquo; Go Back</button></div>

<?php if ($error): ?>
    <p class="message error"><?php echo htmlspecialchars($error); ?></p>
<?php endif; ?>
<?php if ($message): ?>
    <p class="message success"><?php echo htmlspecialchars($message); ?></p>
<?php endif; ?>

<?php if (!empty($user_data)): ?>
    <div class="profile-section">
        <h2>Personal Information</h2>
        <form action="profile.php" method="POST">
            <div>
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_data['username']); ?>" readonly>
            </div>
            <div>
                <label for="full_name">Full Name:</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
            </div>
            <div>
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
            </div>
            <div>
                <label for="id_number">ID Number:</label>
                <input type="text" id="id_number" name="id_number" value="<?php echo htmlspecialchars($user_data['id_number'] ?? ''); ?>">
            </div>
            <button type="submit" name="update_profile">Update Profile</button>
        </form>
    </div>

    <div class="profile-section">
        <h2>Change Password</h2>
        <form action="profile.php" method="POST">
            <div>
                <label for="current_password">Current Password:</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <div>
                <label for="new_password">New Password:</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>
            <div>
                <label for="confirm_new_password">Confirm New Password:</label>
                <input type="password" id="confirm_new_password" name="confirm_new_password" required>
            </div>
            <button type="submit" name="change_password">Change Password</button>
        </form>
    </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
