<?php
// faculty/view_results.php (CORRECTED for Admin Access)

require_once '../includes/header.php';

// UPDATED SECURITY: Allow faculty OR admins
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['faculty', 'admin'])) {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}
$quiz_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Fetch quiz title
$sql_quiz = "SELECT title, created_by FROM quizzes WHERE quiz_id = ?";
$stmt_quiz = $conn->prepare($sql_quiz);
$stmt_quiz->bind_param("i", $quiz_id);
$stmt_quiz->execute();
$result_quiz = $stmt_quiz->get_result();
if ($result_quiz->num_rows === 0) {
    header("Location: dashboard.php"); // Quiz doesn't exist
    exit();
}
$quiz = $result_quiz->fetch_assoc();
$quiz_title = $quiz['title'];

// --- FIXED OWNERSHIP CHECK ---
// Only check for ownership if the user is a faculty member. Admins can view any quiz.
if ($user_role === 'faculty' && $quiz['created_by'] != $user_id) {
    header("Location: dashboard.php?error=access_denied");
    exit();
}

// (The rest of the file's logic for fetching scores and stats is unchanged)
$sql_scores = "SELECT u.name, s.score_achieved, s.total_questions, s.time_taken_seconds, s.submitted_at FROM scores s JOIN users u ON s.user_id = u.id WHERE s.quiz_id = ? ORDER BY s.score_achieved DESC, s.time_taken_seconds ASC";
$stmt_scores = $conn->prepare($sql_scores);
$stmt_scores->bind_param("i", $quiz_id);
$stmt_scores->execute();
$result_scores = $stmt_scores->get_result();
$attempts = $result_scores->fetch_all(MYSQLI_ASSOC);

$total_attempts = count($attempts);
$average_score = 0;
if ($total_attempts > 0) {
    $total_score_sum = 0;
    foreach ($attempts as $attempt) {
        $total_score_sum += $attempt['score_achieved'];
    }
    $average_score = round($total_score_sum / $total_attempts, 2);
}
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Quiz Analytics</h1>
        <h2>Results for: <?php echo htmlspecialchars($quiz_title); ?></h2>
        <a href="dashboard.php">&larr; Back to Dashboard</a>
    </div>
    <div class="stats-grid">
        <div class="stat-card"><h3>Total Attempts</h3><p><?php echo $total_attempts; ?></p></div>
        <div class="stat-card"><h3>Average Score</h3><p><?php echo $average_score; ?></p></div>
    </div>
    <div class="table-container">
        <h3>Individual Results</h3>
        <table>
            <thead><tr><th>Student Name</th><th>Score</th><th>Time Taken</th><th>Date Submitted</th></tr></thead>
            <tbody>
                <?php if ($total_attempts > 0) : ?>
                    <?php foreach ($attempts as $attempt) : ?>
                        <tr>
                            <td><?php echo htmlspecialchars($attempt['name']); ?></td>
                            <td><?php echo $attempt['score_achieved']; ?> / <?php echo $attempt['total_questions']; ?></td>
                            <td><?php echo floor($attempt['time_taken_seconds'] / 60); ?>m <?php echo $attempt['time_taken_seconds'] % 60; ?>s</td>
                            <td><?php echo date("d M Y, h:i A", strtotime($attempt['submitted_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="4">No students have attempted this quiz yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$conn->close();
require_once '../includes/footer.php';
?>