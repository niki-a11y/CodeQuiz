<?php
// admin/edit_user.php

require_once '../includes/header.php';

// Security Guard: Kick out anyone who is not an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

// 1. Get User ID from URL and validate it
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_users.php");
    exit();
}
$user_id_to_edit = $_GET['id'];

// --- HANDLE FORM SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name = $_POST['name'];
    $email = $_POST['email'];
    $user_identifier = $_POST['user_identifier'];
    $department = $_POST['department'];
    $role = $_POST['role'];
    $password = $_POST['password']; // New password field

    // Prepare the update query
    // We only update the password IF a new one was entered
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET name=?, email=?, user_identifier=?, department=?, role=?, password=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssi", $name, $email, $user_identifier, $department, $role, $hashed_password, $user_id_to_edit);
    } else {
        // Don't update the password
        $sql = "UPDATE users SET name=?, email=?, user_identifier=?, department=?, role=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $name, $email, $user_identifier, $department, $role, $user_id_to_edit);
    }

    if ($stmt->execute()) {
        header("Location: manage_users.php?message=user_updated");
        exit();
    } else {
        $error_message = "Error updating user.";
    }
    $stmt->close();
}

// --- FETCH EXISTING USER DATA TO PRE-FILL THE FORM ---
$sql_fetch = "SELECT name, email, user_identifier, department, role FROM users WHERE id = ?";
$stmt_fetch = $conn->prepare($sql_fetch);
$stmt_fetch->bind_param("i", $user_id_to_edit);
$stmt_fetch->execute();
$result = $stmt_fetch->get_result();
if ($result->num_rows === 0) {
    // User not found
    header("Location: manage_users.php");
    exit();
}
$user = $result->fetch_assoc();
$stmt_fetch->close();
$conn->close();
?>

<div class="form-container">
    <form action="edit_user.php?id=<?php echo $user_id_to_edit; ?>" method="POST">
        <h2>Edit User: <?php echo htmlspecialchars($user['name']); ?></h2>

        <?php if (!empty($error_message)) : ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="form-group">
            <label for="name">Full Name:</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
        <div class="form-group">
            <label for="user_identifier">Student / Staff ID:</label>
            <input type="text" id="user_identifier" name="user_identifier" value="<?php echo htmlspecialchars($user['user_identifier']); ?>" required>
        </div>
        <div class="form-group">
            <label for="department">Department:</label>
            <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($user['department']); ?>" required>
        </div>
        <div class="form-group">
            <label for="role">Role:</label>
            <select id="role" name="role" required>
                <option value="student" <?php if ($user['role'] == 'student') echo 'selected'; ?>>Student</option>
                <option value="faculty" <?php if ($user['role'] == 'faculty') echo 'selected'; ?>>Faculty</option>
                <option value="admin" <?php if ($user['role'] == 'admin') echo 'selected'; ?>>Admin</option>
            </select>
        </div>
        <div class="form-group">
            <label for="password">New Password:</label>
            <input type="password" id="password" name="password">
            <small>Leave this field blank to keep the current password.</small>
        </div>
        
        <button type="submit" class="btn">Update User</button>
        <div class="form-link">
             <a href="manage_users.php">Cancel</a>
        </div>
    </form>
</div>

<?php
require_once '../includes/footer.php';
?>