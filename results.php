<?php
// results.php (UPDATED)

require_once 'includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once 'includes/db_connect.php';

if (!isset($_GET['attempt_id']) || !is_numeric($_GET['attempt_id'])) {
    header("Location: home.php");
    exit();
}
$attempt_id = $_GET['attempt_id'];
$student_id = $_SESSION['user_id'];

// Security Check & Fetch score details
$sql = "SELECT 
            s.score_achieved, s.total_questions, s.time_taken_seconds, s.quiz_id,
            q.title AS quiz_title
        FROM scores s
        JOIN quizzes q ON s.quiz_id = q.quiz_id
        WHERE s.score_id = ? AND s.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $attempt_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header("Location: home.php");
    exit();
}
$score_details = $result->fetch_assoc();
$quiz_id = $score_details['quiz_id'];

// Fetch the full review data
$review_sql = "SELECT 
                   qu.question_id, qu.question_text,
                   o.option_id, o.option_text, o.is_correct,
                   sa.selected_option_id
               FROM questions qu
               JOIN options o ON qu.question_id = o.question_id
               LEFT JOIN student_answers sa ON qu.question_id = sa.question_id AND sa.score_id = ?
               WHERE qu.quiz_id = ?
               ORDER BY qu.question_id, o.option_id";

$stmt_review = $conn->prepare($review_sql);
$stmt_review->bind_param("ii", $attempt_id, $quiz_id);
$stmt_review->execute();
$result_review = $stmt_review->get_result();

$review_data = [];
while ($row = $result_review->fetch_assoc()) {
    $qid = $row['question_id'];
    if (!isset($review_data[$qid])) {
        $review_data[$qid] = [
            'text' => $row['question_text'],
            'user_answer' => $row['selected_option_id'],
            'options' => []
        ];
    }
    $review_data[$qid]['options'][] = [
        'id' => $row['option_id'],
        'text' => $row['option_text'],
        'is_correct' => $row['is_correct']
    ];
}
?>

<div class="dashboard-container">
    <h1>Quiz Results: <?php echo htmlspecialchars($score_details['quiz_title']); ?></h1>

    <div class="card results-summary">
        <h2>Your Score: <?php echo $score_details['score_achieved']; ?> / <?php echo $score_details['total_questions']; ?></h2>
        <p><strong>Time Taken:</strong> <?php echo floor($score_details['time_taken_seconds'] / 60); ?>m <?php echo $score_details['time_taken_seconds'] % 60; ?>s</p>
    </div>

    <h2>Review Your Answers</h2>

    <?php foreach ($review_data as $question): ?>
        <div class="card question-review-block">
            <h3><?php echo htmlspecialchars($question['text']); ?></h3>
            <div class="options-block">
                <?php foreach ($question['options'] as $option): 
                    // --- NEW LOGIC TO BUILD CSS CLASSES ---
                    $classes = 'option-review'; // Base class
                    $is_user_choice = ($option['id'] == $question['user_answer']);
                    $is_correct = ($option['is_correct']);

                    if ($is_correct) {
                        $classes .= ' is-correct'; // Always highlight the correct answer green
                    }
                    if ($is_user_choice) {
                        $classes .= ' is-user-choice'; // Add the "Your choice" indicator
                        if (!$is_correct) {
                            $classes .= ' is-wrong'; // If it's their choice AND it's wrong, add the red style
                        }
                    }
                ?>
                    <div class="<?php echo $classes; ?>">
                        <?php echo htmlspecialchars($option['text']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <a href="<?php echo BASE_URL; ?>home.php" class="btn">Back to Dashboard</a>
</div>

<?php
$conn->close();
require_once 'includes/footer.php';
?>