<?php
include_once '../../../config/config.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: users.php?success=User deleted successfully");
    } else {
        header("Location: users.php?error=Failed to delete user");
    }
    exit;
}
?>
