<?php
include_once '../../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Trim inputs
    $firstname  = trim($_POST['firstname'] ?? '');
    $middlename = trim($_POST['middlename'] ?? '');
    $lastname   = trim($_POST['lastname'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $department = intval($_POST['department'] ?? 0);
    $password   = trim($_POST['password'] ?? '');
    
    
    $role       = trim($_POST['role'] ?? '');

    // Check for missing fields
    if (empty($firstname) || empty($lastname) || empty($username) || empty($phone) || $department <= 0 || empty($role) || empty($password)) {
        header("Location: users.php?error=Missing required fields");
        exit;
    }

    // Optional: Check for duplicate username
    $stmtCheck = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmtCheck->bind_param("s", $username);
    $stmtCheck->execute();
    $stmtCheck->store_result();
    if ($stmtCheck->num_rows > 0) {
        $stmtCheck->close();
        header("Location: users.php?error=Username already exists");
        exit;
    }
    $stmtCheck->close();

    // Hash password and insert user
    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO users (firstname, middlename, lastname, username, phone, department, role, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
    }

    $stmt->bind_param("sssssiss", $firstname, $middlename, $lastname, $username, $phone, $department, $role, $hashed);

    if ($stmt->execute()) {
        header("Location: users.php?success=added");
    } else {
        header("Location: users.php?error=Failed to add user");
    }

    $stmt->close();
    exit;
} else {
    header("Location: users.php?error=Invalid request");
    exit;
}
?>
