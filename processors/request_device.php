<?php
session_start();
require_once __DIR__ . '/../config/config.php';
// At the top of request_device.php, after including config.php
$base_url = defined('BASE_URL') ? BASE_URL : 'http://' . $_SERVER['HTTP_HOST'] . '/pmctemo';

// Update all redirects to use the base URL
header('Location: ' . $base_url . '/pages/user/stuff/index.php?success=request_submitted');
exit();
// Ensure request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $base_url . '/pages/user/stuff/index.php?error=invalid_method');
    exit();
}

// Verify user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../pages/user/stuff/index.php?error=unauthorized');
    exit();
}

// Get and sanitize input
$requested_by = $_SESSION['username'] ?? 'staff';
$machine_name = filter_input(INPUT_POST, 'machine_name', FILTER_SANITIZE_STRING);
$category     = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
$quantity     = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$reason       = filter_input(INPUT_POST, 'reason', FILTER_SANITIZE_STRING);
$department_id= filter_input(INPUT_POST, 'department_id', FILTER_VALIDATE_INT);

// Validate required fields
if (empty($machine_name) || empty($category) || !$quantity || empty($reason) || !$department_id) {
    header('Location: ../../pages/user/stuff/index.php?error=invalid_input');
    exit();
}

try {
    $sql = "INSERT INTO machine_requests
            (machine_name, category, quantity, reason, requested_by, department_id, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'Pending', NOW())";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . mysqli_error($conn));
    }

    // Debug: Log the values being bound
    error_log("Binding values - Name: $machine_name, Category: $category, Qty: $quantity, Reason: $reason, Requested By: $requested_by, Dept ID: $department_id");

    // Corrected bind_param - 6 parameters with 6 type specifiers
    $bind_result = mysqli_stmt_bind_param(
        $stmt,
        'sssisi',  // s=string, i=integer
        $machine_name,    // s
        $category,        // s
        $quantity,        // s (converted to string)
        $reason,          // s
        $requested_by,    // s
        $department_id    // i
    );

    if (!$bind_result) {
        throw new Exception('Failed to bind parameters: ' . mysqli_stmt_error($stmt));
    }

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute statement: ' . mysqli_stmt_error($stmt));
    }

    header('Location: ../../pages/user/stuff/index.php?success=request_submitted');
    exit();

} catch (Exception $e) {
    error_log('Request Device Error: ' . $e->getMessage());
    header('Location: ../../pages/user/stuff/index.php?error=request_failed');
    exit();
}