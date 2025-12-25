<?php
// public/student/dashboard.php
// Placeholder for Student Dashboard
// This file will be fully implemented in Phase 6.
$required_role = 'student';
require_once __DIR__ . '/../../includes/auth_check.php';

// Display dashboard content here for authenticated students
echo "<h1>Student Dashboard</h1>";
echo "<p>Welcome, " . htmlspecialchars($_SESSION['full_name']) . "!</p>";
echo '<p><a href="../logout.php">Logout</a></p>';
?>