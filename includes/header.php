<?php
// includes/header.php (CORRECTED)

require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CodeQuiz</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>

<header class="main-header">
    <div class="logo">
        <a href="<?php
            if (isset($_SESSION['user_id'])) {
                if ($_SESSION['role'] == 'admin') {
                    echo BASE_URL . 'admin/dashboard.php';
                } elseif ($_SESSION['role'] == 'faculty') {
                    echo BASE_URL . 'faculty/dashboard.php';
                } else {
                    echo BASE_URL . 'index.php';
                }
            } else {
                echo BASE_URL . 'index.php';
            }
        ?>"><span class="logo-code">Code</span><span class="logo-quiz">Quiz</span></a>
    </div>
    <nav class="main-nav">
        <ul>
            <?php if (isset($_SESSION['user_id'])) : ?>
                <?php if ($_SESSION['role'] == 'student'): ?>
                    <li><a href="<?php echo BASE_URL; ?>index.php">Take a Quiz</a></li>
                    <li><a href="<?php echo BASE_URL; ?>profile.php">My Profile</a></li>
                <?php elseif ($_SESSION['role'] == 'faculty'): ?>
                    <li><a href="<?php echo BASE_URL; ?>faculty/dashboard.php">Manage Quizzes</a></li>
                <?php elseif ($_SESSION['role'] == 'admin'): ?>
                    <li><a href="<?php echo BASE_URL; ?>admin/dashboard.php">Dashboard</a></li>
                <?php endif; ?>
                <li><a href="<?php echo BASE_URL; ?>leaderboard.php">Leaderboard</a></li>
                <li><a href="<?php echo BASE_URL; ?>logout.php" class="nav-link-logout">Logout</a></li>
            <?php else : ?>
                <li><a href="<?php echo BASE_URL; ?>login.php">Login</a></li>
                <li><a href="<?php echo BASE_URL; ?>signup.php">Sign Up</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<main class="container">