<?php
// faculty/delete_quiz.php (CORRECTED for Admin Access)

require_once '../includes/header.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['faculty', 'admin'])) {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

$quiz_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// --- FIXED DELETION LOGIC ---
// If the user is an admin, they can delete any quiz.
// If they are faculty, they can only delete quizzes they own.
if ($user_role === 'admin') {
    $sql = "DELETE FROM quizzes WHERE quiz_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $quiz_id);
} else {
    $sql = "DELETE FROM quizzes WHERE quiz_id = ? AND created_by = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $quiz_id, $user_id);
}

if ($stmt->execute() && $stmt->affected_rows > 0) {
    header("Location: ../admin/manage_quizzes.php?message=quiz_deleted");
} else {
    header("Location: ../admin/manage_quizzes.php?error=delete_failed");
}

$stmt->close();
$conn->close();
exit();
?>