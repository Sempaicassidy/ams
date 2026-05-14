<?php
// processors/returns.php - shared return starter
session_start();
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ../pages/user/tech/index.php');
  exit();
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
if ($action !== 'start_return') {
  header('Location: ../pages/user/tech/index.php?error=invalid_action');
  exit();
}

// Ensure returns table exists
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS device_returns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  device_id INT NOT NULL,
  department_id INT NULL,
  reason TEXT NOT NULL,
  status ENUM('Pending','Received','Rejected') NOT NULL DEFAULT 'Pending',
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at DATETIME NULL,
  processed_by VARCHAR(100) NULL,
  INDEX (device_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$barcode = isset($_POST['barcode']) ? trim($_POST['barcode']) : '';
$reason  = isset($_POST['reason']) ? trim($_POST['reason']) : '';

if ($barcode === '' || $reason === '') {
  header('Location: ../pages/user/tech/index.php?error=missing_fields');
  exit();
}

$dres = @mysqli_query($conn, "SELECT id, department, status FROM devices WHERE barcode='" . mysqli_real_escape_string($conn, $barcode) . "' LIMIT 1");
if (!$dres || mysqli_num_rows($dres) !== 1) {
  header('Location: ../pages/user/tech/index.php?error=device_not_found');
  exit();
}
$dev = mysqli_fetch_assoc($dres);
if ($dev['status'] !== 'Issued') {
  header('Location: ../pages/user/tech/index.php?error=not_issued');
  exit();
}

// Upsert pending return for this device
$exists = @mysqli_query($conn, "SELECT id FROM device_returns WHERE device_id=" . intval($dev['id']) . " AND status='Pending' LIMIT 1");
if ($exists && mysqli_num_rows($exists) === 1) {
  $row = mysqli_fetch_assoc($exists);
  @mysqli_query($conn, "UPDATE device_returns SET reason='" . mysqli_real_escape_string($conn, $reason) . "', requested_at=CURRENT_TIMESTAMP WHERE id=" . intval($row['id']));
} else {
  @mysqli_query($conn, "INSERT INTO device_returns (device_id, department_id, reason, status) VALUES (" . intval($dev['id']) . ", " . ($dev['department'] ? intval($dev['department']) : 'NULL') . ", '" . mysqli_real_escape_string($conn, $reason) . "', 'Pending')");
}

header('Location: ../pages/user/tech/index.php?success=return_requested');
exit();
