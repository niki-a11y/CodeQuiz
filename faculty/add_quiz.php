<?php
// faculty/add_quiz.php (UPDATED)

require_once '../includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

// Fetch categories for the dropdown menu
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category_id = $_POST['category_id']; // New field
    $image_url = $_POST['image_url'];     // New field
    $difficulty = $_POST['difficulty'];
    $time_limit = $_POST['time_limit'];
    $faculty_id = $_SESSION['user_id'];

    $sql = "INSERT INTO quizzes (title, description, category_id, image_url, difficulty, time_limit_minutes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    // The types are now "ssisssi"
    $stmt->bind_param("ssisssi", $title, $description, $category_id, $image_url, $difficulty, $time_limit, $faculty_id);

    if ($stmt->execute()) {
        header("Location: dashboard.php?message=quiz_created");
        exit();
    } else {
        $error_message = "Error creating quiz.";
    }
}
?>

<div class="form-container">
    <form action="add_quiz.php" method="POST">
        <h2>Create a New Quiz</h2>
        <!-- ... error message display ... -->

        <div class="form-group">
            <label for="title">Quiz Title:</label>
            <input type="text" id="title" name="title" required>
        </div>
        <div class="form-group">
            <label for="description">Description:</label>
            <textarea id="description" name="description" rows="3"></textarea>
        </div>
        <div class="form-group">
            <label for="category_id">Category:</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Select a Category --</option>
                <?php while($category = $categories_result->fetch_assoc()): ?>
                    <option value="<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="image_url">Image URL (Optional):</label>
            <input type="text" id="image_url" name="image_url" placeholder="https://example.com/image.jpg">
        </div>
        <div class="form-group">
            <label for="difficulty">Difficulty:</label>
            <select id="difficulty" name="difficulty" required>
                <option value="Easy">Easy</option>
                <option value="Medium">Medium</option>
                <option value="Hard">Hard</option>
            </select>
        </div>
        <div class="form-group">
            <label for="time_limit">Time Limit (in minutes):</label>
            <input type="number" id="time_limit" name="time_limit" min="1" required>
        </div>
        
        <button type="submit" class="btn">Create Quiz</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>