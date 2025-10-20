<?php
// faculty/edit_quiz.php (Corrected Back Link)

require_once '../includes/header.php';

// 1. Main Security Guard
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['faculty', 'admin'])) {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

// 2. Validate the Quiz ID from the URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}
$quiz_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// --- FORM SUBMISSION LOGIC ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Logic for updating quiz details
    if (isset($_POST['update_quiz_details'])) {
        $title = $_POST['title']; $description = $_POST['description']; $category_id = $_POST['category_id']; $image_url = $_POST['image_url']; $difficulty = $_POST['difficulty']; $time_limit = $_POST['time_limit'];
        if ($user_role == 'admin') {
            $stmt_update = $conn->prepare("UPDATE quizzes SET title=?, description=?, category_id=?, image_url=?, difficulty=?, time_limit_minutes=? WHERE quiz_id = ?");
            $stmt_update->bind_param("ssisssi", $title, $description, $category_id, $image_url, $difficulty, $time_limit, $quiz_id);
        } else {
            $stmt_update = $conn->prepare("UPDATE quizzes SET title=?, description=?, category_id=?, image_url=?, difficulty=?, time_limit_minutes=? WHERE quiz_id = ? AND created_by = ?");
            $stmt_update->bind_param("ssisssii", $title, $description, $category_id, $image_url, $difficulty, $time_limit, $quiz_id, $user_id);
        }
        $stmt_update->execute();
        if ($user_role === 'admin') {
            header("Location: ../admin/manage_quizzes.php?message=quiz_updated");
        } else {
            header("Location: dashboard.php?message=quiz_updated");
        }
        exit();
    }
    // Logic for adding a question
    if (isset($_POST['add_question'])) {
        $question_text = $_POST['question_text']; $difficulty = $_POST['difficulty']; $options = $_POST['options']; $correct_option = $_POST['correct_option'];
        $conn->begin_transaction();
        try {
            $stmt_question = $conn->prepare("INSERT INTO questions (quiz_id, question_text, difficulty) VALUES (?, ?, ?)");
            $stmt_question->bind_param("iss", $quiz_id, $question_text, $difficulty);
            $stmt_question->execute();
            $question_id = $conn->insert_id;
            $stmt_option = $conn->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
            foreach ($options as $index => $option_text) {
                $is_correct = ($index == $correct_option) ? 1 : 0;
                $stmt_option->bind_param("isi", $question_id, $option_text, $is_correct);
                $stmt_option->execute();
            }
            $conn->commit();
        } catch (Exception $e) { $conn->rollback(); }
    }
    // Logic for deleting a question
    if (isset($_POST['delete_question'])) {
        $question_id_to_delete = $_POST['question_id_to_delete'];
        $stmt_delete = $conn->prepare("DELETE FROM questions WHERE question_id = ? AND quiz_id = ?");
        $stmt_delete->bind_param("ii", $question_id_to_delete, $quiz_id);
        $stmt_delete->execute();
    }
}

// --- FETCH DATA FOR THE PAGE ---
$stmt_quiz = $conn->prepare("SELECT * FROM quizzes WHERE quiz_id = ?");
$stmt_quiz->bind_param("i", $quiz_id);
$stmt_quiz->execute();
$quiz_result = $stmt_quiz->get_result();
if ($quiz_result->num_rows === 0) { header("Location: dashboard.php?error=not_found"); exit(); }
$quiz = $quiz_result->fetch_assoc();

if ($user_role === 'faculty' && $quiz['created_by'] != $user_id) { header("Location: dashboard.php?error=access_denied"); exit(); }

$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");

$questions = [];
$sql_fetch_questions = "SELECT q.question_id, q.question_text, q.difficulty, o.option_id, o.option_text, o.is_correct FROM questions q LEFT JOIN options o ON q.question_id = o.question_id WHERE q.quiz_id = ? ORDER BY q.question_id, o.option_id";
$stmt_fetch_questions = $conn->prepare($sql_fetch_questions);
$stmt_fetch_questions->bind_param("i", $quiz_id);
$stmt_fetch_questions->execute();
$result_fetch_questions = $stmt_fetch_questions->get_result();
while ($row = $result_fetch_questions->fetch_assoc()) {
    $qid = $row['question_id'];
    if (!isset($questions[$qid])) {
        $questions[$qid] = [
            'text' => $row['question_text'],
            'difficulty' => $row['difficulty'],
            'options' => []
        ];
    }
    if ($row['option_id']) {
        $questions[$qid]['options'][] = [
            'id' => $row['option_id'],
            'text' => $row['option_text'],
            'is_correct' => $row['is_correct']
        ];
    }
}
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Editing Quiz: <?php echo htmlspecialchars($quiz['title']); ?></h1>
        <a href="<?php echo $user_role === 'admin' ? '../admin/manage_quizzes.php' : 'dashboard.php'; ?>" class="back-link">&larr; Back to Dashboard</a>
    </div>

    <div class="card">
        <h3>Question Manager</h3>
        <?php if (empty($questions)): ?>
            <p>No questions have been added to this quiz yet.</p>
        <?php else: ?>
            <div class="question-list">
                <?php foreach ($questions as $id => $question): ?>
                    <div class="question-item">
                        <div class="question-text"><strong>Q: <?php echo htmlspecialchars($question['text']); ?></strong> (Difficulty: <?php echo htmlspecialchars($question['difficulty']); ?>)</div>
                        <ul class="option-list">
                            <?php foreach ($question['options'] as $option): ?>
                                <li class="<?php echo $option['is_correct'] ? 'correct-option' : ''; ?>"><?php echo htmlspecialchars($option['text']); ?><?php if ($option['is_correct']) echo ' (Correct)'; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <form method="POST" action="edit_quiz.php?id=<?php echo $quiz_id; ?>" onsubmit="return confirm('Are you sure you want to delete this question?');"><input type="hidden" name="question_id_to_delete" value="<?php echo $id; ?>"><button type="submit" name="delete_question" class="btn-danger-sm">Delete Question</button></form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <h3 style="margin-top: 2rem;">Add a New Question</h3>
        <form method="POST" action="edit_quiz.php?id=<?php echo $quiz_id; ?>" class="add-question-form">
            <div class="form-group"><label for="question_text">Question Text:</label><textarea id="question_text" name="question_text" rows="3" required></textarea></div>
            <div class="form-group"><label for="difficulty_q">Difficulty:</label><select id="difficulty_q" name="difficulty"><option value="Easy">Easy</option><option value="Medium" selected>Medium</option><option value="Hard">Hard</option></select></div>
            <div class="form-group"><label>Options (Mark the correct one):</label><?php for ($i = 0; $i < 4; $i++): ?><div class="option-input"><input type="radio" name="correct_option" value="<?php echo $i; ?>" <?php echo $i == 0 ? 'checked' : ''; ?> required><input type="text" name="options[]" placeholder="Option <?php echo $i + 1; ?>" required></div><?php endfor; ?></div>
            <button type="submit" name="add_question" class="btn">Add Question</button>
        </form>
    </div>

    <div class="card">
        <h3>Quiz Details</h3>
        <form method="POST" action="edit_quiz.php?id=<?php echo $quiz_id; ?>">
            <div class="form-group"><label for="title">Quiz Title:</label><input type="text" id="title" name="title" value="<?php echo htmlspecialchars($quiz['title']); ?>" required></div>
            <div class="form-group"><label for="description">Description:</label><textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($quiz['description']); ?></textarea></div>
            <div class="form-group"><label for="category_id">Category:</label><select id="category_id" name="category_id" required><?php mysqli_data_seek($categories_result, 0); while($category = $categories_result->fetch_assoc()): ?><option value="<?php echo $category['category_id']; ?>" <?php if($quiz['category_id'] == $category['category_id']) echo 'selected'; ?>><?php echo htmlspecialchars($category['name']); ?></option><?php endwhile; ?></select></div>
            <div class="form-group"><label for="image_url">Image URL:</label><input type="text" id="image_url" name="image_url" value="<?php echo htmlspecialchars($quiz['image_url']); ?>"></div>
            <div class="form-group"><label for="difficulty">Difficulty:</label><select id="difficulty" name="difficulty" required><option value="Easy" <?php if($quiz['difficulty'] == 'Easy') echo 'selected'; ?>>Easy</option><option value="Medium" <?php if($quiz['difficulty'] == 'Medium') echo 'selected'; ?>>Medium</option><option value="Hard" <?php if($quiz['difficulty'] == 'Hard') echo 'selected'; ?>>Hard</option></select></div>
            <div class="form-group"><label for="time_limit">Time Limit (minutes):</label><input type="number" id="time_limit" name="time_limit" value="<?php echo htmlspecialchars($quiz['time_limit_minutes']); ?>" required></div>
            <button type="submit" name="update_quiz_details" class="btn">Save Quiz Details</button>
        </form>
    </div>
</div>

<?php
$conn->close();
require_once '../includes/footer.php';
?>