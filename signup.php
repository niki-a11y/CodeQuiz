<?php
// signup.php (UPDATED with correct redirect)

require_once 'includes/header.php';

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    require_once 'includes/db_connect.php';

    // Get the form data
    $name = $_POST['name'];
    $email = $_POST['email'];
    $user_identifier = $_POST['user_identifier'];
    $department = $_POST['department'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    // --- BACKEND VALIDATION ---
    if ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        $check_email_sql = "SELECT email FROM users WHERE email = ?";
        $stmt = $conn->prepare($check_email_sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error_message = "An account with this email already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_sql = "INSERT INTO users (name, email, user_identifier, department, password, role) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_sql);
            $stmt->bind_param("ssssss", $name, $email, $user_identifier, $department, $hashed_password, $role);

            if ($stmt->execute()) {
                // FIXED: Redirect to login page with a success message
                header("Location: " . BASE_URL . "login.php?message=signup_success");
                exit();
            } else {
                $error_message = "Error: " . $stmt->error;
            }
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<div class="form-container">
    <form action="<?php echo BASE_URL; ?>signup.php" method="POST">
        <h2>Create an Account</h2>

        <?php if (!empty($error_message)) : ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="form-group">
            <label for="name">Full Name:</label>
            <input type="text" id="name" name="name" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Register as:</label>
            <div class="radio-group">
                <input type="radio" id="student" name="role" value="student" checked>
                <label for="student">Student</label>
                <input type="radio" id="faculty" name="role" value="faculty">
                <label for="faculty">Faculty</label>
            </div>
        </div>
        <div class="form-group">
            <label for="user_identifier" id="identifier-label">Student ID:</label>
            <input type="text" id="user_identifier" name="user_identifier" required>
        </div>
        <div class="form-group">
            <label for="department">Department:</label>
            <input type="text" id="department" name="department" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm Password:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        
        <button type="submit" class="btn">Sign Up</button>
        <div class="form-link">
            <p>Already have an account? <a href="<?php echo BASE_URL; ?>login.php">Login here</a></p>
        </div>
    </form>
</div>

<script>
    const studentRadio = document.getElementById('student');
    const facultyRadio = document.getElementById('faculty');
    const identifierLabel = document.getElementById('identifier-label');
    const identifierInput = document.getElementById('user_identifier');

    studentRadio.addEventListener('change', function() {
        if (this.checked) {
            identifierLabel.textContent = 'Student ID:';
            identifierInput.placeholder = 'Enter your student ID';
        }
    });

    facultyRadio.addEventListener('change', function() {
        if (this.checked) {
            identifierLabel.textContent = 'Staff ID:';
            identifierInput.placeholder = 'Enter your staff ID';
        }
    });
</script>

<?php
require_once 'includes/footer.php';
?>