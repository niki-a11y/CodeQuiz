<?php
// take_quiz.php (UPDATED to ignore empty attempts)

require_once 'includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once 'includes/db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}
$quiz_id = $_GET['id'];
$student_id = $_SESSION['user_id'];

// --- A. HANDLE FORM SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $submitted_answers = $_POST['answers'] ?? [];
    $time_taken = $_POST['time_taken'];

    // --- NEW: Check if any answers were actually submitted ---
    if (empty($submitted_answers)) {
        // If no answers, redirect back to the homepage with a message and do not save the score.
        header("Location: " . BASE_URL . "index.php?message=empty_quiz");
        exit();
    }
    
    // If we reach this point, it means at least one answer was submitted.
    // Proceed with scoring...

    $correct_answers_sql = "SELECT q.question_id, o.option_id FROM questions q JOIN options o ON q.question_id = o.question_id WHERE q.quiz_id = ? AND o.is_correct = 1";
    $stmt_correct = $conn->prepare($correct_answers_sql);
    $stmt_correct->bind_param("i", $quiz_id);
    $stmt_correct->execute();
    $result_correct = $stmt_correct->get_result();
    
    $correct_options = [];
    while ($row = $result_correct->fetch_assoc()) {
        $correct_options[$row['question_id']] = $row['option_id'];
    }
    
    $score = 0;
    foreach ($submitted_answers as $question_id => $submitted_option_id) {
        if (isset($correct_options[$question_id]) && $correct_options[$question_id] == $submitted_option_id) {
            $score++;
        }
    }
    
    $total_questions = count($correct_options);
    
    $insert_score_sql = "INSERT INTO scores (user_id, quiz_id, score_achieved, total_questions, time_taken_seconds) VALUES (?, ?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($insert_score_sql);
    $stmt_insert->bind_param("iiiii", $student_id, $quiz_id, $score, $total_questions, $time_taken);
    $stmt_insert->execute();
    $score_id = $conn->insert_id;

    $insert_answer_sql = "INSERT INTO student_answers (score_id, question_id, selected_option_id) VALUES (?, ?, ?)";
    $stmt_answer = $conn->prepare($insert_answer_sql);
    foreach ($submitted_answers as $question_id => $selected_option_id) {
        $stmt_answer->bind_param("iii", $score_id, $question_id, $selected_option_id);
        $stmt_answer->execute();
    }
    
    header("Location: " . BASE_URL . "results.php?attempt_id=" . $score_id);
    exit();
}

// --- B. DISPLAY THE QUIZ ---
$quiz_sql = "SELECT title, time_limit_minutes FROM quizzes WHERE quiz_id = ?";
$stmt = $conn->prepare($quiz_sql);
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header("Location: index.php");
    exit();
}
$quiz = $result->fetch_assoc();
$quiz_title = $quiz['title'];
$time_limit_minutes = $quiz['time_limit_minutes'];

$questions_sql = "SELECT q.question_id, q.question_text, o.option_id, o.option_text 
                  FROM questions q JOIN options o ON q.question_id = o.question_id 
                  WHERE q.quiz_id = ? ORDER BY q.question_id, o.option_id";
$stmt_q = $conn->prepare($questions_sql);
$stmt_q->bind_param("i", $quiz_id);
$stmt_q->execute();
$result_q = $stmt_q->get_result();
$questions = [];
while ($row = $result_q->fetch_assoc()) {
    $qid = $row['question_id'];
    if (!isset($questions[$qid])) {
        $questions[$qid] = ['text' => $row['question_text'], 'options' => []];
    }
    $questions[$qid]['options'][] = ['id' => $row['option_id'], 'text' => $row['option_text']];
}
?>

<div class="quiz-container">
    <div class="quiz-header">
        <h1><?php echo htmlspecialchars($quiz_title); ?></h1>
        <div id="timer" class="timer">Time Left: <?php echo $time_limit_minutes; ?>:00</div>
    </div>
    
    <form id="quiz-form" method="POST" action="take_quiz.php?id=<?php echo $quiz_id; ?>">
        <input type="hidden" name="time_taken" id="time_taken" value="0">
        
        <?php foreach ($questions as $question_id => $question): ?>
            <div class="card question-block">
                <h3><?php echo htmlspecialchars($question['text']); ?></h3>
                <div class="options-block">
                    <?php foreach ($question['options'] as $option): ?>
                        <div class="option">
                            <input type="radio" name="answers[<?php echo $question_id; ?>]" id="option_<?php echo $option['id']; ?>" value="<?php echo $option['id']; ?>" required>
                            <label for="option_<?php echo $option['id']; ?>"><?php echo htmlspecialchars($option['text']); ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="form-actions">
            <a href="<?php echo BASE_URL; ?>index.php" class="btn-danger" onclick="return confirm('Are you sure you want to cancel? Your progress will be lost.');">Cancel</a>
            <button type="submit" class="btn">Submit Quiz</button>
        </div>
    </form>
</div>

<script>
    const quizForm = document.getElementById('quiz-form');
    const timerDisplay = document.getElementById('timer');
    const timeTakenInput = document.getElementById('time_taken');
    let timeLeft = <?php echo $time_limit_minutes; ?> * 60;
    const startTime = new Date().getTime();
    let formSubmitted = false;

    const timerInterval = setInterval(() => {
        timeLeft--;
        let minutes = Math.floor(timeLeft / 60);
        let seconds = timeLeft % 60;
        seconds = seconds < 10 ? '0' + seconds : seconds;
        timerDisplay.textContent = `Time Left: ${minutes}:${seconds}`;
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            alert("Time's up! Submitting your answers...");
            submitQuiz();
        }
    }, 1000);

    function submitQuiz() {
        formSubmitted = true;
        const endTime = new Date().getTime();
        const finalTimeTaken = Math.round((endTime - startTime) / 1000);
        timeTakenInput.value = finalTimeTaken;
        quizForm.submit();
    }

    quizForm.addEventListener('submit', function(event) {
        event.preventDefault();
        clearInterval(timerInterval);
        submitQuiz();
    });
</script>

<script>
    window.addEventListener('beforeunload', function (e) {
        if (formSubmitted) {
            return undefined;
        }
        e.preventDefault();
        e.returnValue = '';
    });
</script>

<?php
$conn->close();
require_once 'includes/footer.php';
?>