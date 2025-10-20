<?php
// admin/manage_quizzes.php (CORRECTED)

require_once '../includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

// --- Logic to handle success messages ---
$message = '';
if (isset($_GET['message'])) {
    if ($_GET['message'] === 'quiz_updated') {
        $message = 'Success! Quiz details have been updated.';
    } elseif ($_GET['message'] === 'quiz_deleted') {
        $message = 'Success! The quiz has been deleted.';
    }
}

$sql = "SELECT q.quiz_id, q.title, q.difficulty, u.name AS created_by FROM quizzes q JOIN users u ON q.created_by = u.id ORDER BY q.created_at DESC";
$result = $conn->query($sql);
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Manage All Quizzes</h1>
        <a href="dashboard.php" class="back-link">&larr; Back to Dashboard</a>
        <p>View, edit, and manage all quizzes on the system.</p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert-message alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Created By</th>
                    <th>Difficulty</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0) : ?>
                    <?php while ($quiz = $result->fetch_assoc()) : ?>
                        <tr>
                            <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                            <td><?php echo htmlspecialchars($quiz['created_by']); ?></td>
                            <td><?php echo htmlspecialchars($quiz['difficulty']); ?></td>
                            <td class="action-links">
                                <a href="../faculty/edit_quiz.php?id=<?php echo $quiz['quiz_id']; ?>">Edit Quiz</a>
                                <a href="../faculty/view_results.php?id=<?php echo $quiz['quiz_id']; ?>">View Results</a>
                                <a href="../faculty/delete_quiz.php?id=<?php echo $quiz['quiz_id']; ?>" class="link-danger" onclick="return confirm('Are you sure you want to delete this quiz?');">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="4">No quizzes found on the system.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$conn->close();
require_once '../includes/footer.php';
?>