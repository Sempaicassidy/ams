<?php
 include '../../../config/config.php';
 if (session_status() === PHP_SESSION_NONE) { session_start(); }
 // Determine logged-in user's department (if available)
 $staffDeptId = null;
 if (isset($_SESSION['username'])) {
   $u = $_SESSION['username'];
   if ($stmtDept = $conn->prepare("SELECT department FROM users WHERE username = ? LIMIT 1")) {
     $stmtDept->bind_param("s", $u);
     if ($stmtDept->execute()) {
       $resDept = $stmtDept->get_result();
       if ($resDept && $rowDept = $resDept->fetch_assoc()) {
         $staffDeptId = (int)$rowDept['department'];
       }
     }
     $stmtDept->close();
   }
 }
 // Fetch devices filtered by staff department if available
 $devices = [];
 if (!empty($staffDeptId)) {
   if ($stmtDev = $conn->prepare("SELECT * FROM devices WHERE department = ? ORDER BY devname")) {
     $stmtDev->bind_param("i", $staffDeptId);
     if ($stmtDev->execute()) {
       $resDev = $stmtDev->get_result();
       if ($resDev && $resDev->num_rows > 0) {
         while ($row = $resDev->fetch_assoc()) { $devices[] = $row; }
       }
     }
     $stmtDev->close();
   }
 }
 // Fallback to all devices if none found for department
 if (empty($devices)) {
   $sql = "SELECT * FROM devices ORDER BY devname";
   $result = $conn->query($sql);
   if ($result && $result->num_rows > 0) {
     while ($row = $result->fetch_assoc()) { $devices[] = $row; }
   }
 }
 
 $issue_types = [];
$res_types = $conn->query("SELECT * FROM issue_types ORDER BY name ASC");
if ($res_types && $res_types->num_rows > 0) {
  while ($row = $res_types->fetch_assoc()) {
    $issue_types[] = $row;
  }
}
 
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PMCAMS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background-color: #eef2f7;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* Sidebar base styling */
    .sidebar {
      background: rgb(62, 133, 204);
      color: #ffffff;
      padding: 1rem;
      width: 210px;
      transition: transform 0.25s ease, box-shadow 0.25s ease;
      z-index: 1030;
      min-height: 100vh; /* make it full-height */
    }

    /* Desktop: keep sidebar sticky */
    @media (min-width: 768px) {
      .sidebar { position: sticky; top: 0; }
      .with-sidebar .content-area { padding-left: 0; }
    }

    /* Mobile: make sidebar offcanvas-style */
    @media (max-width: 767.98px) {
      .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        transform: translateX(-100%);
        box-shadow: 0 0 0 rgba(0,0,0,0);
      }
      .sidebar.open {
        transform: translateX(0);
        box-shadow: 0 0 20px rgba(0,0,0,0.25);
      }
      /* Ensure content spans full width on mobile */
      .content-area {
        padding-left: 0 !important;
      }
    }

    /* Medical document-style page */
    .doc-page {
      background: #ffffff;
      border-radius: 12px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.08);
      padding: 2rem;
      border: 1px solid #e9ecef;
    }
    .doc-page .section-title {
      font-weight: 700;
      border-left: 4px solid #3e85cc;
      padding-left: 0.6rem;
      margin: 1.5rem 0 1rem;
      color: #334155;
    }
    .doc-page .meta {
      font-size: 0.9rem;
      color: #6b7280;
    }

    .sidebar h3 {
      font-size: 1.6rem;
      font-weight: bold;
    }

    .sidebar a {
      display: block;
      color: #ffffff;
      padding: 0.75rem 0.5rem;
      text-decoration: none;
      transition: all 0.2s ease;
    }

    .sidebar a:hover,
    .sidebar a.active {
      color: #fff;
      background: #495057;
      border-radius: 5px;
    }

    .header {
      background-color: #fff;
      padding: 1rem 2rem;
      border-bottom: 1px solid #dee2e6;
    }

    .card {
      border-radius: 1rem;
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
      transition: 0.3s ease;
    }

    .card:hover {
      transform: scale(1.01);
    }
  </style>
</head>

<body>
  
  <div class="container-fluid with-sidebar">
    <div class="row min-vh-100">
      <!-- Sidebar -->
      <div class="col-md-2 sidebar">
        <h3><i class="fas fa-user-nurse me-2"></i>Staff Panel</h3>
        <a href="#" class="active"><i class="fas fa-home me-2"></i>Dashboard</a>
        <a href="#" data-bs-toggle="modal" data-bs-target="#requestDeviceModal"><i class="fas fa-plus-circle me-2" ></i>Request New Device</a>
        <!-- <a href="#" data-bs-toggle="modal" data-bs-target="#returnModal"><i class="fas fa-undo me-2"></i>Return Device</a> -->
        <a href="#"><i class="fas fa-cog me-2"></i>Settings</a>
        <a href="#"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
      </div>

      <!-- Main Content -->
      <div class="col-md-10 content-area">
        <div class="header d-flex align-items-center justify-content-between">
          <div>
            <h4 class="mb-0">Welcome, Staff Member</h4>
            <p class="text-muted mb-0">This is a dashboard for staff, <b class="text-danger">be sure to use it wisely</b></p>
          </div>
          <div class="d-flex gap-2">
           
            <button id="sidebarToggle" class="btn btn-outline-primary d-md-none" type="button" aria-label="Toggle sidebar">
              <i class="fas fa-bars"></i>
            </button>
          </div>
        </div>

        <div class="doc-page mt-3">
        <?php if (isset($_GET['success']) && $_GET['success'] === 'request_submitted'): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            Request submitted successfully.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php elseif (isset($_GET['success']) && $_GET['success'] === 'return_requested'): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            Return request recorded.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php elseif (isset($_GET['error'])): ?>
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
          Failed to submit request. Please check the form and try again.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>
        <div class="container mt-2">
          <div class="row g-4">
            <div class="col-md-4">
              <div class="card p-3">
                <h6 class="text-primary"><i class="fas fa-tasks"></i>Total devices</h6>
                <h3><?php 
                $totalDevices = 0;
                if (!empty($staffDeptId)) {
                  if ($stmtCnt = $conn->prepare("SELECT COUNT(*) AS total FROM devices WHERE department = ?")) {
                    $stmtCnt->bind_param("i", $staffDeptId);
                    if ($stmtCnt->execute()) {
                      $resCnt = $stmtCnt->get_result();
                      if ($resCnt && $rowCnt = $resCnt->fetch_assoc()) {
                        $totalDevices = (int)$rowCnt['total'];
                      }
                    }
                    $stmtCnt->close();
                  }
                }
                if ($totalDevices === 0) {
                  $resAll = $conn->query("SELECT COUNT(*) AS total FROM devices");
                  if ($resAll && $rAll = $resAll->fetch_assoc()) {
                    $totalDevices = (int)$rAll['total'];
                  }
                }
                echo $totalDevices;
                ?></h3>
              </div>
            </div>
            <div class="col-md-4">
              <div class="card p-3">
                <h6 class="text-success"><i class="fas fa-check-circle"></i> Issues devices</h6>
                <h3><?php 
                  $issues = 0;
                  $staffUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
                  if ($staffUserId > 0) {
                    // Try legacy 'isues' first
                    $sqlDone = "SELECT COUNT(*) AS c FROM isues WHERE reportedby = ? AND (status='complete' OR status='completed' OR status='resolved' OR status='closed')";
                    $stmt = $conn->prepare($sqlDone);
                    if ($stmt) {
                      $stmt->bind_param("i", $staffUserId);
                      if ($stmt->execute()) {
                        $res = $stmt->get_result();
                        if ($res && $r = $res->fetch_assoc()) {
                          $issues = (int)($r['c'] ?? 0);
                        }
                      }
                      $stmt->close();
                    } else {
                      // Fallback to 'issues' table name
                      $sqlDone2 = "SELECT COUNT(*) AS c FROM issues WHERE reportedby = ? AND (status='complete' OR status='completed' OR status='resolved' OR status='closed')";
                      $stmt2 = $conn->prepare($sqlDone2);
                      if ($stmt2) {
                        $stmt2->bind_param("i", $staffUserId);
                        if ($stmt2->execute()) {
                          $res2 = $stmt2->get_result();
                          if ($res2 && $r2 = $res2->fetch_assoc()) {
                            $issues = (int)($r2['c'] ?? 0);
                          }
                        }
                        $stmt2->close();
                      }
                    }
                  }
                  echo $issues;
                ?></h3>
              </div>
            </div>
            <div class="col-md-4">
              <div class="card p-3">
                <h6 class="text-danger"><i class="fas fa-exclamation-circle"></i> Pending issues</h6>
                <h3><?php 
                  $pending = 0;
                  $staffUserId2 = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
                  if ($staffUserId2 > 0) {
                    // Prefer legacy 'isues' table if available
                    $sqlPend = "SELECT COUNT(*) AS c FROM isues WHERE reportedby = ? AND (status IS NULL OR status = '' OR status NOT IN ('complete','completed','resolved','closed'))";
                    $stmtP = $conn->prepare($sqlPend);
                    if ($stmtP) {
                      $stmtP->bind_param("i", $staffUserId2);
                      if ($stmtP->execute()) {
                        $resP = $stmtP->get_result();
                        if ($resP && $rp = $resP->fetch_assoc()) {
                          $pending = (int)($rp['c'] ?? 0);
                        }
                      }
                      $stmtP->close();
                    } else {
                      // Fallback to 'issues' table name
                      $sqlPend2 = "SELECT COUNT(*) AS c FROM issues WHERE reportedby = ? AND (status IS NULL OR status = '' OR status NOT IN ('complete','completed','resolved','closed'))";
                      $stmtP2 = $conn->prepare($sqlPend2);
                      if ($stmtP2) {
                        $stmtP2->bind_param("i", $staffUserId2);
                        if ($stmtP2->execute()) {
                          $resP2 = $stmtP2->get_result();
                          if ($resP2 && $rp2 = $resP2->fetch_assoc()) {
                            $pending = (int)($rp2['c'] ?? 0);
                          }
                        }
                        $stmtP2->close();
                      }
                    }
                  }
                  echo $pending;
                ?></h3>
              </div>
            </div>
          </div>

          <!-- Devices table with action to open issue modal -->
          <div class="row mt-4">
            <div class="col-12">
              <div class="card p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <h6 class="mb-0"><i class="fas fa-desktop"></i> Devices</h6>
                  <small class="text-muted">Click Action to report an issue</small>
                </div>
                <div class="table-responsive">
                  <table class="table table-striped align-middle mb-0">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Machine name</th>
                      <th>machine Model</th>
                      <th>Machine serial number</th>
                      <th>manufacture</th>
                      <th>user manual</th>
                     <th>Handling manual</th>
                     <th>Barcode</th>
                     <th>Action</th>
                    </thead>
                    <tbody>
                    <?php foreach ($devices as $device): ?>
                    <tr>
                      <td><?php echo $device['id']; ?></td>
                      <td><?php echo $device['devname']; ?></td>
                      <td><?php echo $device['model']; ?></td>   
                      <td><?php echo $device['serialnumber']; ?></td>
                      <td><?php echo $device['manufacture']; ?></td>
                      <td>
                        <?php 
                          $umPath = (string)($device['usermanual'] ?? '');
                          $umName = $umPath !== '' ? pathinfo($umPath, PATHINFO_FILENAME) : '';
                          if ($umPath !== '' && $umName !== '') {
                            echo '<button type="button" class="btn btn-link p-0 btn-view-pdf" data-file="'.htmlspecialchars($umPath).'" title="Open User Manual">'.htmlspecialchars($umName).'</button>';
                          } else {
                            echo '<span class="text-muted">—</span>';
                          }
                        ?>
                      </td>
                      <td>
                        <?php 
                          $hmPath = (string)($device['handlingmanual'] ?? '');
                          $hmName = $hmPath !== '' ? pathinfo($hmPath, PATHINFO_FILENAME) : '';
                          if ($hmPath !== '' && $hmName !== '') {
                            echo '<button type="button" class="btn btn-link p-0 btn-view-pdf" data-file="'.htmlspecialchars($hmPath).'" title="Open Handling Manual">'.htmlspecialchars($hmName).'</button>';
                          } else {
                            echo '<span class="text-muted">—</span>';
                          }
                        ?>
                      </td>
                      <td>
                        <?php 
                          $barcodeVal = '';
                          if (isset($device['barcode']) && $device['barcode'] !== '') {
                            $barcodeVal = (string)$device['barcode'];
                          } else if (isset($device['serialnumber'])) {
                            $barcodeVal = (string)$device['serialnumber'];
                          }
                        ?>
                        <?php if ($barcodeVal !== ''): ?>
                          <button type="button" class="btn btn-sm btn-outline-secondary btn-view-barcode" 
                            data-devname="<?php echo htmlspecialchars($device['devname']); ?>"
                            data-barcode="<?php echo htmlspecialchars($barcodeVal); ?>">
                            View
                          </button>
                        <?php else: ?>
                          <span class="text-muted">—</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <div class="btn-group" role="group">
                          <button type="button" class="btn btn-primary" title="Report Issue" data-bs-toggle="modal" data-bs-target="#issueModal<?php echo $device['id']; ?>">
                            <i class="fas fa-exclamation-circle"></i>
                          </button>
                          <button type="button" class="btn btn-outline-success btn-request-device" title="Request Device"
                            data-devname="<?php echo htmlspecialchars($device['devname']); ?>"
                            data-model="<?php echo htmlspecialchars($device['model']); ?>"
                            data-manufacturer="<?php echo htmlspecialchars($device['manufacture']); ?>">
                            <i class="fas fa-plus"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
<!-- ... -->
              </div>
            </div>
          </div>
        </div> <!-- /.container -->
        </div> <!-- /.doc-page -->
<!-- Issue Modal -->
<?php foreach ($devices as $device): ?>
<div class="modal fade" id="issueModal<?php echo $device['id']; ?>" tabindex="-1" aria-labelledby="issueModalLabel<?php echo $device['id']; ?>" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="issueModalLabel<?php echo $device['id']; ?>">Report an Issue</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form action="../../../processors/submit_issue.php" method="post">
          <input type="hidden" name="device_id" value="<?php echo $device['id']; ?>">
          <input type="text" value="<?php echo htmlspecialchars($device['devname']); ?>" class="form-control mb-2" disabled>

          <div class="mb-3">
            <label class="form-label">Issue Description</label>
            <textarea class="form-control" name="issue_description" rows="3" required></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">Issue Type</label>
            <select class="form-select" name="issuetype" required>
              <option value="">Select an issue type</option>
              <?php if (!empty($issue_types)) { foreach ($issue_types as $t): ?>
                <option value="<?php echo htmlspecialchars($t['name']); ?>"><?php echo htmlspecialchars($t['name']); ?></option>
              <?php endforeach; } else { ?>
                <option value="General">General</option>
                <option value="Hardware">Hardware</option>
                <option value="Software">Software</option>
              <?php } ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Issue Priority</label>
            <select class="form-select" name="issuepriority" required>
              <option value="">Select an issue priority</option>
              <option value="Low">Low</option>
              <option value="Medium">Medium</option>
              <option value="High">High</option>
            </select>
          </div>

          <button type="submit" class="btn btn-primary">Submit</button>
        </form>
      </div>
    </div>
  </div>
  
</div>
<?php endforeach; ?>
<!-- Request New Device Modal -->
<div class="modal fade" id="requestDeviceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-light">
        <h5 class="modal-title fw-bold">
          <i class="fas fa-plus-circle me-2 text-primary"></i>Request New Device
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <div class="modal-body p-4">
     <form action="../../../processors/request_device.php" method="post" class="needs-validation" novalidate>
  <div class="row g-4">
    <!-- Device Info -->
    <div class="col-md-6">
      <div class="form-floating">
        <input type="text" class="form-control" id="machine_name" name="machine_name" placeholder="Device Name" required>
        <label for="machine_name">Device Name</label>
        <div class="invalid-feedback">Please provide a device name.</div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-floating">
        <input type="text" class="form-control" id="category" name="category" placeholder="Category" required>
        <label for="category">Category</label>
        <div class="invalid-feedback">Please provide a category.</div>
      </div>
    </div>

    <!-- Quantity & Department -->
    <div class="col-md-3">
      <div class="form-floating">
        <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="1" required>
        <label for="quantity">Quantity</label>
        <div class="invalid-feedback">Please enter quantity.</div>
      </div>
    </div>
    <div class="col-md-5">
      <div class="form-floating">
        <select class="form-select" id="department_id" name="department_id" required>
          <option value="" selected disabled>Select Department</option>
          <?php
          $departments = mysqli_query($conn, "SELECT id, deptname FROM department ORDER BY deptname ASC");
          while ($d = mysqli_fetch_assoc($departments)) {
              echo '<option value="' . intval($d['id']) . '">' . htmlspecialchars($d['deptname']) . '</option>';
          }
          ?>
        </select>
        <label for="department_id">Department</label>
        <div class="invalid-feedback">Please select a department.</div>
      </div>
    </div>

    <!-- Reason -->
    <div class="col-12">
      <div class="form-floating">
        <textarea class="form-control" id="reason" name="reason" placeholder="Reason for Request" style="height:100px" required></textarea>
        <label for="reason">Reason for Request</label>
        <div class="invalid-feedback">Please provide a reason.</div>
      </div>
    </div>
  </div>

  <div class="mt-4 d-flex justify-content-end gap-2">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="btn btn-primary">Submit Request</button>
  </div>
</form>

      </div>
    </div>
  </div>
</div>

<!-- Add this script for form validation -->
<script>
// Form validation
(function () {
  'use strict'
  const forms = document.querySelectorAll('.needs-validation')
  Array.from(forms).forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault()
        event.stopPropagation()
      }
      form.classList.add('was-validated')
    }, false)
  })
})()
// Add this before form submission
document.querySelector('form').addEventListener('submit', function(e) {
    e.preventDefault();
    console.log('Form data:', new FormData(this));
    this.submit();
});
</script>
<!-- Request Status Section -->
<div class="card mt-4">
    <div class="card-header bg-light">
        <h5 class="mb-0"><i class="fas fa-history me-2"></i>My Requests</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Device</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Requested On</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $user_id = $_SESSION['user_id'] ?? 0;
                    $query = "SELECT r.*, d.deptname 
                             FROM machine_requests r
                             LEFT JOIN department d ON r.department_id = d.id
                             WHERE r.requested_by = ? 
                             ORDER BY r.created_at DESC";
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, 's', $_SESSION['username']);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    
                    $count = 1;
                    while ($request = mysqli_fetch_assoc($result)) {
                        $status_class = [
                            'Pending' => 'bg-warning',
                            'Approved' => 'bg-success',
                            'Rejected' => 'bg-danger',
                            'Completed' => 'bg-info'
                        ][$request['status']] ?? 'bg-secondary';
                        ?>
                        <tr>
                            <td><?php echo $count++; ?></td>
                            <td><?php echo htmlspecialchars($request['machine_name']); ?></td>
                            <td><?php echo htmlspecialchars($request['category']); ?></td>
                            <td><?php echo $request['quantity']; ?></td>
                            <td><?php echo htmlspecialchars($request['deptname'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="badge <?php echo $status_class; ?>">
                                    <?php echo $request['status']; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($request['created_at'])); ?></td>
                        </tr>
                        <?php
                    }
                    
                    if (mysqli_num_rows($result) === 0) {
                        echo '<tr><td colspan="7" class="text-center">No requests found.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add some CSS for the status badges -->
<style>
.badge {
    padding: 0.5em 0.75em;
    font-weight: 500;
    text-transform: capitalize;
}
</style>
<script>
// Reset form when modal is closed
document.getElementById('requestDeviceModal').addEventListener('hidden.bs.modal', function () {
    this.querySelector('form').reset();
});
</script>
<!-- Return Device Modal -->
<!-- <div class="modal fade" id="returnModal" tabindex="-1" aria-labelledby="returnModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="../../../processors/returns.php" method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="returnModalLabel">Return Device</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="start_return">
          <div class="mb-3">
            <label class="form-label" for="ret_barcode">Device Barcode</label>
            <input type="text" class="form-control" id="ret_barcode" name="barcode" placeholder="Scan or enter barcode" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="ret_reason">Reason</label>
            <textarea class="form-control" id="ret_reason" name="reason" rows="3" placeholder="Reason for return" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Submit Return</button>
        </div>
      </form>
    </div>
  </div>
</div> -->

<!-- PDF Viewer Modal -->
<div class="modal fade" id="pdfViewerModal" tabindex="-1" aria-labelledby="pdfViewerModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="pdfViewerModalLabel">Document Viewer</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" style="height: 80vh;">
        <iframe id="pdfFrame" src="" style="width:100%; height:100%; border:0;" title="Manual Viewer"></iframe>
      </div>
    </div>
  </div>
  </div>

<!-- Barcode Viewer Modal -->
<div class="modal fade" id="barcodeModal" tabindex="-1" aria-labelledby="barcodeModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="barcodeModalLabel">Device Barcode</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <div class="mb-2 fw-semibold" id="barcodeDeviceName"></div>
        <svg id="barcodeSvg"></svg>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" id="printBarcodeBtn">Print</button>
      </div>
    </div>
  </div>
  </div>

<script>
  // Toggle sidebar for small screens (one-time)
  (function(){
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');
    if (toggleBtn && sidebar) {
      toggleBtn.addEventListener('click', function(){
        sidebar.classList.toggle('open');
        if (sidebar.classList.contains('open')) { document.body.style.overflow = 'hidden'; }
        else { document.body.style.overflow = ''; }
      });
      document.addEventListener('click', function(e){
        const isClickInside = sidebar.contains(e.target) || (toggleBtn && toggleBtn.contains(e.target));
        if (!isClickInside && sidebar.classList.contains('open')) {
          sidebar.classList.remove('open');
          document.body.style.overflow = '';
        }
      });
    }
  })();
</script>

<script>
  (function(){
    // Prefill Request modal from devices table
    const requestButtons = document.querySelectorAll('.btn-request-device');
    const modalEl = document.getElementById('requestDeviceModal');
    const devnameInput = document.getElementById('req_devname');
    const modelInput = document.getElementById('req_model');
    const manufacturerInput = document.getElementById('req_manufacturer');
    const quantityInput = document.getElementById('req_quantity');
    const prioritySelect = document.getElementById('req_priority');
    const justification = document.getElementById('req_justification');

    requestButtons.forEach(btn => {
      btn.addEventListener('click', () => {
        const devname = btn.getAttribute('data-devname') || '';
        const model = btn.getAttribute('data-model') || '';
        const manufacturer = btn.getAttribute('data-manufacturer') || '';
        if (devnameInput) devnameInput.value = devname;
        if (modelInput) modelInput.value = model;
        if (manufacturerInput) manufacturerInput.value = manufacturer;
        if (quantityInput) quantityInput.value = 1;
        if (prioritySelect) prioritySelect.value = '';
        if (justification) justification.value = '';
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
      });
    });
  })();
</script>

<script>
  (function(){
    // Open PDF viewer when clicking on manual buttons
    document.addEventListener('click', function(e){
      const btn = e.target.closest('.btn-view-pdf');
      if (!btn) return;
      const file = btn.getAttribute('data-file');
      const frame = document.getElementById('pdfFrame');
      if (file && frame) {
        // If file is an http(s) URL, load directly; otherwise, route via secure viewer endpoint
        const isHttp = /^https?:\/\//i.test(file);
        const viewerUrl = isHttp ? file : '../../../processors/view_file.php?path=' + encodeURIComponent(file);
        frame.src = viewerUrl;
        const modalEl = document.getElementById('pdfViewerModal');
        if (modalEl) {
          const modal = new bootstrap.Modal(modalEl);
          modal.show();
        }
      }
    });
  })();
 </script>

<script>
  (function(){
    // Handle barcode preview
    document.addEventListener('click', function(e){
      const btn = e.target.closest('.btn-view-barcode');
      if (!btn) return;
      const code = btn.getAttribute('data-barcode') || '';
      const name = btn.getAttribute('data-devname') || '';
      const svg = document.getElementById('barcodeSvg');
      const nameEl = document.getElementById('barcodeDeviceName');
      if (nameEl) nameEl.textContent = name;
      if (svg && typeof JsBarcode !== 'undefined' && code) {
        // Clear previous
        while (svg.firstChild) svg.removeChild(svg.firstChild);
        JsBarcode(svg, code, {format: 'CODE128', width: 2, height: 80, displayValue: true, fontSize: 14});
        const modalEl = document.getElementById('barcodeModal');
        if (modalEl) {
          const modal = new bootstrap.Modal(modalEl);
          modal.show();
        }
      }
    });

    // Print barcode
    const printBtn = document.getElementById('printBarcodeBtn');
    if (printBtn) {
      printBtn.addEventListener('click', function(){
        const svg = document.getElementById('barcodeSvg');
        const nameEl = document.getElementById('barcodeDeviceName');
        if (!svg) return;
        const title = nameEl ? nameEl.textContent : 'Device Barcode';
        // Build absolute URL to the device details page
        const codeText = (svg.textContent || '').trim();
        const detailsUrl = new URL('../../../pages/device/view.php?bc=' + encodeURIComponent(codeText), window.location.href).href;
        // Generate QR code data URL
        const generateAndPrint = (qrDataUrl) => {
          const w = window.open('', '_blank');
          if (!w) return;
          w.document.write('<html><head><title>'+title+'</title><style>body{font-family:Arial,Helvetica,sans-serif;text-align:center;margin:20px;} .name{margin-bottom:8px;font-weight:600;} .row{display:flex;gap:24px;justify-content:center;align-items:center;margin-top:12px;} .col{display:flex;flex-direction:column;align-items:center;}</style></head><body>');
          if (nameEl) w.document.write('<div class="name">'+title+'</div>');
          // Barcode SVG
          w.document.write('<div class="row"><div class="col">'+svg.outerHTML+'<div style="font-size:12px;color:#444;">'+codeText+'</div></div>');
          // QR Image and URL text
          if (qrDataUrl) {
            w.document.write('<div class="col"><img src="'+qrDataUrl+'" alt="QR"/><div style="font-size:11px;color:#444;max-width:280px;word-break:break-all;margin-top:6px;">'+detailsUrl+'</div></div>');
          }
          w.document.write('</div>');
          w.document.write('<script>window.onload=function(){window.print();setTimeout(function(){window.close();},200);};<\/script>');
          w.document.write('</body></html>');
          w.document.close();
        };
        if (typeof QRCode !== 'undefined' && QRCode && QRCode.toDataURL) {
          QRCode.toDataURL(detailsUrl, { width: 128, margin: 1 }, function(err, url){
            if (err) { generateAndPrint(null); } else { generateAndPrint(url); }
          });
        } else {
          generateAndPrint(null);
        }
      });
    }
  })();
 </script>

</body>

</html>
