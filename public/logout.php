<?php
/**
 * public/logout.php
 * 
 * Destroys the user session and logs them out.
 */

// A session must be started before it can be destroyed.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Unset all of the session variables.
$_SESSION = [];

// 2. If it's desired to kill the session, also delete the session cookie.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Finally, destroy the session.
session_destroy();

// 4. Redirect to the login page with a status message.
header("Location: login.php?status=logged_out");
exit();
