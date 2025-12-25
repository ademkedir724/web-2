<?php
// public/index.php
// The main landing page for the application.

// The header file starts the session.
require_once __DIR__ . '/../includes/header.php';
?>

<div class="homepage-container">
    <h1>Welcome to the Attendance Management System</h1>
    <p class="lead">A simple, efficient, and reliable system for tracking student attendance in a university setting.</p>
    <hr>

    <?php if (isset($_SESSION['user_id'])): ?>
        
        <p>You are already logged in, <?php echo htmlspecialchars($_SESSION['full_name']); ?>.</p>
        <?php if ($_SESSION['role'] === 'lecturer'): ?>
            <a href="/lecturer/dashboard.php" class="button-primary">Go to Your Dashboard</a>
        <?php elseif ($_SESSION['role'] === 'student'): ?>
            <a href="/student/dashboard.php" class="button-primary">Go to Your Dashboard</a>
        <?php endif; ?>

    <?php else: ?>

        <p>Please log in to access your dashboard and manage attendance.</p>
        <a href="/login.php" class="button-primary">Proceed to Login</a>

    <?php endif; ?>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
