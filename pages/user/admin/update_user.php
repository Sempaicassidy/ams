<?php
include_once '../../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id         = intval($_POST['id']);
    $firstname  = trim($_POST['firstname']);
    $lastname   = trim($_POST['lastname']);
    $role        = trim($_POST['role']);
    
    $department = intval($_POST['department']);
    $password   = isset($_POST['password']) ? trim($_POST['password']) : '';

    // ✅ Validate missing or invalid fields
    if ($id <= 0) {
        header("Location: manage_users.php?error=Invalid user ID");
        exit;
    }

    if (empty($firstname) || empty($lastname) || empty($role) || empty($department)) {
        header("Location: users.php?error=Missing required fields");
        exit;
    }

    // ✅ Prepare and execute update (password optional)
    if ($password === '') {
        // Update without changing password
        $stmt = $conn->prepare("UPDATE users SET firstname = ?, lastname = ?, role = ?, department = ? WHERE id = ?");
        if (!$stmt) {
            header("Location: users.php?error=Failed to prepare statement");
            exit;
        }
        $stmt->bind_param("ssssi", $firstname, $lastname, $role, $department, $id);
    } else {
        // Update including password
        $stmt = $conn->prepare("UPDATE users SET firstname = ?, lastname = ?, role = ?, department = ?, password = ? WHERE id = ?");
        if (!$stmt) {
            header("Location: users.php?error=Failed to prepare statement");
            exit;
        }
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt->bind_param("sssssi", $firstname, $lastname, $role, $department, $hashed, $id);
    }

    if ($stmt->execute()) {
        header("Location: users.php?success=User updated successfully");
    } else {
        header("Location: users.php?error=Failed to update user");
    }

    $stmt->close();
    exit;
} else {
    header("Location: users.php?error=Invalid request");
    exit;
}
?>
