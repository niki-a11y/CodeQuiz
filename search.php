<?php
// search.php (COMPLETE AND FINAL)

require_once 'includes/header.php';
require_once 'includes/db_connect.php';

// Get the search term from the URL
$search_term = isset($_GET['query']) ? trim($_GET['query']) : '';

?>

<div class="dashboard-container">
    <div class="search-results-header">
        <h1>Search Results</h1>
        <a href="<?php echo BASE_URL; ?>index.php" class="back-link">Back</a>
        <?php if (!empty($search_term)): ?>
            <p>Showing quizzes matching: <strong>"<?php echo htmlspecialchars($search_term); ?>"</strong></p>
        <?php else: ?>
            <p>Please enter a term in the search bar to find quizzes.</p>
        <?php endif; ?>
    </div>

    <div class="quiz-grid">
        <?php
        if (!empty($search_term)) {
            $sql = "SELECT q.* FROM quizzes q 
                    JOIN questions qu ON q.quiz_id = qu.quiz_id 
                    WHERE q.title LIKE ? 
                    GROUP BY q.quiz_id 
                    ORDER BY q.created_at DESC";
            
            $stmt = $conn->prepare($sql);
            $like_term = "%{$search_term}%";
            $stmt->bind_param("s", $like_term);
            $stmt->execute();
            $quizzes = $stmt->get_result();

            if ($quizzes->num_rows > 0) {
                while ($quiz = $quizzes->fetch_assoc()) {
                    echo '<div class="quiz-card">';
                    echo '<img src="'.htmlspecialchars($quiz['image_url'] ?: 'https://placehold.co/600x400/042A38/FFFFFF?text=CodeQuiz').'" alt="'.htmlspecialchars($quiz['title']).'" class="quiz-image">';
                    echo '<div class="quiz-content">';
                    echo '<h3>'.htmlspecialchars($quiz['title']).'</h3>';
                    echo '<div class="quiz-meta">';
                    echo '<span><strong>Difficulty:</strong> '.htmlspecialchars($quiz['difficulty']).'</span>';
                    echo '<span><strong>Time:</strong> '.htmlspecialchars($quiz['time_limit_minutes']).' mins</span>';
                    echo '</div>';
                    echo '<a href="take_quiz.php?id='.$quiz['quiz_id'].'" class="btn take-quiz-btn" data-quiz-id="'.$quiz['quiz_id'].'">Take Quiz</a>';
                    echo '</div></div>';
                }
            } else {
                echo "<p>No quizzes found matching your search. Try another term!</p>";
            }
        }
        ?>
    </div>
</div>

<?php
$conn->close();
require_once 'includes/footer.php';
?>