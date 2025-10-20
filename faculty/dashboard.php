<?php
// faculty/dashboard.php (CORRECTED)

require_once '../includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

// --- Logic to handle success messages ---
$message = '';
if (isset($_GET['message'])) {
    if ($_GET['message'] === 'quiz_created') {
        $message = 'Success! Your new quiz has been created. You can now add questions to it.';
    } elseif ($_GET['message'] === 'quiz_updated') {
        $message = 'Success! Your quiz details have been updated.';
    } elseif ($_GET['message'] === 'quiz_deleted') {
        $message = 'Success! Your quiz has been deleted.';
    }
}

$faculty_id = $_SESSION['user_id'];
$faculty_name = $_SESSION['name'];

$sql = "SELECT quiz_id, title, difficulty, time_limit_minutes FROM quizzes WHERE created_by = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $faculty_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Faculty Dashboard</h1>
        <p>Welcome, <?php echo htmlspecialchars($faculty_name); ?>! Manage your quizzes from here.</p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert-message alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="dashboard-actions">
        <a href="add_quiz.php" class="btn">Create New Quiz</a>
    </div>

    <h2>Your Quizzes</h2>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Difficulty</th>
                    <th>Time Limit</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0) : ?>
                    <?php while ($quiz = $result->fetch_assoc()) : ?>
                        <tr>
                            <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                            <td><?php echo htmlspecialchars($quiz['difficulty']); ?></td>
                            <td><?php echo htmlspecialchars($quiz['time_limit_minutes']); ?> mins</td>
                            <td class="action-links">
                                <a href="edit_quiz.php?id=<?php echo $quiz['quiz_id']; ?>">Edit Quiz</a>
                                <a href="view_results.php?id=<?php echo $quiz['quiz_id']; ?>">View Results</a>
                                <a href="delete_quiz.php?id=<?php echo $quiz['quiz_id']; ?>" class="link-danger" onclick="return confirm('Are you sure you want to delete this quiz?');">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="4">You have not created any quizzes yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$stmt->close();
$conn->close();
require_once '../includes/footer.php';
?>