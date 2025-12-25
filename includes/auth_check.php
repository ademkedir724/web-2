<?php
/**
 * includes/auth_check.php
 * 
 * Session Protection Script
 *
 * This script checks if a user is authenticated. It can also optionally
 * check if the user has a specific role required to view the page.
 *
 * It should be included at the VERY TOP of any PHP file that requires a user to be logged in.
 * 
 * Usage:
 * require_once __DIR__ . '/path/to/auth_check.php';
 * 
 * To also check for a specific role:
 * $required_role = 'lecturer';
 * require_once __DIR__ . '/path/to/auth_check.php';
 */

// A session must be started before any session variables can be accessed.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Determine the base path for redirects. This makes the script more portable.
// It calculates the path from the current directory to the 'public' folder's parent.
// For example, from /public/lecturer/, it goes up two levels to the project root.
// From there, login.php is at /login.php.
// This is a bit complex, a simpler but less flexible way is to use hardcoded relative paths like '../login.php'.
$public_path_component = '/public/';
$path_to_public = substr(__DIR__, 0, strpos(__DIR__, $public_path_component) + strlen($public_path_component));
$base_url = '/'; // Assuming the project root is the web root for simplicity in redirects.

// Check 1: Is the user logged in at all?
if (!isset($_SESSION['user_id'])) {
    // If not, redirect to the login page and terminate the script.
    header("Location: {$base_url}login.php?error=not_logged_in");
    exit();
}

// Check 2: Does the page require a specific role?
// A page can define a $required_role variable *before* including this script.
if (isset($required_role) && $_SESSION['role'] !== $required_role) {
    // If the user's role doesn't match, they are forbidden.
    http_response_code(403); // HTTP 403 Forbidden
    die("Forbidden: You do not have permission to access this page.");
}

// If the script reaches this point, the user is authenticated and has the required role (if any).
