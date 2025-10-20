<?php
// index.php (COMPLETE & FINAL - All sections restored)

require_once 'includes/header.php';
require_once 'includes/db_connect.php';

// --- Data fetching logic for quizzes and categories ---
$page_title = "All Quizzes";
$sql = "SELECT q.* FROM quizzes q JOIN questions qu ON q.quiz_id = qu.quiz_id GROUP BY q.quiz_id ORDER BY q.created_at DESC";
$params = [];
$types = "";

if (isset($_GET['category']) && is_numeric($_GET['category'])) {
    $category_id = $_GET['category'];
    $sql = "SELECT q.* FROM quizzes q JOIN questions qu ON q.quiz_id = qu.quiz_id WHERE q.category_id = ? GROUP BY q.quiz_id ORDER BY q.created_at DESC";
    $params[] = $category_id;
    $types .= "i";
    
    $cat_stmt = $conn->prepare("SELECT name FROM categories WHERE category_id = ?");
    $cat_stmt->bind_param("i", $category_id);
    $cat_stmt->execute();
    $cat_result = $cat_stmt->get_result()->fetch_assoc();
    $page_title = "Quizzes in: ". htmlspecialchars($cat_result['name']);
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$quizzes_result = $stmt->get_result();
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");
?>

<div class="home-container">
    
    <div class="hero-carousel">
        <div class="carousel-track">

            <?php if (isset($_SESSION['user_id'])): // Slides for LOGGED-IN STUDENTS ?>
                
                <div class="carousel-slide" style="background-image: url('https://placehold.co/1200x400/042A38/FFFFFF?text=Welcome!');">
                    <div class="slide-content">
                        <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
                        <p>Ready for your next challenge? Pick a quiz or see your progress.</p>
                        <div class="form-actions">
                            <a href="#quiz-display-section" class="btn">Take a New Quiz</a>
                            <a href="profile.php" class="btn-secondary">View My Profile</a>
                        </div>
                    </div>
                </div>
                <div class="carousel-slide" style="background-image: url('https://placehold.co/1200x400/0077b6/FFFFFF?text=New+Quiz!');">
                    <div class="slide-content">
                        <h2>New Quizzes Added!</h2>
                        <p>Challenge yourself with our latest quizzes added by top faculty.</p>
                    </div>
                </div>
                <div class="carousel-slide" style="background-image: url('https://placehold.co/1200x400/a0522d/FFFFFF?text=Leaderboard');">
                    <div class="slide-content">
                        <h2>How Do You Rank?</h2>
                        <p>Check your position on the global leaderboard and aim for the top!</p>
                        <a href="leaderboard.php" class="btn">View the Leaderboard</a>
                    </div>
                </div>

            <?php else: // Slides for GUESTS ?>

                <div class="carousel-slide" style="background-image: url('https://images.pexels.com/photos/1103970/pexels-photo-1103970.jpeg');">
                    <div class="slide-content">
                        <h1>Crack the <span class="hero-code">CODE</span>. Take the <span class="hero-quiz">QUIZ</span>.</h1>
                        <p>The ultimate training ground for your IT entrance exams.</p>
                        <div class="search-container-home">
                            <form action="search.php" method="GET">
                                <input type="text" name="query" placeholder="What would you like to learn today?">
                                <button type="submit">🔍</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="carousel-slide" style="background-image: url('https://images.pexels.com/photos/238118/pexels-photo-238118.jpeg');">
                    <div class="slide-content">
                        <h2>Join the Community & Start Learning!</h2>
                        <p>Create an account to track your progress and climb the leaderboard.</p>
                        <div class="form-actions">
                            <a href="login.php" class="btn">Login Now</a>
                            <a href="signup.php" class="btn-secondary">Create an Account</a>
                        </div>
                    </div>
                </div>

            <?php endif; ?>

        </div>
        <div class="carousel-nav"></div>
    </div>

    <div class="topic-browser">
        <h2>Explore From Topics</h2>
        <div class="topic-bubbles">
            <a href="index.php" class="topic-bubble">All Topics</a>
            <?php while($category = $categories_result->fetch_assoc()): ?>
                <a href="index.php?category=<?php echo $category['category_id']; ?>" class="topic-bubble">
                    <?php echo htmlspecialchars($category['name']); ?>
                </a>
            <?php endwhile; ?>
        </div>
    </div>

    <div id="quiz-display-section" class="quiz-display-section">
        <h2><?php echo $page_title; ?></h2>
        <div class="quiz-grid">
            <?php mysqli_data_seek($quizzes_result, 0); while ($quiz = $quizzes_result->fetch_assoc()): ?>
                <div class="quiz-card">
                    <img src="<?php echo htmlspecialchars($quiz['image_url'] ?: 'https://placehold.co/600x400/042A38/FFFFFF?text=CodeQuiz'); ?>" alt="<?php echo htmlspecialchars($quiz['title']); ?>" class="quiz-image">
                    <div class="quiz-content">
                        <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                        <div class="quiz-meta">
                            <span><strong>Difficulty:</strong> <?php echo htmlspecialchars($quiz['difficulty']); ?></span>
                            <span><strong>Time:</strong> <?php echo htmlspecialchars($quiz['time_limit_minutes']); ?> mins</span>
                        </div>
                        <a href="take_quiz.php?id=<?php echo $quiz['quiz_id']; ?>" class="btn take-quiz-btn" data-quiz-id="<?php echo $quiz['quiz_id']; ?>">Take Quiz</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<div id="login-modal" class="modal">
    <div class="modal-content">
        <span class="modal-close-btn">&times;</span>
        <h2>Login Required</h2>
        <p>You need to be logged in to start a quiz.</p>
        <a href="login.php" class="btn">Login Now</a>
        <div class="form-link">
            <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
        </div>
    </div>
</div>

<?php
$conn->close();
require_once 'includes/footer.php';
?>