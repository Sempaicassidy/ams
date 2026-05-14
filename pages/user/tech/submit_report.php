<?php
session_start();
include_once '../../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: index.php?error=invalid_request');
  exit;
}

// Basic input retrieval and validation
$device_id   = isset($_POST['device_id']) ? intval($_POST['device_id']) : 0;
$issue_type  = isset($_POST['issue_type']) ? trim($_POST['issue_type']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$solution    = isset($_POST['solution']) ? trim($_POST['solution']) : '';
$reported_on = isset($_POST['reported_on']) ? trim($_POST['reported_on']) : '';

if ($device_id <= 0 || $issue_type === '' || $description === '' || $reported_on === '') {
  header('Location: index.php?error=missing_fields');
  exit;
}

// Handle file upload (optional)
$uploadPath = null;
if (isset($_FILES['screenshot']) && is_uploaded_file($_FILES['screenshot']['tmp_name'])) {
  $uploadsDir = __DIR__ . '/uploads/reports';
  if (!is_dir($uploadsDir)) {
    @mkdir($uploadsDir, 0775, true);
  }
  $original = basename($_FILES['screenshot']['name']);
  $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
  $allowedExt = ['jpg','jpeg','png','gif','pdf'];
  $maxBytes = 5 * 1024 * 1024; // 5MB
  if (!in_array($ext, $allowedExt, true)) {
    header('Location: index.php?error=invalid_file_type');
    exit;
  }
  if ($_FILES['screenshot']['size'] > $maxBytes) {
    header('Location: index.php?error=file_too_large');
    exit;
  }
  $safeBase = preg_replace('/[^A-Za-z0-9_-]/', '_', pathinfo($original, PATHINFO_FILENAME));
  $filename = $safeBase . '_' . time() . ($ext ? ('.' . $ext) : '');
  $target = $uploadsDir . '/' . $filename;
  if (move_uploaded_file($_FILES['screenshot']['tmp_name'], $target)) {
    // store relative path from this script location for convenience
    $uploadPath = 'uploads/reports/' . $filename;
  }
}

// Map form fields to `report` table columns provided by you
// report columns: id, reason(varchar20), reportedby(int), status(enum), solution(varchar15), reportdate(date), deviceid(int), faulttype(enum), responsiblestaff(int), materialused

// Reported by and responsible staff (fallbacks if no session user id)
$reported_by = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
// Validate that reported_by exists in users; if not, choose a fallback existing user
if ($reported_by > 0) {
  $chk = $conn->prepare('SELECT id FROM users WHERE id = ?');
  if ($chk) {
    $chk->bind_param('i', $reported_by);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows === 0) {
      $reported_by = 0; // mark invalid to trigger fallback
    }
    $chk->close();
  }
}
if ($reported_by <= 0) {
  // Fallback to any existing user id
  $res = $conn->query('SELECT id FROM users ORDER BY id ASC LIMIT 1');
  if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $reported_by = intval($row['id']);
  } else {
    // No users available to satisfy FK
    header('Location: index.php?error=no_users_available_for_reportedby');
    exit;
  }
}
$responsible_staff = $reported_by; // default to same unless specified elsewhere

// Enforce column sizes and map fields to schema
// Use issue_type as the short 'reason' (<=20 chars)
$reason   = mb_substr($issue_type, 0, 20);
// Store full description into materialused to avoid losing detail (no dedicated description column in schema)
$materialused = $description;
// Solution limited by schema to 15 chars
$solution = mb_substr($solution, 0, 15);

// Validate date format (YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $reported_on)) {
  header('Location: index.php?error=invalid_date');
  exit;
}

// Defaults for required fields not in the form
$status = 'active'; // enum('active','info','offline')
// faulttype enum('very urgent','urgent','normal') — derive from issue_type if it matches, else default
$allowedFaultTypes = ['very urgent','urgent','normal'];
$faulttype = in_array(strtolower($issue_type), $allowedFaultTypes, true) ? strtolower($issue_type) : 'normal';

// Insert into DB matching your schema
try {
  $sql = "INSERT INTO report (deviceid, reason, reportedby, status, solution, reportdate, faulttype, responsiblestaff, materialused, screenshot)
          VALUES (?,?,?,?,?,?,?,?,?,?)";
  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    throw new Exception($conn->error);
  }
  $stmt->bind_param(
    'isissssisss',
    $device_id,        // deviceid (int)
    $reason,           // reason (varchar20)
    $reported_by,      // reportedby (int)
    $status,           // status (enum)
    $solution,         // solution (varchar15)
    $reported_on,      // reportdate (date)
    $faulttype,        // faulttype (enum)
    $responsible_staff,// responsiblestaff (int)
    $materialused,     // materialused (text/varchar)
    $uploadPath        // screenshot path (varchar)
  );
  if (!$stmt->execute()) {
    throw new Exception($stmt->error);
  }
  $stmt->close();

  header('Location: index.php?success=request_submitted');
  exit;
} catch (Exception $e) {
  $msg = urlencode($e->getMessage());
  header("Location: index.php?error=$msg");
  exit;
}
