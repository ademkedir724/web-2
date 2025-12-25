<?php
// public/admin/dashboard.php
// The main dashboard for administrators.

$required_role = 'admin';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';
?>

<h1>Administrator Dashboard</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! You can manage users from this central dashboard.</p>

<div class="dashboard-grid">
    <div class="dashboard-card">
        <h3>Bulk Create Users</h3>
        <p>Create multiple lecturer or student accounts at once by providing a list of user data.</p>
        <a href="create_users.php" class="button-secondary">Go to Create</a>
    </div>
    <!-- Add more admin feature cards here as the application grows -->
    <!-- <div class="dashboard-card-placeholder">
        <h3>User Management</h3>
        <p>Future: Edit or delete existing user accounts.</p>
    </div>
    <div class="dashboard-card-placeholder">
        <h3>System Settings</h3>
        <p>Future: Configure application-wide settings.</p>
    </div> -->
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>