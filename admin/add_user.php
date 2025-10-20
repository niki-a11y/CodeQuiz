<?php
// admin/add_user.php

require_once '../includes/header.php';

// Security Guard: Kick out anyone who is not an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

$error_message = '';

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name = $_POST['name'];
    $email = $_POST['email'];
    $user_identifier = $_POST['user_identifier'];
    $department = $_POST['department'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Check if email already exists
    $check_email_sql = "SELECT id FROM users WHERE email = ?";
    $stmt_check = $conn->prepare($check_email_sql);
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        $error_message = "An account with this email address already exists.";
    } else {
        // Hash the password for security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert the new user into the database
        $sql = "INSERT INTO users (name, email, user_identifier, department, password, role) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", $name, $email, $user_identifier, $department, $hashed_password, $role);

        if ($stmt->execute()) {
            // Redirect back to the user management page with a success message
            header("Location: manage_users.php?message=user_created");
            exit();
        } else {
            $error_message = "Error creating user. Please try again.";
        }
        $stmt->close();
    }
    $stmt_check->close();
}

$conn->close();
?>

<div class="form-container">
    <form action="add_user.php" method="POST">
        <h2>Add a New User</h2>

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
            <label for="user_identifier">Student / Staff ID:</label>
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
            <label for="role">Role:</label>
            <select id="role" name="role" required>
                <option value="student">Student</option>
                <option value="faculty">Faculty</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        
        <button type="submit" class="btn">Create User</button>
        <div class="form-link">
             <a href="manage_users.php">Cancel</a>
        </div>
    </form>
</div>

<?php
require_once '../includes/footer.php';
?>