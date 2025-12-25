<?php
// public/index.php
// The main landing page for the application.

require_once __DIR__ . '/../includes/header.php';
?>

<div class="homepage-container">
    <div class="hero-section">
        <h1>Welcome to the Attendance Management System</h1>
        <p class="lead">A modern, reliable, and easy-to-use platform for managing academic attendance. Focus on teaching, not on paperwork.</p>
        
        <?php if (isset($_SESSION['user_id'])): ?>
            <p>You are logged in, <?php echo htmlspecialchars($_SESSION['full_name']); ?>.</p>
            <?php 
                $dashboard_link = '/';
                if ($_SESSION['role'] === 'admin') $dashboard_link = '/admin/dashboard.php';
                if ($_SESSION['role'] === 'lecturer') $dashboard_link = '/lecturer/dashboard.php';
                if ($_SESSION['role'] === 'student') $dashboard_link = '/student/dashboard.php';
            ?>
            <a href="<?php echo $dashboard_link; ?>" class="button-primary">Go to Your Dashboard</a>
        <?php else: ?>
            <a href="/login.php" class="button-primary">Login to Get Started</a>
        <?php endif; ?>
    </div>

    <hr class="section-divider">

    <div class="features-section">
        <h2>Key Features for a Seamless Experience</h2>
        <div class="features-grid">
            <div class="feature-card">
                <h3>For Lecturers & Admins</h3>
                <p>Easily create subjects, bulk-enroll students, and mark attendance in seconds. View comprehensive reports to track student engagement at a glance. Admins can manage all users from a central dashboard.</p>
            </div>
            <div class="feature-card">
                <h3>For Students</h3>
                <p>Never miss a beat. View your detailed attendance history for every subject, track your attendance percentage, and stay informed about your academic standing. Update your profile and password with ease.</p>
            </div>
            <div class="feature-card">
                <h3>Secure & Reliable</h3>
                <p>Built with modern security practices, including password hashing, SQL injection prevention, and role-based access control. Your data is protected, and the system is designed for reliability.</p>
            </div>
        </div>
    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>