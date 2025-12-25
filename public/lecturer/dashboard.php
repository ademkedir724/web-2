<?php
// public/lecturer/dashboard.php
// Placeholder for Lecturer Dashboard
// This file will be fully implemented in Phase 5.
$required_role = 'lecturer';
require_once __DIR__ . '/../../includes/auth_check.php';

// Display dashboard content here for authenticated lecturers
echo "<h1>Lecturer Dashboard</h1>";
echo "<p>Welcome, " . htmlspecialchars($_SESSION['full_name']) . "!</p>";
echo '<p><a href="../logout.php">Logout</a></p>';
?>