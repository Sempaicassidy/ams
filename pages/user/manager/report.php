<?php
include '../../../config/config.php';

// Fetch departments for filter
$departments = [];
$deptRes = @mysqli_query($conn, "SELECT id, deptname FROM department ORDER BY deptname");
if ($deptRes instanceof mysqli_result) {
  while ($d = mysqli_fetch_assoc($deptRes)) {
    $departments[] = $d;
  }
}

// Read filters
$df = isset($_GET['from']) ? trim($_GET['from']) : '';
$dt = isset($_GET['to']) ? trim($_GET['to']) : '';
$department = isset($_GET['department']) ? intval($_GET['department']) : 0;
$rq_status = isset($_GET['rq_status']) ? $_GET['rq_status'] : '';
$ret_status = isset($_GET['ret_status']) ? $_GET['ret_status'] : '';

// Build WHERE clauses
$whereRq = [];
$whereRt = [];

if ($df !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $df)) {
  $safe = mysqli_real_escape_string($conn, $df);
  $whereRq[] = "DATE(created_at) >= '".$safe."'"; // if column exists, otherwise ignore in query
  $whereRt[] = "DATE(requested_at) >= '".$safe."'";
}
if ($dt !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) {
  $safe = mysqli_real_escape_string($conn, $dt);
  $whereRq[] = "DATE(created_at) <= '".$safe."'";
  $whereRt[] = "DATE(requested_at) <= '".$safe."'";
}
if ($department > 0) {
  $whereRq[] = "department_id = ".$department; // if column exists on requests
  $whereRt[] = "(dr.department_id = ".$department." OR d.department = ".$department.")";
}
if ($rq_status !== '') {
  $s = mysqli_real_escape_string($conn, $rq_status);
  $whereRq[] = "status='".$s."'";
}
if ($ret_status !== '') {
  $s = mysqli_real_escape_string($conn, $ret_status);
  $whereRt[] = "dr.status='".$s."'";
}

// Build SQL strings with safe fallbacks if columns don't exist
$RqDateCol = 'created_at';
// check if device_requests has created_at
$chk = @mysqli_query($conn, "SHOW COLUMNS FROM device_requests LIKE 'created_at'");
if (!$chk || mysqli_num_rows($chk) === 0) {
  // fallback: no date filter for requests
  $whereRq = array_filter($whereRq, function($w){ return stripos($w,'DATE(created_at)')===false; });
  $RqDateCol = '';
}

$reqWhereSql = count($whereRq) ? ('WHERE '.implode(' AND ', $whereRq)) : '';
$retWhereSql = count($whereRt) ? ('WHERE '.implode(' AND ', $whereRt)) : '';

// KPIs
$kpi = [
  'requests' => 0,
  'req_approved' => 0,
  'req_rejected' => 0,
  'req_issued' => 0,
  'ret_pending' => 0,
  'ret_received' => 0,
  'ret_rejected' => 0,
];

$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_requests $reqWhereSql");
if ($r && ($row = mysqli_fetch_assoc($r))) $kpi['requests'] = intval($row['c']);
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_requests ".($reqWhereSql? $reqWhereSql.' AND ':'WHERE ')."status='Approved'");
if ($r && ($row = mysqli_fetch_assoc($r))) $kpi['req_approved'] = intval($row['c']);
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_requests ".($reqWhereSql? $reqWhereSql.' AND ':'WHERE ')."status='Rejected'");
if ($r && ($row = mysqli_fetch_assoc($r))) $kpi['req_rejected'] = intval($row['c']);
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_requests ".($reqWhereSql? $reqWhereSql.' AND ':'WHERE ')."status='Issued'");
if ($r && ($row = mysqli_fetch_assoc($r))) $kpi['req_issued'] = intval($row['c']);

$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_returns dr $retWhereSql AND dr.status='Pending'");
if ($r && ($row = mysqli_fetch_assoc($r))) $kpi['ret_pending'] = intval($row['c']);
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_returns dr $retWhereSql AND dr.status='Received'");
if ($r && ($row = mysqli_fetch_assoc($r))) $kpi['ret_received'] = intval($row['c']);
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_returns dr $retWhereSql AND dr.status='Rejected'");
if ($r && ($row = mysqli_fetch_assoc($r))) $kpi['ret_rejected'] = intval($row['c']);

// Recent datasets (filtered)
$requests = @mysqli_query($conn, "SELECT id, devname, quantity, priority, status, requested_by FROM device_requests $reqWhereSql ORDER BY id DESC LIMIT 100");
$useMachineReq = false; $requests_m = null;
if (!$requests || mysqli_num_rows($requests) === 0) {
  $requests_m = @mysqli_query($conn, "SELECT id, machine_name, category, requested_by, status, created_at FROM machine_requests ORDER BY id DESC LIMIT 100");
  if ($requests_m && mysqli_num_rows($requests_m) > 0) { $useMachineReq = true; }
}
$returns = @mysqli_query($conn, "SELECT dr.id, d.devname, d.barcode, dr.status, dr.reason, dr.requested_at, dr.processed_at, dep.deptname
  FROM device_returns dr JOIN devices d ON dr.device_id=d.id
  LEFT JOIN department dep ON dr.department_id=dep.id $retWhereSql ORDER BY dr.id DESC LIMIT 100");

// Devices by department (overall)
$byDept = @mysqli_query($conn, "SELECT dep.deptname, COUNT(d.id) as total, SUM(CASE WHEN d.status='Issued' THEN 1 ELSE 0 END) as issued
  FROM department dep LEFT JOIN devices d ON d.department=dep.id
  GROUP BY dep.id, dep.deptname ORDER BY dep.deptname");

// Asset valuation dataset (safe fallbacks if columns missing)
$hasType = false; $hasPurchasePrice = false; $hasDepRate = false; $hasPurchaseDate = false;
$colRes = @mysqli_query($conn, "SHOW COLUMNS FROM devices");
if ($colRes) {
  while ($c = mysqli_fetch_assoc($colRes)) {
    $name = strtolower($c['Field']);
    if ($name === 'type' || $name === 'devtype') $hasType = $name; // store actual column name
    if ($name === 'purchase_price' || $name === 'price' || $name === 'purchase_cost') $hasPurchasePrice = $name;
    if ($name === 'depreciation_rate' || $name === 'depr_rate' || $name === 'depreciation') $hasDepRate = $name;
    if ($name === 'purchase_date' || $name === 'bought_on' || $name === 'acquired_at') $hasPurchaseDate = $name;
  }
}

$selects = ["id","devname","status"];
if ($hasType) $selects[] = $hasType . " AS devtype"; else $selects[] = "NULL AS devtype";
if ($hasPurchasePrice) $selects[] = $hasPurchasePrice . " AS purchase_price"; else $selects[] = "NULL AS purchase_price";
if ($hasDepRate) $selects[] = $hasDepRate . " AS depreciation_rate"; else $selects[] = "NULL AS depreciation_rate";
if ($hasPurchaseDate) $selects[] = $hasPurchaseDate . " AS purchase_date"; else $selects[] = "NULL AS purchase_date";
$valSql = "SELECT " . implode(",", $selects) . " FROM devices ORDER BY id DESC LIMIT 200";
$valuation = @mysqli_query($conn, $valSql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manager Reports - PMCAM</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    .sidebar { height: 100vh; background: linear-gradient(180deg, #0d6efd, #004aad); color:#fff; padding:1.5rem 1rem; position: sticky; top:0; }
    .sidebar h3 { font-weight:bold; text-align:center; margin-bottom:2rem; font-size:1.7rem; }
    .sidebar a { display:flex; align-items:center; gap:.75rem; padding:.75rem 1rem; border-radius:10px; color:#fff; text-decoration:none; transition:all .3s ease; font-size:.95rem; }
    .sidebar a:hover, .sidebar a.active { background-color: rgba(255,255,255,.15); transform: translateX(5px); }
    .content { padding:2rem; }
    .card { border-radius:1rem; box-shadow: 0 .125rem .5rem rgba(0,0,0,.1); }
    .kpi { display:flex; align-items:center; gap:1rem; }
    .kpi .icon { width:44px; height:44px; display:flex; align-items:center; justify-content:center; border-radius:10px; color:#fff; }
    .kpi .value { font-size:1.2rem; font-weight:700; }
    .kpi .label { color:#6c757d; font-size:.85rem; }
  </style>
</head>
<body>
  <div class="container-fluid">
    <div class="row">
      <nav class="col-md-2 d-none d-md-block sidebar">
        <h3><i class="fas fa-user-tie me-2"></i>PMCAM</h3>
        <a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="report.php" class="active"><i class="fas fa-chart-line"></i> Reports</a>
        <a href="setting.php"><i class="fas fa-cog"></i> Settings</a>
        <a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </nav>

      <main class="col-md-10 ms-sm-auto content">
        <div class="header bg-white p-3 rounded mb-3">
          <h2 class="mb-1">Manager Reports</h2>
          <small class="text-muted">Filter and analyze requests, returns, and device allocation</small>
          <?php if (isset($_GET['msg'])) { echo '<div class="alert alert-success mt-2">'.htmlspecialchars($_GET['msg']).'</div>'; } ?>
          <?php if (isset($_GET['err'])) { echo '<div class="alert alert-danger mt-2">'.htmlspecialchars($_GET['err']).'</div>'; } ?>
        </div>

        <div class="card p-3 mb-3">
          <form method="get" class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-3">
              <label class="form-label">From</label>
              <input type="date" name="from" value="<?php echo htmlspecialchars($df); ?>" class="form-control">
            </div>
            <div class="col-sm-6 col-md-3">
              <label class="form-label">To</label>
              <input type="date" name="to" value="<?php echo htmlspecialchars($dt); ?>" class="form-control">
            </div>
            <div class="col-sm-6 col-md-3">
              <label class="form-label">Department</label>
              <select name="department" class="form-select">
                <option value="0">All</option>
                <?php foreach ($departments as $d) {
                  $sel = ($department === intval($d['id'])) ? 'selected' : '';
                  echo '<option value="'.intval($d['id']).'" '.$sel.'>'.htmlspecialchars($d['deptname']).'</option>';
                } ?>
              </select>
            </div>
            <div class="col-sm-6 col-md-3">
              <label class="form-label">Request Status</label>
              <select name="rq_status" class="form-select">
                <?php $opts = ['', 'Pending', 'Approved', 'Rejected', 'Issued'];
                foreach ($opts as $o) { $sel = ($rq_status === $o) ? 'selected' : ''; echo '<option value="'.htmlspecialchars($o).'" '.$sel.'>'.($o===''?'All':$o).'</option>'; }
                ?>
              </select>
            </div>
            <div class="col-sm-6 col-md-3">
              <label class="form-label">Return Status</label>
              <select name="ret_status" class="form-select">
                <?php $opts = ['', 'Pending', 'Received', 'Rejected'];
                foreach ($opts as $o) { $sel = ($ret_status === $o) ? 'selected' : ''; echo '<option value="'.htmlspecialchars($o).'" '.$sel.'>'.($o===''?'All':$o).'</option>'; }
                ?>
              </select>
            </div>
            <div class="col-sm-6 col-md-3">
              <button class="btn btn-primary w-100" type="submit"><i class="fas fa-filter me-1"></i>Apply</button>
            </div>
          </form>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-primary"><i class="fas fa-clipboard"></i></div>
                <div>
                  <div class="value"><?php echo $kpi['requests']; ?></div>
                  <div class="label">Requests</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-success"><i class="fas fa-check"></i></div>
                <div>
                  <div class="value"><?php echo $kpi['req_approved']; ?></div>
                  <div class="label">Approved</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-danger"><i class="fas fa-times"></i></div>
                <div>
                  <div class="value"><?php echo $kpi['req_rejected']; ?></div>
                  <div class="label">Rejected</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-warning"><i class="fas fa-share"></i></div>
                <div>
                  <div class="value"><?php echo $kpi['req_issued']; ?></div>
                  <div class="label">Issued</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-sm-6 col-lg-4">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-info"><i class="fas fa-hourglass-half"></i></div>
                <div>
                  <div class="value"><?php echo $kpi['ret_pending']; ?></div>
                  <div class="label">Returns Pending</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-4">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-secondary"><i class="fas fa-inbox"></i></div>
                <div>
                  <div class="value"><?php echo $kpi['ret_received']; ?></div>
                  <div class="label">Returns Received</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-4">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-danger"><i class="fas fa-ban"></i></div>
                <div>
                  <div class="value"><?php echo $kpi['ret_rejected']; ?></div>
                  <div class="label">Returns Rejected</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-lg-7">
            <div class="card p-3">
              <h5 class="card-title mb-2"><i class="fas fa-clipboard me-2"></i>Requests (filtered)</h5>
              <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white">
                  <thead class="table-light">
                    <?php if (!$useMachineReq) { ?>
                    <tr>
                      <th>#</th>
                      <th>Device</th>
                      <th>Qty</th>
                      <th>Priority</th>
                      <th>Status</th>
                      <th>Requested By</th>
                    </tr>
                    <?php } else { ?>
                    <tr>
                      <th>#</th>
                      <th>Machine</th>
                      <th>Category</th>
                      <th>Status</th>
                      <th>Requested By</th>
                      <th>Created</th>
                    </tr>
                    <?php } ?>
                  </thead>
                  <tbody>
                    <?php
                    if (!$useMachineReq && $requests && mysqli_num_rows($requests) > 0) {
                      $i = 1;
                      while ($r = mysqli_fetch_assoc($requests)) {
                        echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . htmlspecialchars($r['devname']) . '</td>';
                        echo '<td>' . intval($r['quantity']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['priority']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['status']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['requested_by']) . '</td>';
                        echo '</tr>';
                        $i++;
                      }
                    } elseif ($useMachineReq && $requests_m && mysqli_num_rows($requests_m) > 0) {
                      $i = 1;
                      while ($r = mysqli_fetch_assoc($requests_m)) {
                        echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . htmlspecialchars($r['machine_name']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['category'] ?? '-') . '</td>';
                        echo '<td>' . htmlspecialchars($r['status'] ?? '-') . '</td>';
                        echo '<td>' . htmlspecialchars($r['requested_by'] ?? '-') . '</td>';
                        echo '<td>' . htmlspecialchars($r['created_at'] ?? '-') . '</td>';
                        echo '</tr>';
                        $i++;
                      }
                    } else {
                      echo "<tr><td colspan='6' class='text-center'>No data for selected filters.</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <div class="col-lg-5">
            <div class="card p-3">
              <h5 class="card-title mb-2"><i class="fas fa-rotate-left me-2"></i>Returns (filtered)</h5>
              <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white">
                  <thead class="table-light">
                    <tr>
                      <th>#</th>
                      <th>Device</th>
                      <th>Barcode</th>
                      <th>Dept</th>
                      <th>Status</th>
                      <th>Requested</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    if ($returns && mysqli_num_rows($returns) > 0) {
                      $i = 1;
                      while ($r = mysqli_fetch_assoc($returns)) {
                        echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . htmlspecialchars($r['devname']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['barcode']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['deptname'] ?: '-') . '</td>';
                        echo '<td>' . htmlspecialchars($r['status']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['requested_at']) . '</td>';
                        echo '<td class="text-nowrap">';
                        if (isset($r['status']) && $r['status'] === 'Pending') {
                          echo '<form method="post" action="../../../processors/returns_admin.php" class="d-inline" onsubmit="return confirm(\'Receive this return?\');">'
                            . '<input type="hidden" name="action" value="receive_return">'
                            . '<input type="hidden" name="return_id" value="' . intval($r['id']) . '">'
                            . '<button type="submit" class="btn btn-sm btn-outline-success me-1">Receive</button>'
                            . '</form>';
                          echo '<form method="post" action="../../../processors/returns_admin.php" class="d-inline" onsubmit="return confirm(\'Reject this return?\');">'
                            . '<input type="hidden" name="action" value="reject_return">'
                            . '<input type="hidden" name="return_id" value="' . intval($r['id']) . '">'
                            . '<button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>'
                            . '</form>';
                        } else {
                          echo '<span class="text-muted">-</span>';
                        }
                        echo '</td>';
                        echo '</tr>';
                        $i++;
                      }
                    } else {
                      echo "<tr><td colspan='7' class='text-center'>No data for selected filters.</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="card p-3 mt-4">
          <h5 class="card-title mb-2"><i class="fas fa-sitemap me-2"></i>Devices by Department (overall)</h5>
          <div class="table-responsive">
            <table class="table table-sm table-bordered bg-white">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Department</th>
                  <th>Total Devices</th>
                  <th>Issued</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if ($byDept && mysqli_num_rows($byDept) > 0) {
                  $i = 1;
                  while ($r = mysqli_fetch_assoc($byDept)) {
                    echo '<tr>';
                    echo '<td>' . $i . '</td>';
                    echo '<td>' . htmlspecialchars($r['deptname']) . '</td>';
                    echo '<td>' . intval($r['total']) . '</td>';
                    echo '<td>' . intval($r['issued']) . '</td>';
                    echo '</tr>';
                    $i++;
                  }
                } else {
                  echo "<tr><td colspan='4' class='text-center'>No departments.</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card p-3 mt-4">
          <h5 class="card-title mb-2"><i class="fas fa-coins me-2"></i>Asset Valuation</h5>
          <div class="table-responsive">
            <table class="table table-sm table-bordered bg-white">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Device</th>
                  <th>Type</th>
                  <th>Purchase Price</th>
                  <th>Depreciation Rate</th>
                  <th>Current Value</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if ($valuation && mysqli_num_rows($valuation) > 0) {
                  $i = 1;
                  while ($v = mysqli_fetch_assoc($valuation)) {
                    $price = isset($v['purchase_price']) ? floatval($v['purchase_price']) : null;
                    $rate = isset($v['depreciation_rate']) ? floatval($v['depreciation_rate']) : null; // expect e.g., 10 for 10% yearly
                    $pdate = isset($v['purchase_date']) ? $v['purchase_date'] : null;

                    $currVal = '-';
                    if ($price !== null && $rate !== null && $pdate) {
                      $years = 0.0;
                      $ts = strtotime($pdate);
                      if ($ts) {
                        $years = max(0, (time() - $ts) / (365*24*3600));
                        $annual = max(0.0, min(100.0, $rate)) / 100.0; // clamp 0-100%
                        $val = $price * (1 - $annual * $years);
                        $val = $val < 0 ? 0 : $val;
                        $currVal = number_format($val, 2);
                      }
                    }

                    echo '<tr>';
                    echo '<td>' . $i . '</td>';
                    echo '<td>' . htmlspecialchars($v['devname']) . '</td>';
                    echo '<td>' . htmlspecialchars($v['devtype'] ?: '-') . '</td>';
                    echo '<td>' . ($price !== null ? number_format($price, 2) : '-') . '</td>';
                    echo '<td>' . ($rate !== null ? (rtrim(rtrim(number_format($rate, 2), '0'), '.') . '%/yr') : '-') . '</td>';
                    echo '<td>' . $currVal . '</td>';
                    echo '<td>' . htmlspecialchars($v['status']) . '</td>';
                    echo '</tr>';
                    $i++;
                  }
                } else {
                  echo "<tr><td colspan='7' class='text-center'>No assets to value.</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
          <small class="text-muted">Current value uses straight-line depreciation when purchase price, depreciation rate, and purchase date are available.</small>
        </div>

      </main>
    </div>
  </div>
</body>
</html>
