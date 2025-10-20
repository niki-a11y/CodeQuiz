<?php
// profile.php (COMPLETE AND FINAL)

require_once 'includes/header.php';

// Security Guard: Ensure only logged-in students can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once 'includes/db_connect.php';

$student_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// --- HANDLE PASSWORD CHANGE FORM SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $hashed_password = $user['password'];

    if (password_verify($current_password, $hashed_password)) {
        if ($new_password === $confirm_password) {
            $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $new_hashed_password, $student_id);
            if ($update_stmt->execute()) {
                $success_message = "Your password has been updated successfully!";
            } else {
                $error_message = "Failed to update password. Please try again.";
            }
        } else {
            $error_message = "New passwords do not match.";
        }
    } else {
        $error_message = "Incorrect current password.";
    }
}

// Fetch the user's profile details for display
$stmt_user = $conn->prepare("SELECT name, email, user_identifier, department FROM users WHERE id = ?");
$stmt_user->bind_param("i", $student_id);
$stmt_user->execute();
$user_details = $stmt_user->get_result()->fetch_assoc();

// Fetch all past scores for the logged-in student
$stmt_scores = $conn->prepare("SELECT s.score_id, s.score_achieved, s.total_questions, s.time_taken_seconds, s.submitted_at, q.title AS quiz_title FROM scores s JOIN quizzes q ON s.quiz_id = q.quiz_id WHERE s.user_id = ? ORDER BY s.submitted_at DESC");
$stmt_scores->bind_param("i", $student_id);
$stmt_scores->execute();
$scores_result = $stmt_scores->get_result();
?>

<div class="dashboard-container">
    <h1>My Profile</h1>
    <a href="<?php echo BASE_URL; ?>index.php" class="back-link">Back</a>

    <div class="card">
        <h2>My Details</h2>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($user_details['name']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($user_details['email']); ?></p>
        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($user_details['user_identifier']); ?></p>
        <p><strong>Department:</strong> <?php echo htmlspecialchars($user_details['department']); ?></p>
    </div>

    <div class="table-container">
        <h2>My Quiz History</h2>
        <table>
            <thead>
                <tr>
                    <th>Quiz Title</th>
                    <th>Score</th>
                    <th>Time Taken</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($scores_result && $scores_result->num_rows > 0) : ?>
                    <?php while ($score = $scores_result->fetch_assoc()) : ?>
                        <tr>
                            <td><?php echo htmlspecialchars($score['quiz_title']); ?></td>
                            <td><?php echo $score['score_achieved']; ?> / <?php echo $score['total_questions']; ?></td>
                            <td><?php echo floor($score['time_taken_seconds'] / 60); ?>m <?php echo $score['time_taken_seconds'] % 60; ?>s</td>
                            <td><?php echo date("d M Y, h:i A", strtotime($score['submitted_at'])); ?></td>
                            <td><a href="results.php?attempt_id=<?php echo $score['score_id']; ?>" class="btn-sm">Review</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else : ?>
                    <tr><td colspan="5">You have not attempted any quizzes yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="card">
        <h2>Change Password</h2>
        <form action="profile.php" method="POST" class="profile-form">
            <?php if ($success_message): ?><div class="success-message"><?php echo $success_message; ?></div><?php endif; ?>
            <?php if ($error_message): ?><div class="error-message"><?php echo $error_message; ?></div><?php endif; ?>
            
            <div class="form-group">
                <label for="current_password">Current Password:</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <div class="form-group">
                <label for="new_password">New Password:</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" name="change_password" class="btn">Update Password</button>
        </form>
    </div>
</div>

<?php
$conn->close();
require_once 'includes/footer.php';
?>