<?php
// login.php (CORRECTED Redirect Logic)

require_once 'includes/config.php';
session_start();

// Check if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: " . BASE_URL . "admin/dashboard.php");
    } elseif ($_SESSION['role'] == 'faculty') {
        header("Location: " . BASE_URL . "faculty/dashboard.php");
    } else {
        // FIXED: Already logged-in students go to the main index page
        header("Location: " . BASE_URL . "index.php");
    }
    exit();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_once 'includes/db_connect.php';
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT id, name, email, password, role FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            // FIXED: Redirect logic after successful login
            if ($user['role'] == 'admin') {
                header("Location: " . BASE_URL . "admin/dashboard.php");
            } elseif ($user['role'] == 'faculty') {
                header("Location: " . BASE_URL . "faculty/dashboard.php");
            } else {
                // Students now go to index.php
                header("Location: " . BASE_URL . "index.php");
            }
            exit();
        } else {
            $error_message = "Invalid email or password.";
        }
    } else {
        $error_message = "Invalid email or password.";
    }
    $stmt->close();
    $conn->close();
}

require_once 'includes/header.php';
?>

<div class="form-container">
    <form action="<?php echo BASE_URL; ?>login.php" method="POST">
        <h2>Login to Your Account</h2>
        <?php if (!empty($error_message)): ?><div class="error-message"><?php echo $error_message; ?></div><?php endif; ?>
        <?php if (isset($_GET['message']) && $_GET['message'] == 'signup_success'): ?><div class="success-message">Registration successful! Please login.</div><?php endif; ?>
        <div class="form-group"><label for="email">Email:</label><input type="email" id="email" name="email" required></div>
        <div class="form-group"><label for="password">Password:</label><input type="password" id="password" name="password" required></div>
        <button type="submit" class="btn">Login</button>
        <div class="form-link"><p>Don't have an account? <a href="<?php echo BASE_URL; ?>signup.php">Sign up here</a></p></div>
    </form>
</div>

<?php
require_once 'includes/footer.php';
?>