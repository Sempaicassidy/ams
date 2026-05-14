<?php
session_start();
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/auth/login.php');
    exit();
}

$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? (string)$_POST['password'] : '';

if ($username === '' || $password === '') {
    header('Location: ../pages/auth/login.php?error=missing');
    exit();
}

// Fetch user by username
$stmt = $conn->prepare('SELECT id, username, password, position, role, position FROM users WHERE username = ? LIMIT 1');
if (!$stmt) {
    header('Location: ../pages/auth/login.php?error=server');
    exit();
}
$stmt->bind_param('s', $username);
$stmt->execute();
$res = $stmt->get_result();
$user = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$user) {
    header('Location: ../pages/auth/login.php?error=invalid');
    exit();
}

$stored = isset($user['password']) ? (string)$user['password'] : '';
$ok = false;

// Try verify as hash first, else fallback to plain compare
// if ($stored !== '' && function_exists('password_verify')) {
//     $ok = password_verify($password, $stored) || hash_equals($stored, $password);
// } else {
//     $ok = hash_equals($stored, $password);
// }
// Try verify as hash first, else fallback to plain compare
if ($stored !== '') {
    if (function_exists('password_verify') && password_verify($password, $stored)) {
        // Password matches the hash
        $ok = true;
    } else {
        // Fallback to direct comparison (not recommended for production)
        $ok = ($password === $stored);
    }
} else {
    $ok = false;
}

if (!$ok) {
    header('Location: ../pages/auth/login.php?error=invalid');
    exit();
}

// Determine role
$role = isset($user['role']) ? strtolower(trim((string)$user['role'])) : '';
if ($role === '' || $role === null) {
    $pos = isset($user['position']) ? strtolower(trim((string)$user['position'])) : '';
    if ($pos === 'admin') $role = 'admin';
    elseif ($pos === 'technician' || $pos === 'tech') $role = 'technician';
    else $role = 'staff';
}

$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['username'] = (string)$user['username'];
$_SESSION['role'] = $role;

// Redirect based on role
switch ($role) {
    case 'admin':
        header('Location: ../pages/user/admin/index.php');
        break;
        case 'manager':
        header('Location: ../pages/user/manager/index.php');
        break;
    case 'technician':
        header('Location: ../pages/user/tech/index.php');
        break;
    case 'staff':
        header('Location: ../pages/user/stuff/index.php');
        break;
    case 'storekeeper':
        header('Location: ../pages/user/storekeeper/index.php');
        break;

    default:
        header('Location: ../pages/auth/login.php');
        break;
}
exit();
