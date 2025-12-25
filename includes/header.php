<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance System</title>
    <link rel="stylesheet" href="/public/css/main.css">
</head>
<body>
    <header>
        <nav>
            <a href="/">Home</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['role'] === 'lecturer'): ?>
                    <a href="/public/lecturer/dashboard.php">Lecturer Dashboard</a>
                    <a href="/public/lecturer/create_subject.php">Create Subject</a>
                <?php elseif ($_SESSION['role'] === 'student'): ?>
                    <a href="/public/student/dashboard.php">Student Dashboard</a>
                <?php endif; ?>
                <a href="/public/logout.php">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a>
            <?php else: ?>
                <a href="/public/login.php">Login</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
    <?php
    // Display session messages (e.g., success/error from previous actions)
    if (isset($_SESSION['message'])) {
        echo '<p style="color: green;">' . htmlspecialchars($_SESSION['message']) . '</p>';
        unset($_SESSION['message']);
    }
    if (isset($_SESSION['error'])) {
        echo '<p style="color: red;">' . htmlspecialchars($_SESSION['error']) . '</p>';
        unset($_SESSION['error']);
    }
    ?>
