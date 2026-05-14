<?php
include '../../../config/config.php';
include '../../../processors/fetch_dashbord_status.php';
include '../../../processors/fetch_Devices.php';
include '../../../processors/network_logs.php';
include '../../../processors/net_utilize.php';

// Ensure the Asset Requests table exists
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS device_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  devname VARCHAR(150) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  priority VARCHAR(20) NOT NULL DEFAULT 'Normal',
  status ENUM('Pending','Approved','Rejected','Issued') NOT NULL DEFAULT 'Pending',
  requested_by VARCHAR(100) NOT NULL,
  department_id INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (status), INDEX (created_at), INDEX(department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Helper to build short form from device name (e.g., "Electro Cardio Gram" -> "ECG")
function pmc_short_name($name)
{
  $name = trim($name);
  if ($name === '') return 'GEN';
  $parts = preg_split('/\s+/', $name);
  $abbr = '';
  if (count($parts) > 1) {
    foreach ($parts as $p) {
      $c = preg_replace('/[^A-Za-z0-9]/', '', $p);
      if ($c !== '') {
        $abbr .= strtoupper($c[0]);
      }
    }
  } else {
    $c = preg_replace('/[^A-Za-z0-9]/', '', $name);
    $abbr = strtoupper(substr($c, 0, 3));
  }
  if ($abbr === '') {
    $abbr = 'GEN';
  }
  return substr($abbr, 0, 6);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = isset($_POST['action']) ? $_POST['action'] : '';
  if ($action === 'add') {
    $name = mysqli_real_escape_string($conn, isset($_POST['devname']) ? $_POST['devname'] : '');
    $department = intval(isset($_POST['department']) ? $_POST['department'] : 0);
    $status = mysqli_real_escape_string($conn, isset($_POST['status']) ? $_POST['status'] : '');
    if ($name !== '' && $department > 0) {
      // 1) Insert without barcode to get ID
      $sql = "INSERT INTO devices (devname, department, status) VALUES ('$name', $department, '$status')";
      if (@mysqli_query($conn, $sql)) {
        $newId = mysqli_insert_id($conn);
        $short = pmc_short_name($name);
        $datecode = date('Ymd');
        $barcode = 'PMC-' . $datecode . '-' . $short . '-' . $newId;
        // Ensure uniqueness just in case
        $safeBarcode = mysqli_real_escape_string($conn, $barcode);
        $exists = @mysqli_query($conn, "SELECT 1 FROM devices WHERE barcode='" . $safeBarcode . "' LIMIT 1");
        if ($exists && mysqli_num_rows($exists) > 0) {
          $barcode .= '-X';
          $safeBarcode = mysqli_real_escape_string($conn, $barcode);
        }
        @mysqli_query($conn, "UPDATE devices SET barcode='" . $safeBarcode . "' WHERE id=" . $newId);
      }
    }
  } elseif ($action === 'edit') {
    $id = intval(isset($_POST['id']) ? $_POST['id'] : 0);
    $name = mysqli_real_escape_string($conn, isset($_POST['devname']) ? $_POST['devname'] : '');
    $department = intval(isset($_POST['department']) ? $_POST['department'] : 0);
    $status = mysqli_real_escape_string($conn, isset($_POST['status']) ? $_POST['status'] : '');
    if ($id > 0 && $name !== '' && $department > 0) {
      $sql = "UPDATE devices SET devname='$name', department=$department, status='$status' WHERE id=$id";
      @mysqli_query($conn, $sql);
    }
  } elseif ($action === 'transfer') {
    $id = intval(isset($_POST['id']) ? $_POST['id'] : 0);
    $newDept = intval(isset($_POST['new_department']) ? $_POST['new_department'] : 0);
    if ($id > 0 && $newDept > 0) {
      $sql = "UPDATE devices SET department=$newDept WHERE id=$id";
      @mysqli_query($conn, $sql);
    }
  } elseif ($action === 'delete') {
    $id = intval(isset($_POST['id']) ? $_POST['id'] : 0);
    if ($id > 0) {
      $sql = "DELETE FROM devices WHERE id=$id";
      @mysqli_query($conn, $sql);
    }
  } elseif ($action === 'approve_request') {
    $rid = intval(isset($_POST['request_id']) ? $_POST['request_id'] : 0);
    $source = isset($_POST['source']) ? $_POST['source'] : 'device';
    if ($rid > 0) {
      if ($source === 'machine') {
        @mysqli_query($conn, "UPDATE machine_requests SET status='Approved' WHERE id=$rid");
      } else {
        @mysqli_query($conn, "UPDATE device_requests SET status='Approved' WHERE id=$rid");
      }
      $msg = 'Request approved.';
    }
    header('Location: issues.php?msg=' . urlencode($msg ?? 'Done'));
    exit;
  } elseif ($action === 'reject_request') {
    $rid = intval(isset($_POST['request_id']) ? $_POST['request_id'] : 0);
    $source = isset($_POST['source']) ? $_POST['source'] : 'device';
    if ($rid > 0) {
      if ($source === 'machine') {
        @mysqli_query($conn, "UPDATE machine_requests SET status='Rejected' WHERE id=$rid");
      } else {
        @mysqli_query($conn, "UPDATE device_requests SET status='Rejected' WHERE id=$rid");
      }
      $msg = 'Request rejected.';
    }
    header('Location: issues.php?msg=' . urlencode($msg ?? 'Done'));
    exit;
  } elseif ($action === 'issue_for_request') {
    $rid = intval(isset($_POST['request_id']) ? $_POST['request_id'] : 0);
    $barcode = mysqli_real_escape_string($conn, isset($_POST['barcode']) ? $_POST['barcode'] : '');
    $department = intval(isset($_POST['department']) ? $_POST['department'] : 0);
    if ($rid <= 0 || $barcode === '' || $department <= 0) {
      header('Location: issues.php?err=' . urlencode('Select department and valid barcode'));
      exit;
    }
    $rq = @mysqli_query($conn, "SELECT status FROM device_requests WHERE id=$rid");
    $rqst = ($rq && mysqli_num_rows($rq) === 1) ? mysqli_fetch_assoc($rq) : null;
    if (!$rqst) {
      header('Location: issues.php?err=' . urlencode('Request not found'));
      exit;
    }
    if (!in_array($rqst['status'], ['Approved', 'Pending'])) {
      header('Location: issues.php?err=' . urlencode('Request not approvable/issuable'));
      exit;
    }
    $dres = @mysqli_query($conn, "SELECT id,devname,status FROM devices WHERE barcode='" . $barcode . "' LIMIT 1");
    if (!$dres || mysqli_num_rows($dres) !== 1) {
      header('Location: issues.php?err=' . urlencode('Device not found'));
      exit;
    }
    $dev = mysqli_fetch_assoc($dres);
    @mysqli_query($conn, "UPDATE devices SET status='Issued', issue_status='Yes', department=" . $department . " WHERE id=" . intval($dev['id']) . " AND status='Active'");
    if (mysqli_affected_rows($conn) <= 0) {
      $cur = @mysqli_query($conn, "SELECT status FROM devices WHERE id=" . intval($dev['id']) . " LIMIT 1");
      $st = ($cur && mysqli_num_rows($cur) === 1) ? trim(mysqli_fetch_assoc($cur)['status']) : 'Unknown';
      header('Location: issues.php?err=' . urlencode('Device ' . htmlspecialchars($dev['devname']) . ' is currently ' . $st . '; cannot issue'));
      exit;
    }
    @mysqli_query($conn, "UPDATE device_requests SET status='Issued' WHERE id=$rid");
    header('Location: issues.php?msg=' . urlencode('Asset issued for request'));
    exit;
  } elseif ($action === 'issue_by_barcode') {
    $barcode = mysqli_real_escape_string($conn, isset($_POST['barcode']) ? $_POST['barcode'] : '');
    $department = intval(isset($_POST['department']) ? $_POST['department'] : 0);
    if ($barcode === '' || $department <= 0) {
      header('Location: issues.php?err=' . urlencode('Barcode and department required'));
      exit;
    }
    $dres = @mysqli_query($conn, "SELECT id,devname,status FROM devices WHERE barcode='" . $barcode . "' LIMIT 1");
    if (!$dres || mysqli_num_rows($dres) !== 1) {
      header('Location: issues.php?err=' . urlencode('Device not found'));
      exit;
    }
    $dev = mysqli_fetch_assoc($dres);
    @mysqli_query($conn, "UPDATE devices SET status='Issued', department=" . $department . " WHERE id=" . intval($dev['id']) . " AND status='Active'");
    if (mysqli_affected_rows($conn) <= 0) {
      $cur = @mysqli_query($conn, "SELECT status FROM devices WHERE id=" . intval($dev['id']) . " LIMIT 1");
      $st = ($cur && mysqli_num_rows($cur) === 1) ? trim(mysqli_fetch_assoc($cur)['status']) : 'Unknown';
      header('Location: issues.php?err=' . urlencode('Device ' . htmlspecialchars($dev['devname']) . ' is currently ' . $st . '; cannot issue'));
      exit;
    }
    header('Location: issues.php?msg=' . urlencode('Asset issued'));
    exit;
  } elseif ($action === 'return_by_barcode') {
    $barcode = mysqli_real_escape_string($conn, isset($_POST['barcode']) ? $_POST['barcode'] : '');
    if ($barcode === '') {
      header('Location: issues.php?err=' . urlencode('Barcode required'));
      exit;
    }
    $dres = @mysqli_query($conn, "SELECT id,devname,status FROM devices WHERE barcode='" . $barcode . "' LIMIT 1");
    if (!$dres || mysqli_num_rows($dres) !== 1) {
      header('Location: issues.php?err=' . urlencode('Device not found'));
      exit;
    }
    $dev = mysqli_fetch_assoc($dres);
    @mysqli_query($conn, "UPDATE devices SET status='Active', issue_status='No' WHERE id=" . intval($dev['id']) . " AND status='Issued'");
    if (mysqli_affected_rows($conn) <= 0) {
      $cur = @mysqli_query($conn, "SELECT status FROM devices WHERE id=" . intval($dev['id']) . " LIMIT 1");
      $st = ($cur && mysqli_num_rows($cur) === 1) ? trim(mysqli_fetch_assoc($cur)['status']) : 'Unknown';
      header('Location: issues.php?err=' . urlencode('Device ' . htmlspecialchars($dev['devname']) . ' is currently ' . $st . '; cannot return'));
      exit;
    }
    header('Location: issues.php?msg=' . urlencode('Asset returned'));
    exit;
  } elseif ($action === 'issue_device') {
    $device_id = intval(isset($_POST['device_id']) ? $_POST['device_id'] : 0);
    $department = intval(isset($_POST['department']) ? $_POST['department'] : 0);
    if ($device_id <= 0 || $department <= 0) {
      header('Location: issues.php?err=' . urlencode('Select device and department'));
      exit;
    }
    $dres = @mysqli_query($conn, "SELECT devname,status FROM devices WHERE id=" . $device_id . " LIMIT 1");
    if (!$dres || mysqli_num_rows($dres) !== 1) {
      header('Location: issues.php?err=' . urlencode('Device not found'));
      exit;
    }
    $dev = mysqli_fetch_assoc($dres);
    @mysqli_query($conn, "UPDATE devices SET status='Issued', issue_status='Yes', department=" . $department . " WHERE id=" . $device_id . " AND status='Active'");
    if (mysqli_affected_rows($conn) <= 0) {
      $cur = @mysqli_query($conn, "SELECT status FROM devices WHERE id=" . $device_id . " LIMIT 1");
      $st = ($cur && mysqli_num_rows($cur) === 1) ? trim(mysqli_fetch_assoc($cur)['status']) : 'Unknown';
      header('Location: issues.php?err=' . urlencode('Device ' . htmlspecialchars($dev['devname']) . ' is currently ' . $st . '; cannot issue'));
      exit;
    }
    header('Location: issues.php?msg=' . urlencode('Asset issued to department'));
    exit;
  } elseif ($action === 'start_return') {
    // Ensure returns table exists
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS device_returns (\n      id INT AUTO_INCREMENT PRIMARY KEY,\n      device_id INT NOT NULL,\n      department_id INT NULL,\n      reason TEXT NOT NULL,\n      status ENUM('Pending','Received','Rejected') NOT NULL DEFAULT 'Pending',\n      requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n      processed_at DATETIME NULL,\n      processed_by VARCHAR(100) NULL,\n      INDEX (device_id)\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    $barcode = mysqli_real_escape_string($conn, isset($_POST['barcode']) ? $_POST['barcode'] : '');
    $reason = mysqli_real_escape_string($conn, isset($_POST['reason']) ? $_POST['reason'] : '');
    if ($barcode === '' || $reason === '') {
      header('Location: issues.php?err=' . urlencode('Barcode and reason are required'));
      exit;
    }
    $dres = @mysqli_query($conn, "SELECT id, department, status FROM devices WHERE barcode='" . $barcode . "' LIMIT 1");
    if (!$dres || mysqli_num_rows($dres) !== 1) {
      header('Location: issues.php?err=' . urlencode('Device not found'));
      exit;
    }
    $dev = mysqli_fetch_assoc($dres);
    if ($dev['status'] !== 'Issued') {
      header('Location: issues.php?err=' . urlencode('Only issued devices can be returned'));
      exit;
    }
    // Upsert pending return for this device
    $exists = @mysqli_query($conn, "SELECT id FROM device_returns WHERE device_id=" . intval($dev['id']) . " AND status='Pending' LIMIT 1");
    if ($exists && mysqli_num_rows($exists) === 1) {
      $row = mysqli_fetch_assoc($exists);
      @mysqli_query($conn, "UPDATE device_returns SET reason='" . $reason . "', requested_at=CURRENT_TIMESTAMP WHERE id=" . intval($row['id']));
    } else {
      @mysqli_query($conn, "INSERT INTO device_returns (device_id, department_id, reason, status) VALUES (" . intval($dev['id']) . ", " . ($dev['department'] ? intval($dev['department']) : 'NULL') . ", '" . $reason . "', 'Pending')");
    }
    header('Location: issues.php?msg=' . urlencode('Return request recorded'));
    exit;
  } elseif ($action === 'receive_return') {
    $rid = intval(isset($_POST['return_id']) ? $_POST['return_id'] : 0);
    if ($rid <= 0) {
      header('Location: issues.php?err=' . urlencode('Invalid return ID'));
      exit;
    }
    $rr = @mysqli_query($conn, "SELECT dr.id, dr.device_id, d.devname FROM device_returns dr JOIN devices d ON dr.device_id=d.id WHERE dr.id=" . $rid . " AND dr.status='Pending' LIMIT 1");
    if (!$rr || mysqli_num_rows($rr) !== 1) {
      header('Location: issues.php?err=' . urlencode('Pending return not found'));
      exit;
    }
    $row = mysqli_fetch_assoc($rr);
    @mysqli_query($conn, "UPDATE devices SET status='Active', issue_status='No' WHERE id=" . intval($row['device_id']) . " AND status='Issued'");
    if (mysqli_affected_rows($conn) <= 0) {
      header('Location: issues.php?err=' . urlencode('Device state not valid for receiving'));
      exit;
    }
    @mysqli_query($conn, "UPDATE device_returns SET status='Received', processed_at=CURRENT_TIMESTAMP WHERE id=" . $rid);
    header('Location: issues.php?msg=' . urlencode('Return received'));
    exit;
  } elseif ($action === 'reject_return') {
    $rid = intval(isset($_POST['return_id']) ? $_POST['return_id'] : 0);
    if ($rid <= 0) {
      header('Location: issues.php?err=' . urlencode('Invalid return ID'));
      exit;
    }
    @mysqli_query($conn, "UPDATE device_returns SET status='Rejected', processed_at=CURRENT_TIMESTAMP WHERE id=" . $rid . " AND status='Pending'");
    header('Location: issues.php?msg=' . urlencode('Return rejected'));
    exit;
  }
  header('Location: issues.php');
  exit;
}

$departments = [];
$deptRes = @mysqli_query($conn, "SELECT id, deptname FROM department ORDER BY deptname");
if ($deptRes instanceof mysqli_result) {
  while ($d = mysqli_fetch_assoc($deptRes)) {
    $departments[] = $d;
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PMCAM</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bwip-js/dist/bwip-js-min.js"></script>
  <style>
    body {
      background-color: #f4f6f9;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* Sidebar */
    .sidebar {
      height: 100vh;
      background: linear-gradient(180deg, #007bff, #004aad);
      color: #fff;
      padding: 1.5rem 1rem;
      box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
      position: sticky;
      top: 0;
    }

    .sidebar h3 {
      font-weight: bold;
      text-align: center;
      margin-bottom: 2rem;
      font-size: 1.7rem;
    }

    .sidebar a {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 0.75rem 1rem;
      border-radius: 10px;
      color: #fff;
      text-decoration: none;
      transition: all 0.3s ease;
      font-size: 0.95rem;
    }

    .sidebar a:hover,
    .sidebar a.active {
      background-color: rgba(255, 255, 255, 0.15);
      transform: translateX(5px);
    }

    .content {
      padding: 2rem;
      position: relative;
    }

    .card {
      border-radius: 1rem;
      box-shadow: 0 0.125rem 0.5rem rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }

    .card-title {
      font-weight: bold;
    }

    .header {
      background-color: #fff;
      padding: 1rem 2rem;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
      margin-bottom: 2rem;
      border-radius: 0.5rem;
    }

    .radar-wrapper {
      position: relative;
      height: 50%;
      width: 100%;
      padding-bottom: 100%;
      background: radial-gradient(circle at center, #0f1626 0%, #000c1a 100%);
      border-radius: 50%;
      overflow: hidden;
      box-shadow: 0 0 20px rgba(0, 255, 255, 0.3);
    }

    .radar-sweep {
      position: absolute;
      top: 0;
      left: 50%;
      width: 2px;
      height: 100%;
      background: linear-gradient(to top, rgba(0, 255, 255, 0.6), transparent);
      transform-origin: bottom center;
      animation: sweep 5s linear infinite;
      z-index: 10;
    }

    .blip {
      position: absolute;
      width: 8px;
      height: 8px;
      background: #00ffff;
      border-radius: 50%;
      box-shadow: 0 0 8px #00ffff;
      animation: pulse 1s ease-in-out infinite;
    }

    @keyframes sweep {
      from {
        transform: rotate(0deg);
      }

      to {
        transform: rotate(360deg);
      }
    }

    @keyframes pulse {
      0% {
        transform: scale(1);
        opacity: 1;
      }

      50% {
        transform: scale(1.5);
        opacity: 0.5;
      }

      100% {
        transform: scale(1);
        opacity: 1;
      }
    }

    .pagination {
      margin-top: 15px;
      display: flex;
      justify-content: center;
      gap: 5px;
    }

    .pagination a {
      padding: 6px 12px;
      background-color: #e9ecef;
      border: 1px solid #dee2e6;
      color: #007bff;
      text-decoration: none;
      border-radius: 4px;
      font-weight: 500;
      transition: all 0.2s ease;
    }

    .pagination a:hover,
    .pagination a.active {
      background-color: #007bff;
      color: #fff;
    }
  </style>
</head>

<body>
  <div class="container-fluid">
    <div class="row">
      <!-- Sidebar -->
      <nav class="col-md-2 d-none d-md-block sidebar">
        <h3><i class="fas fa-store me-2"></i>PMCAM</h3>
        <a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="assets.php"><i class="fas fa-users-cog"></i> Manage Assets</a>
        <a href="issues.php" class="active"><i class="fas fa-microchip"></i>Manage Issues</a>
        <a href="report.php"><i class="fas fa-chart-line"></i>Reports</a>
        <a href="setting.php"><i class="fas fa-cog"></i>Settings</a>
        <a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </nav>

      <!-- Main Content -->
      <main class="col-md-10 ms-sm-auto content">
        <div class="header">
          <h2 class="mb-0">Welcome, Storekeeper</h2>
          <p class="text-muted color-danger">This is the dashboard for the storekeeper, <b class="text-danger">be sure to use it wisely</b></p>
        </div>

        <div class="modal fade" id="issueDeviceModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog">
            <form method="post" class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Issue Asset to Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="action" value="issue_device">
                <input type="hidden" name="device_id" id="issue-device-id">
                <div class="mb-3">
                  <label class="form-label">Asset</label>
                  <input type="text" id="issue-device-name" class="form-control" disabled>
                </div>
                <div class="mb-3">
                  <label class="form-label">Department</label>
                  <select name="department" class="form-select" required>
                    <option value="">Select department</option>
                    <?php foreach ($departments as $d) {
                      echo '<option value="' . intval($d['id']) . '">' . htmlspecialchars($d['deptname']) . '</option>';
                    } ?>
                  </select>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Issue</button>
              </div>
            </form>
          </div>
        </div>
        <?php if (isset($_GET['msg'])) {
          echo '<div class="alert alert-success">' . htmlspecialchars($_GET['msg']) . '</div>';
        } ?>
        <?php if (isset($_GET['err'])) {
          echo '<div class="alert alert-danger">' . htmlspecialchars($_GET['err']) . '</div>';
        } ?>

        <div class="row g-4">
          <div class="col-lg-7">
            <div class="card p-3">
              <h5 class="card-title d-flex align-items-center justify-content-between"><span><i class="fas fa-list me-2"></i>Asset Requests</span>
                <form method="get" class="d-flex align-items-center gap-2">
                  <label class="me-2">Status</label>
                  <select name="rstatus" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php $rs = isset($_GET['rstatus']) ? $_GET['rstatus'] : '';
                    $opts = ['', 'Pending', 'Approved', 'Rejected', 'Issued'];
                    foreach ($opts as $o) {
                      $sel = ($rs === $o) ? 'selected' : '';
                      echo '<option value="' . htmlspecialchars($o) . '" ' . $sel . '>' . ($o === '' ? 'All' : $o) . '</option>';
                    } ?>
                  </select>
                </form>
              </h5>
              <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white">
                  <thead class="table-light">
                    <tr>
                      <th>#</th>
                      <th>Device</th>
                      <th>Qty</th>
                      <th>Priority</th>
                      <th>Status</th>
                      <th>Requested By</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $whereRq = '';
                    if (isset($_GET['rstatus']) && $_GET['rstatus'] !== '') {
                      $s = mysqli_real_escape_string($conn, $_GET['rstatus']);
                      $whereRq = "WHERE status='" . $s . "'";
                    }
                    $rq = @mysqli_query($conn, "SELECT id, devname, quantity, priority, status, requested_by FROM device_requests $whereRq ORDER BY id DESC LIMIT 50");
                    $useMachine = false;
                    if (!$rq || mysqli_num_rows($rq) === 0) {
                      // Fallback: pull from machine_requests if device_requests empty
                      $mrq = @mysqli_query($conn, "SELECT id, machine_name, category, requested_by, status, created_at FROM machine_requests ORDER BY id DESC LIMIT 50");
                      if ($mrq && mysqli_num_rows($mrq) > 0) {
                        $useMachine = true;
                      }
                    }
                    if (!$useMachine && $rq && mysqli_num_rows($rq) > 0) {
                      $i = 1;
                      while ($r = mysqli_fetch_assoc($rq)) {
                        echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . htmlspecialchars($r['devname']) . '</td>';
                        echo '<td>' . intval($r['quantity']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['priority']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['status']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['requested_by']) . '</td>';
                        echo '<td class="text-nowrap">';
                        echo '<form method="post" class="d-inline" onsubmit="return confirm(\'Approve this request?\');">'
                          . '<input type="hidden" name="action" value="approve_request">'
                          . '<input type="hidden" name="source" value="device">'
                          . '<input type="hidden" name="request_id" value="' . intval($r['id']) . '">'
                          . '<button type="submit" class="btn btn-sm btn-outline-success me-1">Approve</button>'
                          . '</form>';
                        echo '<form method="post" class="d-inline" onsubmit="return confirm(\'Reject this request?\');">'
                          . '<input type="hidden" name="action" value="reject_request">'
                          . '<input type="hidden" name="source" value="device">'
                          . '<input type="hidden" name="request_id" value="' . intval($r['id']) . '">'
                          . '<button type="submit" class="btn btn-sm btn-outline-danger me-1">Reject</button>'
                          . '</form>';
                        echo '<button class="btn btn-sm btn-outline-primary issue-modal" data-id="' . intval($r['id']) . '" data-dev="' . htmlspecialchars($r['devname'], ENT_QUOTES) . '">Issue</button>';
                        echo '</td>';
                        echo '</tr>';
                        $i++;
                      }
                    } elseif ($useMachine) {
                      $i = 1;
                      while ($r = mysqli_fetch_assoc($mrq)) {
                        echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . htmlspecialchars($r['machine_name']) . '</td>';
                        echo '<td>-</td>';
                        echo '<td>' . htmlspecialchars($r['category'] ?? '-') . '</td>';
                        echo '<td>' . htmlspecialchars($r['status'] ?? '-') . '</td>';
                        echo '<td>' . htmlspecialchars($r['requested_by'] ?? '-') . '</td>';
                        echo '<td class="text-nowrap">';
                        // In your while loop where you display the requests
                        echo '<form method="post" class="d-inline approve-form" data-request-id="' . intval($r['id']) . '" data-source="' . ($useMachine ? 'machine' : 'device') . '">'
                          . '<input type="hidden" name="action" value="approve_request">'
                          . '<input type="hidden" name="source" value="' . ($useMachine ? 'machine' : 'device') . '">'
                          . '<input type="hidden" name="request_id" value="' . intval($r['id']) . '">'
                          . '<button type="submit" class="btn btn-sm btn-outline-success me-1">Approve</button>'
                          . '</form>';
                        echo '<form method="post" class="d-inline" onsubmit="return confirm(\'Reject this request?\');">'
                          . '<input type="hidden" name="action" value="reject_request">'
                          . '<input type="hidden" name="source" value="machine">'
                          . '<input type="hidden" name="request_id" value="' . intval($r['id']) . '">'
                          . '<button type="submit" class="btn btn-sm btn-outline-danger me-1">Reject</button>'
                          . '</form>';
                        // No Issue button for machine requests because not tied to a specific device barcode
                        echo '</td>';
                        echo '</tr>';
                        $i++;
                      }
                    } else {
                      echo "<tr><td colspan='7' class='text-center'>No requests found.</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <!-- right column placeholder (optional content can go here) -->
          <div class="col-lg-5"></div>
        </div>



        <!-- Add this new section above the Asset Requests section -->
        <div class="row g-4 mb-4">
          <div class="col-12">
            <div class="card">
              <div class="card-header bg-light">
                <h5 class="card-title mb-0"><i class="fas fa-boxes me-2"></i>Requested Assets</h5>
              </div>
              <div class="card-body">
                <div class="table-responsive">
                  <table class="table table-sm table-bordered">
                    <thead class="table-light">
                      <tr>
                        <th>#</th>
                        <th>Device</th>
                        <th>Device category</th>
                        <th>Qty</th>
                        <th>Priority</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Requested By</th>
                        <!-- <th>Department</th> -->
                        <th>Requested On</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $query = "SELECT r.*, d.deptname 
              FROM machine_requests r
              LEFT JOIN department d ON r.department_id = d.id
              WHERE r.status = 'Approved'
              ORDER BY r.created_at DESC
              LIMIT 20";

                      $approvedRequests = mysqli_query($conn, $query);

                      // Check for SQL errors
                      if (!$approvedRequests) {
                        echo '<tr><td colspan="8" class="text-center text-danger py-3">Database Error: ' . htmlspecialchars(mysqli_error($conn)) . '</td></tr>';
                      }
                      // Check if there are any rows returned
                      elseif (mysqli_num_rows($approvedRequests) > 0) {
                        $i = 1;
                        while ($req = mysqli_fetch_assoc($approvedRequests)) {
                          echo '<tr>';
                          echo '<td>' . $i . '</td>';
                          echo '<td>' . htmlspecialchars($req['machine_name'] ?? 'N/A') . '</td>';
                          echo '<td>' . htmlspecialchars($req['category'] ?? '-') . '</td>';
                          echo '<td>' . htmlspecialchars($req['quantity']) ?? '-' . '</td>';
                          echo '<td>' . htmlspecialchars($req['priority'] ?? '-') . '</td>';
                          echo '<td>' . htmlspecialchars($req['reason'] ?? '-') . '</td>';
                          echo '<td><span class="badge bg-success">' . htmlspecialchars($req['status'] ?? 'N/A') . '</span></td>';
                          echo '<td>' . htmlspecialchars($req['requested_by'] ?? 'N/A') . '</td>';
                          // echo '<td>' . htmlspecialchars($req['deptname'] ?? 'N/A') . '</td>';
                          echo '<td>' . date('M d, Y', strtotime($req['created_at'] ?? 'now')) . '</td>';
                          echo '</tr>';
                          $i++;
                        }
                      } else {
                        // Let's check if there are any machine requests at all
                        $check = mysqli_query($conn, "SELECT COUNT(*) as total FROM machine_requests");
                        $total = mysqli_fetch_assoc($check)['total'] ?? 0;

                        if ($total > 0) {
                          echo '<tr><td colspan="8" class="text-center text-warning py-3">No approved machine requests found. There are ' . $total . ' requests with other statuses.</td></tr>';
                        } else {
                          echo '<tr><td colspan="8" class="text-center text-muted py-3">No machine requests found in the system.</td></tr>';
                        }
                      }
                      ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- full width row for two equal cards: Search and Returned -->
        <div class="row g-4 mt-2">
          <div class="col-lg-6">
            <div class="card p-3 mb-3">
              <h5 class="card-title"><i class="fas fa-magnifying-glass me-2"></i>Search Assets to Issue</h5>
              <form method="get" class="row g-2 mb-2">
                <div class="col-8"><input name="q" value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>" class="form-control" placeholder="Search name or barcode..."></div>
                <div class="col-4"><button class="btn btn-outline-secondary w-100" type="submit">Search</button></div>
              </form>
              <?php
              if (isset($_GET['q']) && $_GET['q'] !== '') {
                $q = mysqli_real_escape_string($conn, $_GET['q']);
                $sr = @mysqli_query($conn, "SELECT d.id, d.devname, d.barcode, d.status, dp.deptname FROM devices d LEFT JOIN department dp ON d.department=dp.id WHERE (d.devname LIKE '%$q%' OR d.barcode LIKE '%$q%') AND d.status='Active' ORDER BY d.id DESC LIMIT 50");
                echo '<div class="table-responsive">';
                echo '<table class="table table-sm table-bordered bg-white">';
                echo '<thead class="table-light"><tr><th>#</th><th>Name</th><th>Barcode</th><th>Current Dept</th><th></th></tr></thead><tbody>';
                if ($sr && mysqli_num_rows($sr) > 0) {
                  $i = 1;
                  while ($a = mysqli_fetch_assoc($sr)) {
                    echo '<tr>';
                    echo '<td>' . $i . '</td>';
                    echo '<td>' . htmlspecialchars($a['devname']) . '</td>';
                    $bc = htmlspecialchars($a['barcode']);
                    $bcBtn = $bc !== '' ? '<button type="button" class="btn btn-sm btn-outline-secondary view-bc" data-barcode="' . htmlspecialchars($a['barcode'], ENT_QUOTES) . '" data-name="' . htmlspecialchars($a['devname'], ENT_QUOTES) . '">View</button>' : '';
                    echo '<td>' . $bc . ($bcBtn ? ' <span class="ms-2">' . $bcBtn . '</span>' : '') . '</td>';
                    echo '<td>' . htmlspecialchars($a['deptname'] ?: '-') . '</td>';
                    echo '<td class="text-nowrap">'
                      . '<button type="button" class="btn btn-sm btn-outline-success issue-device-modal"'
                      . ' data-id="' . intval($a['id']) . '"'
                      . ' data-name="' . htmlspecialchars($a['devname'], ENT_QUOTES) . '">Issue</button>'
                      . '</td>';
                    echo '</tr>';
                    $i++;
                  }
                } else {
                  echo '<tr><td colspan="5" class="text-center">No matching active assets.</td></tr>';
                }
                echo '</tbody></table></div>';
              }
              ?>
            </div>
          </div>

          <div class="col-lg-6">
            <div class="card p-3 mb-3">
              <?php $ret_count = 0;
              $rcq = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_returns WHERE status='Received'");
              if ($rcq && ($rc = mysqli_fetch_assoc($rcq))) {
                $ret_count = intval($rc['c']);
              } ?>
              <h5 class="card-title"><i class="fas fa-clipboard-check me-2"></i>Returned Assets <span class="badge bg-secondary"><?php echo $ret_count; ?></span></h5>
              <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white">
                  <thead class="table-light">
                    <tr>
                      <th>#</th>
                      <th>Name</th>
                      <th>Barcode</th>
                      <th>Department</th>
                      <th>Received At</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $ret = @mysqli_query($conn, "SELECT dr.id, d.devname, d.barcode, dep.deptname, dr.processed_at FROM device_returns dr JOIN devices d ON dr.device_id=d.id LEFT JOIN department dep ON d.department=dep.id WHERE dr.status='Received' ORDER BY dr.processed_at DESC LIMIT 50");
                    if ($ret && mysqli_num_rows($ret) > 0) {
                      $i = 1;
                      while ($r = mysqli_fetch_assoc($ret)) {
                        echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . htmlspecialchars($r['devname']) . '</td>';
                        $bc2 = htmlspecialchars($r['barcode']);
                        $bcBtn2 = $bc2 !== '' ? '<button type="button" class="btn btn-sm btn-outline-secondary view-bc" data-barcode="' . htmlspecialchars($r['barcode'], ENT_QUOTES) . '" data-name="' . htmlspecialchars($r['devname'], ENT_QUOTES) . '">View</button>' : '';
                        echo '<td>' . $bc2 . ($bcBtn2 ? ' <span class="ms-2">' . $bcBtn2 . '</span>' : '') . '</td>';
                        echo '<td>' . htmlspecialchars($r['deptname'] ?: '-') . '</td>';
                        echo '<td>' . htmlspecialchars($r['processed_at']) . '</td>';
                        echo '</tr>';
                        $i++;
                      }
                    } else {
                      echo "<tr><td colspan='5' class='text-center'>No returned assets.</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4 mt-2">
          <div class="col-lg-6">
            <div class="card p-3 mb-3">
              <?php $pen_count = 0;
              $pcq = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_returns WHERE status='Pending'");
              if ($pcq && ($pc = mysqli_fetch_assoc($pcq))) {
                $pen_count = intval($pc['c']);
              } ?>
              <h5 class="card-title"><i class="fas fa-hourglass-half me-2"></i>Pending Returns <span class="badge bg-secondary"><?php echo $pen_count; ?></span></h5>
              <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white">
                  <thead class="table-light">
                    <tr>
                      <th>#</th>
                      <th>Name</th>
                      <th>Barcode</th>
                      <th>Department</th>
                      <th>Returned At</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $pen = @mysqli_query($conn, "SELECT dr.id, d.devname, d.barcode, dep.deptname, dr.processed_at FROM device_returns dr JOIN devices d ON dr.device_id=d.id LEFT JOIN department dep ON d.department=dep.id WHERE dr.status='Pending' ORDER BY dr.processed_at DESC LIMIT 50");
                    if ($pen && mysqli_num_rows($pen) > 0) {
                      $i = 1;
                      while ($p = mysqli_fetch_assoc($pen)) {
                        echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . htmlspecialchars($p['devname']) . '</td>';
                        echo '<td>' . htmlspecialchars($p['barcode']) . '</td>';
                        echo '<td>' . htmlspecialchars($p['deptname'] ?: '-') . '</td>';
                        echo '<td>' . htmlspecialchars($p['processed_at']) . '</td>';
                        echo '<td class="text-nowrap">'
                          . '<form method="post" class="d-inline">'
                          . '<input type="hidden" name="action" value="receive_return">'
                          . '<input type="hidden" name="return_id" value="' . intval($p['id']) . '">'
                          . '<button type="submit" class="btn btn-sm btn-outline-success me-1">Receive</button>'
                          . '</form>'
                          . '<form method="post" class="d-inline">'
                          . '<input type="hidden" name="action" value="reject_return">'
                          . '<input type="hidden" name="return_id" value="' . intval($p['id']) . '">'
                          . '<button type="submit" class="btn btn-sm btn-outline-danger me-1">Reject</button>'
                          . '</form>'
                          . '</td>';
                        echo '</tr>';
                        $i++;
                      }
                    } else {
                      echo "<tr><td colspan='6' class='text-center'>No pending returns.</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="card p-3 mt-4">
          <h5 class="card-title"><i class="fas fa-box-open me-2"></i>Currently Issued</h5>
          <div class="table-responsive">
            <table class="table table-sm table-bordered bg-white">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Department</th>
                  <th>Barcode</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $qi = @mysqli_query($conn, "SELECT devices.devname, devices.barcode, devices.status, department.deptname FROM devices JOIN department ON devices.department=department.id WHERE devices.issue_status='yes' ORDER BY devices.id DESC LIMIT 100");
                if ($qi && mysqli_num_rows($qi) > 0) {
                  $i = 1;
                  while ($d = mysqli_fetch_assoc($qi)) {
                    echo '<tr>';
                    echo '<td>' . $i . '</td>';
                    echo '<td>' . htmlspecialchars($d['devname']) . '</td>';
                    echo '<td>' . htmlspecialchars($d['deptname']) . '</td>';
                    echo '<td>' . htmlspecialchars($d['barcode']) . '</td>';
                    echo '<td>' . htmlspecialchars($d['status']) . '</td>';
                    echo '</tr>';
                    $i++;
                  }
                } else {
                  echo "<tr><td colspan='5' class='text-center'>No issued assets.</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>


        <div class="modal fade" id="issueRequestModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog">
            <form method="post" class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Issue Asset for Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="action" value="issue_for_request">
                <input type="hidden" name="request_id" id="issue-request-id">
                <div class="mb-3">
                  <label class="form-label">Request</label>
                  <input type="text" id="issue-request-name" class="form-control" disabled>
                </div>
                <div class="mb-3">
                  <label class="form-label">Asset Barcode</label>
                  <input type="text" name="barcode" class="form-control" placeholder="Scan barcode" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Department</label>
                  <select name="department" class="form-select" required>
                    <option value="">Select department</option>
                    <?php foreach ($departments as $d) {
                      echo '<option value="' . intval($d['id']) . '">' . htmlspecialchars($d['deptname']) . '</option>';
                    } ?>
                  </select>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Issue</button>
              </div>
            </form>
          </div>
        </div>

        <script>
          document.querySelectorAll('.issue-modal').forEach(function(btn) {
            btn.addEventListener('click', function() {
              const id = btn.getAttribute('data-id');
              const dev = btn.getAttribute('data-dev');
              document.getElementById('issue-request-id').value = id;
              document.getElementById('issue-request-name').value = dev;
              const m = new bootstrap.Modal(document.getElementById('issueRequestModal'));
              m.show();
            });
          });

          document.querySelectorAll('.issue-device-modal').forEach(function(btn) {
            btn.addEventListener('click', function() {
              const id = btn.getAttribute('data-id');
              const name = btn.getAttribute('data-name');
              document.getElementById('issue-device-id').value = id;
              document.getElementById('issue-device-name').value = name;
              const m = new bootstrap.Modal(document.getElementById('issueDeviceModal'));
              m.show();
            });
          });
        </script>
        <script>
          document.addEventListener('DOMContentLoaded', function() {
            // Handle approve form submission
            document.querySelectorAll('.approve-form').forEach(form => {
              form.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const requestId = this.dataset.requestId;
                const source = this.dataset.source;
                const row = this.closest('tr');

                // Show loading state
                const originalText = this.querySelector('button').innerHTML;
                this.querySelector('button').innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Approving...';
                this.querySelector('button').disabled = true;

                fetch('', {
                    method: 'POST',
                    body: formData
                  })
                  .then(response => response.text())
                  .then(() => {
                    // Remove the approved row from the table
                    row.style.backgroundColor = '#d4edda'; // Light green background
                    setTimeout(() => {
                      row.remove();

                      // If no more rows, show a message
                      const tbody = row.parentNode;
                      if (tbody.querySelectorAll('tr').length === 0) {
                        const colCount = document.querySelector('table thead th').parentElement.children.length;
                        tbody.innerHTML = `<tr><td colspan="${colCount}" class="text-center text-muted py-3">No pending requests found</td></tr>`;
                      }
                    }, 500);
                  })
                  .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while approving the request');
                    // Reset button state
                    const button = this.querySelector('button');
                    button.innerHTML = originalText;
                    button.disabled = false;
                  });
              });
            });
          });
        </script>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
      </main>
    </div>
  </div>
</body>

</html>