<?php
// admin/delete_user.php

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
$user_id_to_delete = $_GET['id'];
$admin_id = $_SESSION['user_id'];

// 2. CRITICAL SAFETY CHECK: Prevent an admin from deleting their own account
if ($user_id_to_delete == $admin_id) {
    // Redirect back with an error message
    header("Location: manage_users.php?error=cannot_delete_self");
    exit();
}

// 3. Prepare and execute the deletion query
$sql = "DELETE FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id_to_delete);

if ($stmt->execute()) {
    // Deletion successful
    header("Location: manage_users.php?message=user_deleted");
} else {
    // Deletion failed
    header("Location: manage_users.php?error=delete_failed");
}

$stmt->close();
$conn->close();
exit();
?>