<?php
// leaderboard.php (FINAL - With dedicated Medal Column)

require_once 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once 'includes/db_connect.php';

// Smart Back Button Logic
$back_url = BASE_URL . 'index.php';
if ($_SESSION['role'] === 'faculty') {
    $back_url = BASE_URL . 'faculty/dashboard.php';
} elseif ($_SESSION['role'] === 'admin') {
    $back_url = BASE_URL . 'admin/dashboard.php';
}

// Fetch top scores
$sql = "SELECT u.name AS student_name, q.title AS quiz_title, s.score_achieved, s.total_questions, s.time_taken_seconds FROM scores s JOIN users u ON s.user_id = u.id JOIN quizzes q ON s.quiz_id = q.quiz_id ORDER BY s.score_achieved DESC, s.time_taken_seconds ASC LIMIT 20";
$result = $conn->query($sql);
?>

<div class="dashboard-container">
    <div class="dashboard-header" style="text-align: left;">
        <h1>Global Leaderboard</h1>
        <a href="<?php echo $back_url; ?>" class="back-link">Back</a>
        <p>Showing the top 20 scores across all quizzes.</p>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Rank</th>
                    <th class="medal-col-header"></th> 
                    <th>Student</th>
                    <th>Quiz</th>
                    <th>Score</th>
                    <th>Time Taken</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0) : ?>
                    <?php $rank = 1; ?>
                    <?php while ($row = $result->fetch_assoc()) : ?>
                        <?php
                            $rank_class = '';
                            $medal_icon = ''; // Use a simple variable for the icon

                            if ($rank === 1) {
                                $rank_class = 'rank-1';
                                $medal_icon = '🥇';
                            } elseif ($rank === 2) {
                                $rank_class = 'rank-2';
                                $medal_icon = '🥈';
                            } elseif ($rank === 3) {
                                $rank_class = 'rank-3';
                                $medal_icon = '🥉';
                            }
                        ?>
                        <tr class="<?php echo $rank_class; ?>">
                            <td><strong>#<?php echo $rank; ?></strong></td>
                            <td class="medal-col"><?php echo $medal_icon; ?></td> 
                            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['quiz_title']); ?></td>
                            <td><?php echo $row['score_achieved']; ?> / <?php echo $row['total_questions']; ?></td>
                            <td><?php echo floor($row['time_taken_seconds'] / 60); ?>m <?php echo $row['time_taken_seconds'] % 60; ?>s</td>
                        </tr>
                        <?php $rank++; ?>
                    <?php endwhile; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="6">No scores have been submitted yet. Be the first!</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$conn->close();
require_once 'includes/footer.php';
?>