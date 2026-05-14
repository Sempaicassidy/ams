<?php
// processors/returns_admin.php - manager/storekeeper actions for returns
session_start();
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ../pages/user/manager/report.php');
  exit();
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$rid = isset($_POST['return_id']) ? intval($_POST['return_id']) : 0;
$user = isset($_SESSION['username']) ? $_SESSION['username'] : 'manager';

if ($rid <= 0 || !in_array($action, ['receive_return','reject_return'])) {
  header('Location: ../pages/user/manager/report.php?err=' . urlencode('Invalid request'));
  exit();
}

// Ensure table exists (safety)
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

if ($action === 'receive_return') {
  $rr = @mysqli_query($conn, "SELECT dr.id, dr.device_id FROM device_returns dr WHERE dr.id=".$rid." AND dr.status='Pending' LIMIT 1");
  if (!$rr || mysqli_num_rows($rr) !== 1) {
    header('Location: ../pages/user/manager/report.php?err=' . urlencode('Pending return not found'));
    exit();
  }
  $row = mysqli_fetch_assoc($rr);
  @mysqli_query($conn, "UPDATE devices SET status='Active', issue_status='No' WHERE id=".intval($row['device_id'])." AND status='Issued'");
  if (mysqli_affected_rows($conn) <= 0) {
    header('Location: ../pages/user/manager/report.php?err=' . urlencode('Device state not valid for receiving'));
    exit();
  }
  @mysqli_query($conn, "UPDATE device_returns SET status='Received', processed_at=CURRENT_TIMESTAMP, processed_by='".mysqli_real_escape_string($conn, $user)."' WHERE id=".$rid);
  header('Location: ../pages/user/manager/report.php?msg=' . urlencode('Return received'));
  exit();
}

if ($action === 'reject_return') {
  @mysqli_query($conn, "UPDATE device_returns SET status='Rejected', processed_at=CURRENT_TIMESTAMP, processed_by='".mysqli_real_escape_string($conn, $user)."' WHERE id=".$rid." AND status='Pending'");
  if (mysqli_affected_rows($conn) <= 0) {
    header('Location: ../pages/user/manager/report.php?err=' . urlencode('Unable to reject return'));
    exit();
  }
  header('Location: ../pages/user/manager/report.php?msg=' . urlencode('Return rejected'));
  exit();
}
