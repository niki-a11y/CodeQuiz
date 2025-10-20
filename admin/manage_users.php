<?php
// admin/manage_users.php (UPDATED)

require_once '../includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

// --- NEW: Logic to handle success messages ---
$message = '';
if (isset($_GET['message'])) {
    switch ($_GET['message']) {
        case 'user_created':
            $message = 'Success! A new user has been created.';
            break;
        case 'user_updated':
            $message = 'Success! User details have been updated.';
            break;
        case 'user_deleted':
            $message = 'Success! The user has been deleted.';
            break;
    }
}

$sql = "SELECT id, name, email, user_identifier, department, role FROM users ORDER BY role, name";
$result = $conn->query($sql);
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>User Management</h1>
        <a href="dashboard.php" class="back-link">&larr; Back to Dashboard</a>
        <p>View, edit, and manage all user accounts.</p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert-message alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="management-links">
        <a href="add_user.php" class="btn">Add New User</a>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>ID Number</th>
                    <th>Department</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0) : ?>
                    <?php while ($user = $result->fetch_assoc()) : ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['user_identifier']); ?></td>
                            <td><?php echo htmlspecialchars($user['department']); ?></td>
                            <td><?php echo ucfirst(htmlspecialchars($user['role'])); ?></td>
                            <td class="action-links">
                                <a href="edit_user.php?id=<?php echo $user['id']; ?>">Edit</a>
                                <?php if ($_SESSION['user_id'] != $user['id']): ?>
                                    <a href="delete_user.php?id=<?php echo $user['id']; ?>" class="link-danger" onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else : ?>
                    <tr><td colspan="6">No users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$conn->close();
require_once '../includes/footer.php';
?>