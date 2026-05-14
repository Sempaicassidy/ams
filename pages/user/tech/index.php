<?php
include_once '../../../config/config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Load issues with device names and user names
$sql = "
  SELECT 
    i.id,
    d.devname AS device_name,
    i.description,
    u1.lastname AS reported_by,
    u2.lastname AS responsible_staff,
    i.issuetype,
    i.issuepriority
  FROM isues i
  LEFT JOIN devices d ON d.id = i.devid
  LEFT JOIN users u1 ON u1.id = i.reportedby
  LEFT JOIN users u2 ON u2.id = i.responsiblestaff
  ORDER BY i.id DESC
";
$result = $conn->query($sql);
if ($result === false) { $queryError = $conn->error; }

// Load devices for report modal
$devicesSql = "SELECT id, devname FROM devices ORDER BY devname";
$devicesRes = $conn->query($devicesSql);
if ($devicesRes === false) { $devicesError = $conn->error; }

// Load submitted reports
$sql2 = "SELECT * FROM report ORDER BY id DESC";
$result2 = $conn->query($sql2);
if ($result2 === false) { $queryError2 = $conn->error; }

// Load machine requests
$reqSql = "SELECT id, machine_name, category, requested_by, status, created_at FROM machine_requests ORDER BY id DESC";
$reqRes = $conn->query($reqSql);
if ($reqRes === false) { $reqError = $conn->error; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Technician Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    body { background-color: #e9ecef; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    .sidebar { background: rgb(51,127,189); color: #fff; padding: 2rem 1rem; min-height: 100vh; }
    .sidebar h3 { text-align:center; margin-bottom:2rem; }
    .sidebar .nav-link { color:#e2e6ea; margin-bottom:0.5rem; border-radius:0.25rem; }
    .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color:#155d27; color:#fff; }
    .card { border-radius:1rem; box-shadow:0 0.125rem 0.5rem rgba(0,0,0,0.1); }
    .card:hover { transform: scale(1.01); transition: 0.3s; }
    .chart-wrap { height:220px; }
  </style>
</head>
<body>
<div class="container-fluid">
  <div class="row">
    <!-- Sidebar -->
    <nav class="col-md-2 d-none d-md-block sidebar">
      <h3><i class="fas fa-tools"></i> Technician</h3>
      <ul class="nav flex-column">
        <li class="nav-item mb-2"><a href="#" class="nav-link active"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
        <li class="nav-item mb-2"><a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#reportModal"><i class="fas fa-file-alt me-2"></i> Submit Report</a></li>
        <li class="nav-item mb-2"><a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#submitedReportsModal"><i class="fas fa-file-alt me-2"></i> Submitted Reports</a></li>
        <li class="nav-item mb-2"><a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#viewRequestsModal"><i class="fa fa-list me-2"></i> View Requests</a></li>
        <li class="nav-item mb-2"><a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#requestModal"><i class="fa fa-clipboard me-2"></i> Request</a></li>
        <li class="nav-item mb-2"><a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#returnModal"><i class="fas fa-undo me-2"></i> Return Device</a></li>
        <li class="nav-item mb-2"><a href="issues.php" class="nav-link"><i class="fas fa-book me-2"></i> Knowledge Base</a></li>
        <li class="nav-item"><a href="../../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
      </ul>
    </nav>

    <!-- Main -->
    <main class="col-md-10 ms-sm-auto p-4">
      <h2>Welcome, Technician</h2>
      <p class="text-muted">Your daily task summary</p>
      
      <div class="row g-4">
        <div class="col-md-4"><div class="card p-3 bg-light"><h5><i class="fas fa-calendar-check text-primary"></i> Tasks Today</h5><h2>5</h2></div></div>
        <div class="col-md-4"><div class="card p-3 bg-light"><h5><i class="fas fa-bug text-danger"></i> Reported Issues</h5><h2>3</h2></div></div>
        <div class="col-md-4"><div class="card p-3 bg-light"><h5><i class="fas fa-check-circle text-success"></i> Completed</h5><h2>12</h2></div></div>
      </div>

      <!-- Recent Activities Table -->
      <div class="mt-5">
        <h4><i class="fas fa-clock me-2"></i> Recent Activities</h4>
        <table class="table table-bordered">
          <thead>
            <tr>
              <th>#</th>
              <th>Device Name</th>
              <th>Description</th>
              <th>Reported By</th>
              <th>Responsible Staff</th>
              <th>Issue Type</th>
              <th>Priority</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php
          if (isset($queryError)) {
            echo '<tr><td colspan="8" class="text-danger">Failed to load issues: '.htmlspecialchars($queryError).'</td></tr>';
          } elseif ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
              echo '<tr>';
              echo '<td>'.htmlspecialchars($row['id']).'</td>';
              echo '<td>'.htmlspecialchars($row['device_name'] ?? '').'</td>';
              echo '<td>'.htmlspecialchars($row['description'] ?? '').'</td>';
              echo '<td>'.htmlspecialchars($row['reported_by'] ?? '').'</td>';
              echo '<td>'.htmlspecialchars($row['responsible_staff'] ?? '').'</td>';
              echo '<td>'.htmlspecialchars($row['issuetype'] ?? '').'</td>';
              echo '<td>'.htmlspecialchars($row['issuepriority'] ?? '').'</td>';
              echo '<td>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#viewIssueModal-'.$row['id'].'">View</button>
                <button class="btn btn-sm btn-success">Resolve</button>
              </td>';
              echo '</tr>';
            }
          } else {
            echo '<tr><td colspan="8">No records found.</td></tr>';
          }
          ?>
          </tbody>
        </table>
      </div>

      <!-- Return Device Modal -->
      <div class="modal fade" id="returnModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
          <div class="modal-content">
            <form action="../../../processors/returns.php" method="POST">
              <div class="modal-header">
                <h5 class="modal-title">Return Device</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="action" value="start_return">
                <div class="mb-3"><label class="form-label">Device Barcode</label><input type="text" class="form-control" name="barcode" required></div>
                <div class="mb-3"><label class="form-label">Reason</label><textarea class="form-control" name="reason" rows="3" required></textarea></div>
              </div>
              <div class="modal-footer"><button type="submit" class="btn btn-primary">Submit Return</button></div>
            </form>
          </div>
        </div>
      </div>

      <!-- Report Modal -->
      <div class="modal fade" id="reportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
          <div class="modal-content">
            <form action="submit_report.php" method="POST" enctype="multipart/form-data">
              <div class="modal-header">
                <h5 class="modal-title">Submit Device Report</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <div class="mb-3">
                  <label class="form-label">Select Device</label>
                  <select class="form-select" name="device_id" required>
                    <option value="">-- Select Device --</option>
                    <?php
                    if(isset($devicesError)) {
                      echo '<option value="">Failed: '.htmlspecialchars($devicesError).'</option>';
                    } elseif ($devicesRes && $devicesRes->num_rows>0) {
                      while($dev=$devicesRes->fetch_assoc()) {
                        echo '<option value="'.htmlspecialchars($dev['id']).'">'.htmlspecialchars($dev['devname']).'</option>';
                      }
                    } else { echo '<option value="">No devices found</option>'; }
                    ?>
                  </select>
                </div>
                <div class="mb-3"><label class="form-label">Issue Type</label><input type="text" class="form-control" name="issue_type" required></div>
                <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3" required></textarea></div>
                <div class="mb-3"><label class="form-label">Solution Taken</label><textarea class="form-control" name="solution" rows="2"></textarea></div>
                <div class="mb-3"><label class="form-label">Date Reported</label><input type="date" class="form-control" name="reported_on" required></div>
                <div class="mb-3"><label class="form-label">Attach Screenshot/File</label><input type="file" class="form-control" name="screenshot"></div>
              </div>
              <div class="modal-footer"><button type="submit" class="btn btn-primary">Submit Report</button></div>
            </form>
          </div>
        </div>
      </div>

      <!-- Request Modal -->
      <div class="modal fade" id="requestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
          <div class="modal-content">
            <form action="../../../processors/request_machine.php" method="POST">
              <div class="modal-header">
                <h5 class="modal-title">New Machine Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <div class="row g-3 mb-3">
                  <div class="col-md-6"><label class="form-label">Machine Name</label><input type="text" class="form-control" name="machine_name" required></div>
                  <div class="col-md-6"><label class="form-label">Category</label>
                    <select class="form-select" name="category" required>
                      <option value="">-- Select Category --</option>
                      <option value="Equipment">Equipment</option>
                      <option value="Spare">Spare</option>
                      <option value="Consumable">Consumable</option>
                      <option value="Other">Other</option>
                    </select>
                  </div>
                </div>
                <div class="mb-3"><label class="form-label">Requested By</label>
                  <input type="text" class="form-control" value="<?php echo htmlspecialchars($_SESSION['username'] ?? 'tech'); ?>" readonly>
                  <input type="hidden" name="requested_by" value="<?php echo htmlspecialchars($_SESSION['username'] ?? 'tech'); ?>">
                </div>
                <div class="mb-3"><label class="form-label">Purpose</label><textarea class="form-control" name="purpose" rows="2" required></textarea></div>
                <div class="mb-3"><label class="form-label">Reason</label><textarea class="form-control" name="reason" rows="2" required></textarea></div>
              </div>
              <div class="modal-footer"><button type="submit" class="btn btn-primary">Submit Request</button></div>
            </form>
          </div>
        </div>
      </div>

      <!-- Submitted Reports Modal -->
      <div class="modal fade" id="submitedReportsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
          <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Submitted Reports</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <table class="table table-striped">
                <thead><tr><th>ID</th><th>Reason</th><th>Reported Date</th><th>Responsible Staff</th><th>Material Used</th><th>Status</th></tr></thead>
                <tbody>
                  <?php
                  if(isset($queryError2)){
                    echo '<tr><td colspan="6" class="text-danger">Failed: '.htmlspecialchars($queryError2).'</td></tr>';
                  } elseif($result2 && $result2->num_rows>0){
                    while($r=$result2->fetch_assoc()){
                      echo '<tr>';
                      echo '<td>'.htmlspecialchars($r['id']).'</td>';
                      echo '<td>'.htmlspecialchars($r['reason'] ?? '').'</td>';
                      echo '<td>'.htmlspecialchars($r['reportdate'] ?? '').'</td>';
                      echo '<td>'.htmlspecialchars($r['responsiblestaff'] ?? '').'</td>';
                      echo '<td>'.htmlspecialchars($r['materialused'] ?? '').'</td>';
                      echo '<td>'.htmlspecialchars($r['status'] ?? '').'</td>';
                      echo '</tr>';
                    }
                  } else { echo '<tr><td colspan="6">No records found</td></tr>'; }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- View Requests Modal -->
      <div class="modal fade" id="viewRequestsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
          <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Machine Requests</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <table class="table table-striped">
                <thead><tr><th>ID</th><th>Machine</th><th>Category</th><th>Requested By</th><th>Status</th><th>Created</th></tr></thead>
                <tbody>
                  <?php
                  if(isset($reqError)){
                    echo '<tr><td colspan="6" class="text-danger">Failed: '.htmlspecialchars($reqError).'</td></tr>';
                  } elseif($reqRes && $reqRes->num_rows>0){
                    while($rq=$reqRes->fetch_assoc()){
                      $st = strtolower($rq['status'] ?? 'pending');
                      $cls = $st==='pending'?'warning':($st==='approved'?'success':($st==='rejected'?'danger':'secondary'));
                      echo '<tr>';
                      echo '<td>'.intval($rq['id']).'</td>';
                      echo '<td>'.htmlspecialchars($rq['machine_name']).'</td>';
                      echo '<td>'.htmlspecialchars($rq['category']).'</td>';
                      echo '<td>'.htmlspecialchars($rq['requested_by']).'</td>';
                      echo '<td><span class="badge bg-'.$cls.'">'.htmlspecialchars($rq['status']).'</span></td>';
                      echo '<td>'.htmlspecialchars($rq['created_at']).'</td>';
                      echo '</tr>';
                    }
                  } else { echo '<tr><td colspan="6">No requests found</td></tr>'; }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>
</body>
</html>
