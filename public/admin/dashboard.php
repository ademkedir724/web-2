<?php
// public/admin/dashboard.php
// The main dashboard for administrators.

$required_role = 'admin';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';
?>

<h1>Administrator Dashboard</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>

<h2>Admin Actions:</h2>
<ul>
    <li><a href="create_users.php">Bulk Create Users</a></li>
    <!-- More admin features can be added here -->
</ul>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
