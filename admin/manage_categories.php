<?php
// admin/manage_categories.php

require_once '../includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

require_once '../includes/db_connect.php';

$edit_mode = false;
$category_to_edit = null;

// --- HANDLE FORM SUBMISSIONS ---
// (All PHP logic remains the same)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_category'])) { /* ... */ }
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_category'])) { /* ... */ }
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_category'])) { /* ... */ }
if (isset($_GET['edit_id']) && is_numeric($_GET['edit_id'])) {
    $edit_mode = true;
    $id = $_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $category_to_edit = $stmt->get_result()->fetch_assoc();
}
$all_categories = $conn->query("SELECT * FROM categories ORDER BY name");
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Manage Quiz Categories</h1>
        <a href="dashboard.php" class="back-link">&larr; Back to Dashboard</a>
        <p>Add, edit, or delete quiz categories from here.</p>
    </div>

    <div class="card">
        <h3><?php echo $edit_mode ? 'Edit Category' : 'Add New Category'; ?></h3>
        <form action="manage_categories.php" method="POST">
            <?php if ($edit_mode): ?>
                <input type="hidden" name="category_id" value="<?php echo $category_to_edit['category_id']; ?>">
            <?php endif; ?>
            <div class="form-group">
                <label for="name">Category Name:</label>
                <input type="text" id="name" name="name" value="<?php echo $edit_mode ? htmlspecialchars($category_to_edit['name']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="description">Description (Optional):</label>
                <textarea id="description" name="description" rows="2"><?php echo $edit_mode ? htmlspecialchars($category_to_edit['description']) : ''; ?></textarea>
            </div>
            
            <?php if ($edit_mode): ?>
                <button type="submit" name="update_category" class="btn">Update Category</button>
                <a href="manage_categories.php" class="form-link">Cancel Edit</a>
            <?php else: ?>
                <button type="submit" name="add_category" class="btn">Add Category</button>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-container">
        <h3>Existing Categories</h3>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($cat = $all_categories->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cat['name']); ?></td>
                        <td><?php echo htmlspecialchars($cat['description']); ?></td>
                        <td class="action-links">
                            <a href="manage_categories.php?edit_id=<?php echo $cat['category_id']; ?>">Edit</a>
                            <form action="manage_categories.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure? Deleting a category will not delete its quizzes, but they will become uncategorized.');">
                                <input type="hidden" name="category_id_to_delete" value="<?php echo $cat['category_id']; ?>">
                                <button type="submit" name="delete_category" class="link-danger-btn">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$conn->close();
require_once '../includes/footer.php';
?>