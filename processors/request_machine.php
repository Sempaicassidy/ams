<?php
// processors/request_machine.php
session_start();
require_once __DIR__ . '/../config/config.php';

// Ensure tables exist
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS machine_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    machine_name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    purpose TEXT NOT NULL,
    reason TEXT NOT NULL,
    requested_by VARCHAR(100) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS machine_request_specs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    spec_name VARCHAR(150) NOT NULL,
    spec_value VARCHAR(255) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    INDEX(request_id),
    CONSTRAINT fk_mr_req FOREIGN KEY (request_id) REFERENCES machine_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/user/tech/index.php');
    exit();
}

$requested_by = isset($_SESSION['username']) ? $_SESSION['username'] : 'tech';

$machine_name = isset($_POST['machine_name']) ? trim($_POST['machine_name']) : '';
$category     = isset($_POST['category']) ? trim($_POST['category']) : '';
$purpose      = isset($_POST['purpose']) ? trim($_POST['purpose']) : '';
$reason       = isset($_POST['reason']) ? trim($_POST['reason']) : '';

$spec_names    = isset($_POST['spec_name']) ? (array)$_POST['spec_name'] : [];
$spec_values   = isset($_POST['spec_value']) ? (array)$_POST['spec_value'] : [];
$spec_quantity = isset($_POST['spec_quantity']) ? (array)$_POST['spec_quantity'] : [];

if ($machine_name === '' || $category === '' || $purpose === '' || $reason === '') {
    header('Location: ../pages/user/tech/index.php?error=invalid_inputs');
    exit();
}

// Normalize specs arrays to same length
$specs = [];
$len = max(count($spec_names), count($spec_values), count($spec_quantity));
for ($i = 0; $i < $len; $i++) {
    $name = isset($spec_names[$i]) ? trim($spec_names[$i]) : '';
    $value = isset($spec_values[$i]) ? trim($spec_values[$i]) : '';
    $qty = isset($spec_quantity[$i]) ? (int)$spec_quantity[$i] : 0;
    if ($name !== '' || $value !== '' || $qty > 0) {
        if ($name === '' || $value === '') { // require at least name and value
            continue; // skip incomplete spec
        }
        if ($qty <= 0) { $qty = 1; }
        $specs[] = [
            'name' => $name,
            'value' => $value,
            'qty' => $qty,
        ];
    }
}

mysqli_begin_transaction($conn);
try {
    // Base table for the request
    // Suggested schema:
    // CREATE TABLE machine_requests (
    //   id INT AUTO_INCREMENT PRIMARY KEY,
    //   machine_name VARCHAR(150) NOT NULL,
    //   category VARCHAR(100) NOT NULL,
    //   purpose TEXT NOT NULL,
    //   reason TEXT NOT NULL,
    //   requested_by VARCHAR(100) NOT NULL,
    //   status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    //   created_at DATETIME NOT NULL
    // );

    $sqlReq = "INSERT INTO machine_requests (machine_name, category, purpose, reason, requested_by, status, created_at)
               VALUES (?, ?, ?, ?, ?, 'Pending', NOW())";
    $stmtReq = mysqli_prepare($conn, $sqlReq);
    if (!$stmtReq) { throw new Exception('prepare_request_failed'); }
    mysqli_stmt_bind_param($stmtReq, 'sssss', $machine_name, $category, $purpose, $reason, $requested_by);
    if (!mysqli_stmt_execute($stmtReq)) { throw new Exception('execute_request_failed'); }
    $request_id = mysqli_insert_id($conn);

    // Child table for specs
    // CREATE TABLE machine_request_specs (
    //   id INT AUTO_INCREMENT PRIMARY KEY,
    //   request_id INT NOT NULL,
    //   spec_name VARCHAR(150) NOT NULL,
    //   spec_value VARCHAR(255) NOT NULL,
    //   quantity INT NOT NULL DEFAULT 1,
    //   FOREIGN KEY (request_id) REFERENCES machine_requests(id) ON DELETE CASCADE
    // );

    if (!empty($specs)) {
        $sqlSpec = "INSERT INTO machine_request_specs (request_id, spec_name, spec_value, quantity) VALUES (?, ?, ?, ?)";
        $stmtSpec = mysqli_prepare($conn, $sqlSpec);
        if (!$stmtSpec) { throw new Exception('prepare_specs_failed'); }
        foreach ($specs as $s) {
            $qty = (int)$s['qty'];
            mysqli_stmt_bind_param($stmtSpec, 'issi', $request_id, $s['name'], $s['value'], $qty);
            if (!mysqli_stmt_execute($stmtSpec)) { throw new Exception('execute_spec_failed'); }
        }
    }

    mysqli_commit($conn);
    header('Location: ../pages/user/tech/index.php?success=request_submitted');
    exit();
} catch (Exception $e) {
    mysqli_rollback($conn);
    header('Location: ../pages/user/tech/index.php?error=' . urlencode($e->getMessage()));
    exit();
}
