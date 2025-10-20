<?php
// admin/dashboard.php

require_once '../includes/header.php';

// Security Guard: Kick out anyone who is not an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

// Fetch key metrics for the dashboard
// Total Users
$total_users = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
// Total Quizzes
$total_quizzes = $conn->query("SELECT COUNT(*) FROM quizzes")->fetch_row()[0];
// Total Quiz Attempts
$total_attempts = $conn->query("SELECT COUNT(*) FROM scores")->fetch_row()[0];

?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Admin Dashboard</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>! Manage the system from here.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Users</h3>
            <p><?php echo $total_users; ?></p>
        </div>
        <div class="stat-card">
            <h3>Total Quizzes</h3>
            <p><?php echo $total_quizzes; ?></p>
        </div>
        <div class="stat-card">
            <h3>Total Quiz Attempts</h3>
            <p><?php echo $total_attempts; ?></p>
        </div>
    </div>

    <div class="management-links">
        <h2>Management Tools</h2>
        <a href="manage_users.php" class="btn">Manage Users</a>
        <a href="manage_categories.php" class="btn">Manage Categories</a>
        <a href="manage_quizzes.php" class="btn">Manage All Quizzes</a>
    </div>
</div>

<?php
$conn->close();
require_once '../includes/footer.php';
?>