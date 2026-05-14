<?php
include '../../../config/config.php';
include '../../../processors/fetch_dashbord_status.php';
include '../../../processors/fetch_Devices.php';
include '../../../processors/network_logs.php';
include '../../../processors/net_utilize.php';

// First, check if the furniture table exists and add missing columns if needed
$checkTable = @mysqli_query($conn, "SHOW TABLES LIKE 'furniture'");
if (mysqli_num_rows($checkTable) == 0) {
  // Table doesn't exist, create it with all columns
  $createF = "CREATE TABLE furniture (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        category VARCHAR(100),
        quantity INT NOT NULL DEFAULT 1,
        value DECIMAL(10,2) DEFAULT 0.00,
        worth DECIMAL(10,2) DEFAULT 0.00,
        depreciation_rate DECIMAL(5,2) DEFAULT 0.00,
        barcode VARCHAR(100) UNIQUE,
        status ENUM('Active', 'Inactive', 'Disposed') DEFAULT 'Active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
  @mysqli_query($conn, $createF);
} else {
  // Table exists, check and add missing columns
  $checkColumns = @mysqli_query($conn, "SHOW COLUMNS FROM furniture LIKE 'worth'");
  if (mysqli_num_rows($checkColumns) == 0) {
    @mysqli_query($conn, "ALTER TABLE furniture ADD COLUMN worth DECIMAL(10,2) DEFAULT 0.00 AFTER `value`");
  }

  $checkDepr = @mysqli_query($conn, "SHOW COLUMNS FROM furniture LIKE 'depreciation_rate'");
  if (mysqli_num_rows($checkDepr) == 0) {
    @mysqli_query($conn, "ALTER TABLE furniture ADD COLUMN depreciation_rate DECIMAL(5,2) DEFAULT 0.00 AFTER `worth`");
  }
}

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
  $formType = isset($_POST['form_type']) ? $_POST['form_type'] : 'device'; // 'device' or 'furniture'
  if ($action === 'add' && $formType === 'device') {
    $name = mysqli_real_escape_string($conn, $_POST['devname'] ?? '');
    $serialnumber = mysqli_real_escape_string($conn, $_POST['serialnumber'] ?? '');
    $model = mysqli_real_escape_string($conn, $_POST['model'] ?? '');
    $value = floatval($_POST['value'] ?? 0);
    $manufacture = mysqli_real_escape_string($conn, $_POST['manufacture'] ?? '');
    $devnumber = mysqli_real_escape_string($conn, $_POST['devnumber'] ?? '');
    // Handle PDF uploads for manuals
    $uploadDir = __DIR__ . '/uploads/manuals';
    if (!is_dir($uploadDir)) {
      @mkdir($uploadDir, 0775, true);
    }
    $usermanual = '';
    if (isset($_FILES['usermanual']) && is_uploaded_file($_FILES['usermanual']['tmp_name'])) {
      $ext = strtolower(pathinfo($_FILES['usermanual']['name'], PATHINFO_EXTENSION));
      if ($ext === 'pdf') {
        $fname = 'um_' . time() . '_' . bin2hex(random_bytes(3)) . '.pdf';
        @move_uploaded_file($_FILES['usermanual']['tmp_name'], $uploadDir . '/' . $fname);
        $usermanual = 'pages/user/storekeeper/uploads/manuals/' . $fname;
      }
    }
    $handlingmanual = '';
    if (isset($_FILES['handlingmanual']) && is_uploaded_file($_FILES['handlingmanual']['tmp_name'])) {
      $ext = strtolower(pathinfo($_FILES['handlingmanual']['name'], PATHINFO_EXTENSION));
      if ($ext === 'pdf') {
        $fname = 'hm_' . time() . '_' . bin2hex(random_bytes(3)) . '.pdf';
        @move_uploaded_file($_FILES['handlingmanual']['tmp_name'], $uploadDir . '/' . $fname);
        $handlingmanual = 'pages/user/storekeeper/uploads/manuals/' . $fname;
      }
    }
    $devtype = mysqli_real_escape_string($conn, $_POST['devtype'] ?? '');
    $value = floatval($_POST['value'] ?? 0);
    $deprate = floatval($_POST['deprate'] ?? 0);

    // Server-side worth calculation
    $worth = max(0, round($value * (1 - ($deprate / 100)), 2));

    $status = mysqli_real_escape_string($conn, $_POST['status'] ?? 'Active');

    if ($name !== '') {
      // Insert without department and barcode to get ID
      $sql = "INSERT INTO devices (devname, serialnumber, model, value, worth, manufacture, devnumber, usermanual, handlingmanual, devtype, deprate, status) VALUES (
        '$name', '$serialnumber', '$model', $value, $worth, '$manufacture', '$devnumber', '$usermanual', '$handlingmanual', '$devtype', $deprate, '$status'
      )";
      if (@mysqli_query($conn, $sql)) {
        $newId = mysqli_insert_id($conn);
        $short = pmc_short_name($name);
        $datecode = date('Ymd');
        $barcode = 'PMC-' . $datecode . '-' . $short . '-' . $newId;
        $safeBarcode = mysqli_real_escape_string($conn, $barcode);
        $exists = @mysqli_query($conn, "SELECT 1 FROM devices WHERE barcode='" . $safeBarcode . "' LIMIT 1");
        if ($exists && mysqli_num_rows($exists) > 0) {
          $barcode .= '-X';
          $safeBarcode = mysqli_real_escape_string($conn, $barcode);
        }
        @mysqli_query($conn, "UPDATE devices SET barcode='" . $safeBarcode . "' WHERE id=" . $newId);
      }
    }
  } elseif ($action === 'add' && $formType === 'furniture') {
    $name = mysqli_real_escape_string($conn, $_POST['furniture_name'] ?? '');
    $category = mysqli_real_escape_string($conn, $_POST['category'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 1);
    $value = floatval($_POST['furniture_value'] ?? 0);
    $depreciation_rate = floatval($_POST['depreciation_rate'] ?? 0);
    $status = mysqli_real_escape_string($conn, $_POST['furniture_status'] ?? 'Active');

    if ($name !== '' && $quantity > 0) {
      $barcode = 'FURN-' . date('Ymd') . '-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $name), 0, 3)) . '-' . time();

      // Calculate worth based on depreciation
      $worth = max(0, round($value * (1 - ($depreciation_rate / 100)), 2));

      // First, insert without the calculated worth
      $sql = "INSERT INTO furniture (name, category, quantity, value, depreciation_rate, barcode, status) 
              VALUES ('$name', '$category', $quantity, $value, $depreciation_rate, '$barcode', '$status')";

      if (!@mysqli_query($conn, $sql)) {
        error_log("SQL Error: " . mysqli_error($conn));
        error_log("SQL Query: " . $sql);
      } else {
        // Get the inserted ID
        $furnitureId = mysqli_insert_id($conn);
        // Update with calculated worth
        $updateSql = "UPDATE furniture SET worth = " . floatval($value * (1 - ($depreciation_rate / 100))) . " WHERE id = $furnitureId";
        @mysqli_query($conn, $updateSql);
        // Success - can add a success message if needed
        echo "<script>alert('Furniture added successfully!'); window.location.href=window.location.href;</script>";
      }
    }
  } elseif ($action === 'edit') {
    $id = intval(isset($_POST['id']) ? $_POST['id'] : 0);
    $name = mysqli_real_escape_string($conn, $_POST['devname'] ?? '');
    $serialnumber = mysqli_real_escape_string($conn, $_POST['serialnumber'] ?? '');
    $model = mysqli_real_escape_string($conn, $_POST['model'] ?? '');
    $value = floatval($_POST['value'] ?? 0);
    $manufacture = mysqli_real_escape_string($conn, $_POST['manufacture'] ?? '');
    $devnumber = mysqli_real_escape_string($conn, $_POST['devnumber'] ?? '');
    // Handle optional new PDFs
    $uploadDir = __DIR__ . '/uploads/manuals';
    if (!is_dir($uploadDir)) {
      @mkdir($uploadDir, 0775, true);
    }
    $usermanualPath = null;
    $handlingmanualPath = null;
    if (isset($_FILES['usermanual']) && is_uploaded_file($_FILES['usermanual']['tmp_name'])) {
      $ext = strtolower(pathinfo($_FILES['usermanual']['name'], PATHINFO_EXTENSION));
      if ($ext === 'pdf') {
        $fname = 'um_' . time() . '_' . bin2hex(random_bytes(3)) . '.pdf';
        @move_uploaded_file($_FILES['usermanual']['tmp_name'], $uploadDir . '/' . $fname);
        $usermanualPath = 'pages/user/storekeeper/uploads/manuals/' . $fname;
      }
    }
    if (isset($_FILES['handlingmanual']) && is_uploaded_file($_FILES['handlingmanual']['tmp_name'])) {
      $ext = strtolower(pathinfo($_FILES['handlingmanual']['name'], PATHINFO_EXTENSION));
      if ($ext === 'pdf') {
        $fname = 'hm_' . time() . '_' . bin2hex(random_bytes(3)) . '.pdf';
        @move_uploaded_file($_FILES['handlingmanual']['tmp_name'], $uploadDir . '/' . $fname);
        $handlingmanualPath = 'pages/user/storekeeper/uploads/manuals/' . $fname;
      }
    }
    $devtype = mysqli_real_escape_string($conn, $_POST['devtype'] ?? '');
    $deprate = floatval($_POST['deprate'] ?? 0);
    $status = mysqli_real_escape_string($conn, $_POST['status'] ?? '');
    // Recompute worth on edit
    $worth = max(0, round($value * (1 - ($deprate / 100)), 2));
    if ($id > 0 && $name !== '') {
      $sets = [
        "devname='$name'",
        "serialnumber='$serialnumber'",
        "model='$model'",
        "value=$value",
        "worth=$worth",
        "manufacture='$manufacture'",
        "devnumber='$devnumber'",
        "devtype='$devtype'",
        "deprate=$deprate",
        "status='$status'"
      ];
      if ($usermanualPath !== null) {
        $sets[] = "usermanual='" . mysqli_real_escape_string($conn, $usermanualPath) . "'";
      }
      if ($handlingmanualPath !== null) {
        $sets[] = "handlingmanual='" . mysqli_real_escape_string($conn, $handlingmanualPath) . "'";
      }
      $sql = "UPDATE devices SET " . implode(',', $sets) . " WHERE id=$id";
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
  }
  header('Location: assets.php');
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
  <script id="bwipjs-cdn" src="https://cdnjs.cloudflare.com/ajax/libs/bwip-js/3.3.7/bwip-js-min.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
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

    /* Table minor polish */
    .table td,
    .table th {
      vertical-align: middle;
    }

    .tbl-device-name {
      max-width: 420px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      font-size: .95rem;
      font-weight: 600;
    }

    /* Smaller inline barcode (applies to canvas or img with class 'barcode') */
    .barcode {
      width: 140px;
      max-width: 140px;
      height: auto;
      min-height: 28px;
      display: inline-block;
      cursor: pointer;
    }

    /* Finer typography */
    .card .small.text-muted {
      font-size: .8rem;
    }

    .card .badge {
      font-weight: 500;
    }

    /* Enhanced barcode styles */
    .barcode-svg {
      width: 160px;
      height: 60px;
      display: block;
      margin: 0 auto;
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      background: white;
      padding: 8px;
      border-radius: 4px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .barcode-svg:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .barcode-container {
      text-align: center;
      margin: 10px 0;
    }

    .barcode-text {
      font-family: monospace;
      font-size: 12px;
      margin-top: 4px;
      word-break: break-all;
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
        <a href="#" class="active"><i class="fas fa-users-cog"></i> Manage Assets</a>
        <a href="issues.php"><i class="fas fa-microchip"></i>Manage Issues</a>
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
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4 class="mb-0"><i class="fas fa-boxes-stacked me-2"></i>Assets</h4>
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAssetModal">
            <i class="fas fa-plus me-1"></i>Add Asset
          </button>
        </div>

        <form class="row g-2 mb-3" method="get">
          <div class="col-md-4">
            <input type="text" name="barcode" value="<?php echo isset($_GET['barcode']) ? htmlspecialchars($_GET['barcode']) : ''; ?>" class="form-control" placeholder="Scan or enter barcode...">
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-outline-primary"><i class="fas fa-magnifying-glass"></i> Find</button>
          </div>
          <?php if (isset($_GET['barcode']) && $_GET['barcode'] !== '') { ?>
            <div class="col-auto">
              <a href="assets.php" class="btn btn-outline-secondary">Clear</a>
            </div>
          <?php } ?>
        </form>

        <div class="card p-4">
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Device Name</th>
                  <th>Model</th>
                  <th>Serial</th>
                  <th>Manufacturer</th>
                  <th>Barcode</th>
                  <th>Department</th>
                  <th>Status</th>
                  <th>Value</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $perPage = 20;
                $currentPage = isset($_GET['page']) ? intval($_GET['page']) : 1;
                if ($currentPage < 1) {
                  $currentPage = 1;
                }
                $offset = ($currentPage - 1) * $perPage;
                $where = '';
                if (isset($_GET['barcode']) && $_GET['barcode'] !== '') {
                  $bc = mysqli_real_escape_string($conn, $_GET['barcode']);
                  $where = "WHERE devices.barcode = '" . $bc . "'";
                }
                $q = "SELECT devices.id, devices.devname, devices.department, devices.barcode, devices.status, devices.issue_status, devices.serialnumber, devices.model, devices.value, devices.worth, devices.manufacture, devices.devnumber, devices.usermanual, devices.handlingmanual, devices.devtype, devices.deprate, department.deptname
      FROM devices LEFT JOIN department ON devices.department = department.id
      $where
      ORDER BY devices.id DESC
      LIMIT $offset, $perPage";
                $rows = @mysqli_query($conn, $q);
                if ($rows && mysqli_num_rows($rows) > 0) {
                  $i = 1 + $offset;
                  while ($r = mysqli_fetch_assoc($rows)) {
                    $st = strtolower((string)$r['status']);
                    $stCls = 'secondary';
                    if ($st === 'active') $stCls = 'success';
                    elseif ($st === 'inactive') $stCls = 'secondary';
                    elseif ($st === 'under repair' || $st === 'maintenance' || $st === 'under maintenance') $stCls = 'warning';

                    $issued = (isset($r['issue_status']) && $r['issue_status'] === 'Yes');
                    $issuedBadge = $issued ? ' <span class="badge bg-warning">Issued</span>' : '';
                    $canvasId = 'bc-' . intval($r['id']);
                    $bar = htmlspecialchars($r['barcode']);
                    $canvasHtml = '<div class="barcode-container">';
                    if ($bar) {
                      $canvasHtml .= '<svg class="barcode-svg" id="' . $canvasId . '" data-barcode="' . htmlspecialchars($r['barcode'], ENT_QUOTES) . '" data-name="' . htmlspecialchars($r['devname'], ENT_QUOTES) . '" role="img"></svg>';
                      $canvasHtml .= '<div class="barcode-text small">' . htmlspecialchars($r['barcode']) . '</div>';
                    } else {
                      $canvasHtml .= '<span class="text-muted small">No barcode</span>';
                    }
                    $canvasHtml .= '</div>';

                    $actionsHtml = [
                      [
                        'class' => 'btn-sm btn-outline-secondary',
                        'icon' => 'fas fa-edit',
                        'title' => 'Edit',
                        'attrs' => [
                          'data-bs-toggle' => 'modal',
                          'data-bs-target' => '#editAssetModal',
                          'data-id' => intval($r['id']),
                          'data-name' => htmlspecialchars($r['devname'] ?? '', ENT_QUOTES),
                          'data-dept' => intval($r['department']),
                          'data-barcode' => htmlspecialchars($r['barcode'] ?? '', ENT_QUOTES),
                          'data-status' => htmlspecialchars($r['status'] ?? '', ENT_QUOTES),
                          'data-serialnumber' => htmlspecialchars($r['serialnumber'] ?? '', ENT_QUOTES),
                          'data-model' => htmlspecialchars($r['model'] ?? '', ENT_QUOTES),
                          'data-value' => htmlspecialchars($r['value'] ?? '', ENT_QUOTES),
                          'data-worth' => htmlspecialchars($r['worth'] ?? '', ENT_QUOTES),
                          'data-manufacture' => htmlspecialchars($r['manufacture'] ?? '', ENT_QUOTES),
                          'data-devnumber' => htmlspecialchars($r['devnumber'] ?? '', ENT_QUOTES),
                          'data-devtype' => htmlspecialchars($r['devtype'] ?? '', ENT_QUOTES),
                          'data-deprate' => htmlspecialchars($r['deprate'] ?? '', ENT_QUOTES)
                        ]
                      ],
                      [
                        'class' => 'btn-sm btn-outline-info transfer-asset',
                        'icon' => 'fas fa-right-left',
                        'title' => 'Transfer',
                        'attrs' => [
                          'data-bs-toggle' => 'modal',
                          'data-bs-target' => '#transferAssetModal',
                          'data-id' => intval($r['id']),
                          'data-name' => htmlspecialchars($r['devname'], ENT_QUOTES),
                          'data-dept' => intval($r['department'])
                        ]
                      ],
                      [
                        'class' => 'btn-sm btn-outline-dark print-bc',
                        'icon' => 'fas fa-print',
                        'title' => 'Print Barcode',
                        'attrs' => [
                          'data-barcode' => htmlspecialchars($r['barcode'], ENT_QUOTES),
                          'data-name' => htmlspecialchars($r['devname'], ENT_QUOTES)
                        ]
                      ],
                      [
                        'class' => 'btn-sm btn-outline-danger',
                        'icon' => 'fas fa-trash',
                        'title' => 'Delete',
                        'attrs' => [
                          'data-id' => intval($r['id']),
                          'data-name' => htmlspecialchars($r['devname'], ENT_QUOTES),
                          'data-bs-toggle' => 'modal',
                          'data-bs-target' => '#deleteAssetModal'
                        ]
                      ]
                    ];
                ?>
                    <tr>
                      <td><?php echo $i++; ?></td>
                      <td>
                        <div class="fw-semibold"><?php echo htmlspecialchars($r['devname']); ?></div>
                      </td>
                      <td><?php echo !empty($r['model']) ? htmlspecialchars($r['model']) : '<span class="text-muted">-</span>'; ?></td>
                      <td><?php echo !empty($r['serialnumber']) ? htmlspecialchars($r['serialnumber']) : '<span class="text-muted">-</span>'; ?></td>
                      <td><?php echo !empty($r['manufacture']) ? htmlspecialchars($r['manufacture']) : '<span class="text-muted">-</span>'; ?></td>
                      <td class="text-center">
                        <?php echo $canvasHtml; ?>
                      </td>
                      <td><?php echo !empty($r['deptname']) ? htmlspecialchars($r['deptname']) . $issuedBadge : '<span class="text-muted">-</span>'; ?></td>
                      <td><span class="badge bg-<?php echo $stCls; ?>"><?php echo ucwords($st); ?></span></td>
                      <td class="text-nowrap">
                        <?php if (!empty($r['value'])): ?>
                          Tzs<?php echo number_format($r['value'], 2); ?>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-end">
                        <div class="btn-group btn-group-sm">
                          <?php foreach ($actionsHtml as $btn): ?>
                            <button type="button"
                              class="btn <?php echo $btn['class']; ?>"
                              title="<?php echo $btn['title']; ?>"
                              <?php foreach ($btn['attrs'] as $attr => $val): ?>
                              <?php echo $attr; ?>=<?php echo is_numeric($val) ? $val : '"' . $val . '"'; ?>
                              <?php endforeach; ?>>
                              <i class="<?php echo $btn['icon']; ?>"></i>
                            </button>
                          <?php endforeach; ?>
                        </div>
                      </td>
                    </tr>
                <?php
                  }
                } else {
                  echo '<tr><td colspan="10" class="text-center py-4">No assets found.</td></tr>';
                }
                ?>
              </tbody>
            </table>
          </div>
          <?php
          if ($where !== '') {
            $cntRes = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM devices $where");
          } else {
            $cntRes = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM devices");
          }
          $total = 0;
          if ($cntRes) {
            $total = intval(mysqli_fetch_assoc($cntRes)['c']);
          }
          $pages = $perPage > 0 ? ceil($total / $perPage) : 1;
          echo "<div class='pagination'>";
          for ($p = 1; $p <= $pages; $p++) {
            $active = ($p === $currentPage) ? 'active' : '';
            $qs = http_build_query(array_merge($_GET, ['page' => $p]));
            echo "<a class='$active' href='?" . $qs . "'>$p</a>";
          }
          echo "</div>";
          ?>
        </div>

        <div class="modal fade" id="addAssetModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-lg">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Add Asset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body p-0">
                <ul class="nav nav-tabs" id="assetTabs" role="tablist">
                  <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="device-tab" data-bs-toggle="tab" data-bs-target="#device-tab-pane" type="button" role="tab" aria-controls="device-tab-pane" aria-selected="true">Device</button>
                  </li>
                  <li class="nav-item" role="presentation">
                    <button class="nav-link" id="furniture-tab" data-bs-toggle="tab" data-bs-target="#furniture-tab-pane" type="button" role="tab" aria-controls="furniture-tab-pane" aria-selected="false">Furniture</button>
                  </li>
                </ul>

                <div class="tab-content p-3" id="assetTabsContent">
                  <!-- Device Form -->
                  <div class="tab-pane fade show active" id="device-tab-pane" role="tabpanel" aria-labelledby="device-tab" tabindex="0">
                    <form method="post" enctype="multipart/form-data" id="deviceForm">
                      <input type="hidden" name="action" value="add">
                      <input type="hidden" name="form_type" value="device">
                      <div class="row g-3">
                        <div class="col-md-12">
                          <label class="form-label">Device Name <span class="text-danger">*</span></label>
                          <input type="text" name="devname" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Serial Number <span class="text-danger">*</span></label>
                          <input type="text" name="serialnumber" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Model</label>
                          <input type="text" name="model" class="form-control">
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Value (TZS)</label>
                          <input type="number" name="value" class="form-control" step="0.01">
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Manufacturer</label>
                          <input type="text" name="manufacture" class="form-control">
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Device Number</label>
                          <input type="text" name="devnumber" class="form-control">
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Device Type</label>
                          <select name="devtype" class="form-select">
                            <option value="">Select Type</option>
                            <option value="Medical">Medical</option>
                            <option value="Electrical">Electrical</option>
                            <option value="IT">IT Equipment</option>
                            <option value="Other">Other</option>
                          </select>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Depreciation Rate (%)</label>
                          <input type="number" name="deprate" class="form-control" value="0" min="0" max="100">
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Status</label>
                          <select name="status" class="form-select">
                            <option value="Active" selected>Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Under Maintenance">Under Maintenance</option>
                          </select>
                        </div>
                        <div class="col-12">
                          <label class="form-label">User Manual (PDF)</label>
                          <input type="file" name="usermanual" class="form-control" accept=".pdf">
                        </div>
                        <div class="col-12">
                          <label class="form-label">Handling Manual (PDF)</label>
                          <input type="file" name="handlingmanual" class="form-control" accept=".pdf">
                        </div>
                      </div>
                    </form>
                  </div>

                  <!-- Furniture Form -->
                  <div class="tab-pane fade" id="furniture-tab-pane" role="tabpanel" aria-labelledby="furniture-tab" tabindex="0">
                    <form method="post" id="furnitureForm">
                      <input type="hidden" name="action" value="add">
                      <input type="hidden" name="form_type" value="furniture">
                      <div class="row g-3">
                        <div class="col-md-12">
                          <label class="form-label">Furniture Name <span class="text-danger">*</span></label>
                          <input type="text" name="furniture_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Category</label>
                          <select name="category" class="form-select">
                            <option value="">Select Category</option>
                            <option value="Chair">Chair</option>
                            <option value="Table">Table</option>
                            <option value="Desk">Desk</option>
                            <option value="Cabinet">Cabinet</option>
                            <option value="Sofa">Sofa</option>
                            <option value="Bed">Bed</option>
                            <option value="Other">Other</option>
                          </select>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Quantity <span class="text-danger">*</span></label>
                          <input type="number" name="quantity" class="form-control" value="1" min="1" required>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Value (TZS)</label>
                          <input type="number" name="furniture_value" class="form-control" step="0.01">
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Depreciation Rate (%)</label>
                          <input type="number" name="depreciation_rate" class="form-control" value="0" min="0" max="100" step="0.01">
                        </div>
                        <div class="col-md-6">
                          <label class="form-label">Status</label>
                          <select name="furniture_status" class="form-select">
                            <option value="Active" selected>Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Disposed">Disposed</option>
                          </select>
                        </div>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" form="deviceForm" class="btn btn-primary">Save Device</button>
                <button type="submit" form="furnitureForm" class="btn btn-success d-none" id="saveFurnitureBtn">Save Furniture</button>
              </div>
            </div>
          </div>
        </div>

        <script>
          // Show/hide the appropriate save button based on active tab
          document.addEventListener('DOMContentLoaded', function() {
            const deviceTab = document.getElementById('device-tab');
            const furnitureTab = document.getElementById('furniture-tab');
            const saveDeviceBtn = document.querySelector('button[form="deviceForm"]');
            const saveFurnitureBtn = document.getElementById('saveFurnitureBtn');

            deviceTab.addEventListener('shown.bs.tab', function() {
              saveDeviceBtn.classList.remove('d-none');
              saveFurnitureBtn.classList.add('d-none');
            });

            furnitureTab.addEventListener('shown.bs.tab', function() {
              saveDeviceBtn.classList.add('d-none');
              saveFurnitureBtn.classList.remove('d-none');
            });
          });
        </script>

        <div class="modal fade" id="editAssetModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog">
            <form method="post" class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Edit Asset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit-id">
                <div class="mb-3">
                  <label class="form-label">Name</label>
                  <input type="text" name="devname" id="edit-name" class="form-control" required>
                </div>
                <div class="row g-2">
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Barcode</label>
                    <input type="text" id="edit-barcode" class="form-control" readonly>
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Serial Number</label>
                    <input type="text" name="serialnumber" id="edit-serialnumber" class="form-control">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Model</label>
                    <input type="text" name="model" id="edit-model" class="form-control">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Value</label>
                    <input type="number" step="0.01" name="value" id="edit-value" class="form-control">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Worth (auto)</label>
                    <input type="number" step="0.01" name="worth" id="edit-worth" class="form-control" readonly>
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Manufacture</label>
                    <input type="text" name="manufacture" id="edit-manufacture" class="form-control">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Device Number</label>
                    <input type="text" name="devnumber" id="edit-devnumber" class="form-control">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">User Manual (PDF)</label>
                    <input type="file" name="usermanual" id="edit-usermanual" accept="application/pdf" class="form-control">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Handling Manual (PDF)</label>
                    <input type="file" name="handlingmanual" id="edit-handlingmanual" accept="application/pdf" class="form-control">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Device Type</label>
                    <input type="text" name="devtype" id="edit-devtype" class="form-control">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Depreciation Rate</label>
                    <input type="number" step="0.01" name="deprate" id="edit-deprate" class="form-control">
                  </div>
                  <div class="col-12 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" id="edit-status" class="form-select">
                      <option value="Active">Active</option>
                      <option value="Inactive">Inactive</option>
                      <option value="Under Repair">Under Repair</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
              </div>
            </form>
          </div>
        </div>

        <div class="modal fade" id="transferAssetModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog">
            <form method="post" class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Transfer Asset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="action" value="transfer">
                <input type="hidden" name="id" id="transfer-id">
                <div class="mb-3">
                  <label class="form-label">Asset</label>
                  <input type="text" id="transfer-name" class="form-control" disabled>
                </div>
                <div class="mb-3">
                  <label class="form-label">New Department</label>
                  <select name="new_department" id="transfer-dept" class="form-select" required>
                    <option value="">Select department</option>
                    <?php foreach ($departments as $d) {
                      echo '<option value="' . intval($d['id']) . '">' . htmlspecialchars($d['deptname']) . '</option>';
                    } ?>
                  </select>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Transfer</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Barcode Viewer Modal -->
        <div class="modal fade" id="barcodeModal" tabindex="-1" aria-labelledby="barcodeModalLabel" aria-hidden="true">
          <div class="modal-dialog">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="barcodeModalLabel">Barcode Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body text-center">
                <div class="mb-2 fw-semibold" id="bcModalName"></div>
                <canvas id="bcModalCanvas"></canvas>
                <div class="small text-muted mt-2" id="bcModalCode"></div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="bcModalPrint">Print</button>
              </div>
            </div>
          </div>
        </div>

        <script>
          // Enhanced barcode rendering and interaction
          (function() {
            // Function to render barcode to an element
            function renderBarcode(element, code, options = {}) {
              if (!element || !code) return false;

              const defaults = {
                format: 'CODE128', // Barcode type
                width: 2, // Width of a single bar
                height: 50, // Barcode height
                displayValue: false, // Don't show text under barcode by default
                margin: 5, // Space around the barcode
                background: '#ffffff',
                lineColor: '#000000',
                valid: function(valid) {
                  if (!valid) {
                    console.warn('Invalid barcode:', code);
                  }
                }
              };

              try {
                // Clear any existing content
                element.innerHTML = '';

                // Create a canvas element for the barcode
                const canvas = document.createElement('canvas');
                element.appendChild(canvas);

                // Render the barcode
                JsBarcode(canvas, code, {
                  ...defaults,
                  ...options,
                  format: options.format || 'CODE128',
                  width: options.width || 2,
                  height: options.height || 50,
                  displayValue: options.displayValue !== undefined ? options.displayValue : false,
                  margin: options.margin !== undefined ? options.margin : 5,
                  background: options.background || '#ffffff',
                  lineColor: options.lineColor || '#000000',
                  valid: function(valid) {
                    if (!valid) {
                      console.warn('Invalid barcode:', code);
                    }
                  }
                });

                return true;
              } catch (error) {
                console.error('Error rendering barcode:', error);
                return false;
              }
            }

            // Render all barcodes on the page
            function renderAllBarcodes() {
              document.querySelectorAll('.barcode-svg').forEach(svg => {
                const code = svg.getAttribute('data-barcode');
                if (code) {
                  renderBarcode(svg, code, {
                    height: 40,
                    displayValue: false,
                    margin: 5
                  });
                }
              });
            }

            // Handle barcode click to show in modal
            document.addEventListener('click', function(e) {
              let code = '';
              let name = '';
              const btn = e.target.closest('.view-bc');
              const barcodeElement = e.target.closest('.barcode-container, .barcode-svg, canvas.barcode, img.barcode, svg.barcode-svg');

              if (btn) {
                code = btn.getAttribute('data-barcode') || '';
                name = btn.getAttribute('data-name') || '';
              } else if (barcodeElement) {
                code = barcodeElement.getAttribute('data-barcode') ||
                  barcodeElement.closest('[data-barcode]')?.getAttribute('data-barcode') || '';
                name = barcodeElement.getAttribute('data-name') ||
                  barcodeElement.closest('[data-name]')?.getAttribute('data-name') || '';
              } else {
                return;
              }

              if (!code) return;

              const nameEl = document.getElementById('bcModalName');
              const codeEl = document.getElementById('bcModalCode');
              const canvas = document.getElementById('bcModalCanvas');

              if (nameEl) nameEl.textContent = name || '';
              if (codeEl) codeEl.textContent = code || '';

              // Clear previous barcode
              if (canvas) {
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                // Render barcode in modal
                try {
                  JsBarcode(canvas, code, {
                    format: 'CODE128',
                    width: 2,
                    height: 80,
                    displayValue: true,
                    fontSize: 14,
                    margin: 10,
                    background: '#ffffff',
                    lineColor: '#000000'
                  });
                } catch (err) {
                  console.error('Error rendering barcode in modal:', err);
                }
              }

              // Show the modal
              const modalEl = document.getElementById('barcodeModal');
              if (modalEl) {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
              }
            });

            // Initialize barcodes when the page loads
            if (document.readyState === 'loading') {
              document.addEventListener('DOMContentLoaded', renderAllBarcodes);
            } else {
              renderAllBarcodes();
            }
          })();

          // Print from modal
          const printBtn = document.getElementById('bcModalPrint');
          if (printBtn) {
            printBtn.addEventListener('click', function() {
              const canvas = document.getElementById('bcModalCanvas');
              const nameEl = document.getElementById('bcModalName');
              const codeEl = document.getElementById('bcModalCode');
              if (!canvas) return;
              const dataUrl = canvas.toDataURL('image/png');
              const w = window.open('', '_blank');
              if (!w) return;
              const title = (nameEl ? nameEl.textContent : 'Barcode');
              const codeText = (codeEl ? codeEl.textContent : '');
              const html = `<!doctype html>
                <html><head>
                  <meta charset="utf-8">
                  <title>${title}</title>
                  <style>
                    @media print { @page { margin: 8mm; } }
                    body{ font-family: Arial, sans-serif; margin:16px; text-align:center; }
                    .name{ font-weight:600; margin-bottom:8px; }
                    img{ image-rendering: pixelated; max-width:100%; }
                    .code{ margin-top:6px; font-size:12px; color:#333; }
                  </style>
                </head>
                <body>
                  <div class="name">${title}</div>
                  <img src="${dataUrl}" alt="barcode"/>
                  <div class="code">${codeText}</div>
                  <script>window.onload=function(){ setTimeout(function(){ window.print(); window.close(); }, 200); }<\/script>
                </body></html>`;
              w.document.open();
              w.document.write(html);
              w.document.close();
            });
          }

          const editModal = document.getElementById('editAssetModal');
          if (editModal) {
            editModal.addEventListener('show.bs.modal', function(event) {
              const button = event.relatedTarget;
              const id = button.getAttribute('data-id');
              const name = button.getAttribute('data-name');
              const barcode = button.getAttribute('data-barcode');
              const status = button.getAttribute('data-status');
              const serialnumber = button.getAttribute('data-serialnumber');
              const model = button.getAttribute('data-model');
              const value = button.getAttribute('data-value');
              const worth = button.getAttribute('data-worth');
              const manufacture = button.getAttribute('data-manufacture');
              const devnumber = button.getAttribute('data-devnumber');
              const devtype = button.getAttribute('data-devtype');
              const deprate = button.getAttribute('data-deprate');
              document.getElementById('edit-id').value = id;
              document.getElementById('edit-name').value = name;
              document.getElementById('edit-barcode').value = barcode;
              document.getElementById('edit-status').value = status;
              document.getElementById('edit-serialnumber').value = serialnumber || '';
              document.getElementById('edit-model').value = model || '';
              document.getElementById('edit-value').value = value || '';
              document.getElementById('edit-worth').value = worth || '';
              document.getElementById('edit-manufacture').value = manufacture || '';
              document.getElementById('edit-devnumber').value = devnumber || '';
              document.getElementById('edit-devtype').value = devtype || '';
              document.getElementById('edit-deprate').value = deprate || '';
              // recalc worth on open
              const v = parseFloat(document.getElementById('edit-value').value || '0');
              const dr = parseFloat(document.getElementById('edit-deprate').value || '0');
              const wcalc = Math.max(0, (v * (1 - (dr / 100)))).toFixed(2);
              document.getElementById('edit-worth').value = wcalc;
            });
          }

          // Auto-calc worth for Add modal
          (function() {
            const addValue = document.querySelector('#addAssetModal input[name="value"]');
            const addDep = document.querySelector('#addAssetModal input[name="deprate"]');
            const addWorth = document.getElementById('add-worth');

            function recalc() {
              const v = parseFloat(addValue.value || '0');
              const d = parseFloat(addDep.value || '0');
              const w = Math.max(0, (v * (1 - (d / 100)))).toFixed(2);
              addWorth.value = w;
            }
            if (addValue && addDep && addWorth) {
              addValue.addEventListener('input', recalc);
              addDep.addEventListener('input', recalc);
            }
          })();

          // Auto-calc worth for Edit modal
          (function() {
            const modal = document.getElementById('editAssetModal');
            if (!modal) return;
            modal.addEventListener('input', function(e) {
              if (e.target && (e.target.id === 'edit-value' || e.target.id === 'edit-deprate')) {
                const v = parseFloat(document.getElementById('edit-value').value || '0');
                const d = parseFloat(document.getElementById('edit-deprate').value || '0');
                const w = Math.max(0, (v * (1 - (d / 100)))).toFixed(2);
                document.getElementById('edit-worth').value = w;
              }
            });
          })();

          const transferModal = document.getElementById('transferAssetModal');
          if (transferModal) {
            transferModal.addEventListener('show.bs.modal', function(event) {
              const button = event.relatedTarget;
              const id = button.getAttribute('data-id');
              const name = button.getAttribute('data-name');
              const dept = button.getAttribute('data-dept');
              document.getElementById('transfer-id').value = id;
              document.getElementById('transfer-name').value = name;
              document.getElementById('transfer-dept').value = dept;
            });
          }

          // Print barcode label (reuse on-table canvas if possible; fallback to render)
          document.querySelectorAll('.print-bc').forEach(function(btn) {
            btn.addEventListener('click', function() {
              const code = btn.getAttribute('data-barcode');
              const name = btn.getAttribute('data-name');
              if (!code) return;

              const openAndPrint = function(dataUrl) {
                const w = window.open('', '_blank');
                if (!w) return;
                const html = `<!doctype html>
                <html><head>
                  <meta charset="utf-8">
                  <title>Print Barcode</title>
                  <style>
                    @media print { @page { margin: 8mm; } }
                    body{ font-family: Arial, sans-serif; margin:16px; }
                    .label{ text-align:center; }
                    img{ image-rendering: pixelated; max-width:100%; }
                    .text{ margin-top:8px; font-size:12px; }
                  </style>
                </head>
                <body>
                  <div class="label">
                    <img src="${dataUrl}" alt="barcode"/>
                    <div class="text">${name}<br>${code}</div>
                  </div>
                  <script>window.onload=function(){ setTimeout(function(){ window.print(); window.close(); }, 200); }<\/script>
                </body></html>`;
                w.document.open();
                w.document.write(html);
                w.document.close();
              };

              try {
                // 1) Try reuse existing rendered table canvas
                let existing = null;
                document.querySelectorAll('canvas.barcode').forEach(function(cv) {
                  if (!existing && cv.getAttribute('data-barcode') === code) existing = cv;
                });
                if (existing) {
                  const url = existing.toDataURL('image/png');
                  openAndPrint(url);
                  return;
                }

                // 2) Fallback: render with JsBarcode
                if (typeof JsBarcode !== 'undefined') {
                  const off = document.createElement('canvas');
                  JsBarcode(off, code, {
                    format: 'CODE128',
                    width: 2,
                    height: 60,
                    displayValue: true,
                    fontSize: 12,
                    margin: 5
                  });
                  const dataUrl = off.toDataURL('image/png');
                  openAndPrint(dataUrl);
                  return;
                }

                throw new Error('BwipJS not available and no existing barcode canvas');
              } catch (e) {
                console.error('Print barcode error:', e);
                alert('Failed to render barcode for printing.');
              }
            });
          });

          // Render barcodes using JsBarcode
          try {
            document.querySelectorAll('.barcode-svg').forEach(function(svg) {
              const code = svg.getAttribute('data-barcode');
              if (code && code.trim() !== '') {
                JsBarcode(svg, code, {
                  format: 'CODE128',
                  width: 2,
                  height: 40,
                  displayValue: false,
                  margin: 5
                });
              }
            });
          } catch (e) {
            console.error('Error rendering barcodes:', e);
          }
        </script>

        <script>
          (function() {
            function ensureBwip(callback) {
              if (typeof BwipJS !== 'undefined') {
                callback();
                return;
              }
              // attempt dynamic load
              var s = document.createElement('script');
              s.src = 'https://cdnjs.cloudflare.com/ajax/libs/bwip-js/3.3.7/bwip-js-min.min.js';
              s.crossOrigin = 'anonymous';
              s.onload = function() {
                callback();
              };
              s.onerror = function() {
                console.warn('Failed to load BwipJS');
              };
              document.head.appendChild(s);
            }

            function renderAll(scale, height) {
              document.querySelectorAll('img.barcode').forEach(function(img) {
                var code = img.getAttribute('data-barcode') || '';
                if (!code.trim()) return;
                try {
                  if (typeof BwipJS !== 'undefined') {
                    // Render offscreen then replace with <img> for reliability
                    var off = document.createElement('canvas');
                    // eslint-disable-next-line no-undef
                    BwipJS.toCanvas(off, {
                      bcid: 'code128',
                      text: code,
                      scale: scale,
                      height: height,
                      includetext: true,
                      textxalign: 'center'
                    });
                    img.src = off.toDataURL('image/png');
                    img.setAttribute('data-rendered', '1');
                  } else {
                    console.warn('BwipJS not ready when rendering');
                  }
                } catch (_) {}
              });
            }

            function schedule() {
              ensureBwip(function() {
                // initial render
                renderAll(2.0, 9);
                // after paint
                if (window.requestAnimationFrame) {
                  requestAnimationFrame(function() {
                    renderAll(2.2, 10);
                  });
                }
                // timed retries
                setTimeout(function() {
                  renderAll(2.4, 12);
                }, 300);
                setTimeout(function() {
                  renderAll(2.6, 14);
                }, 700);
                // final retry after window load
                window.addEventListener('load', function() {
                  setTimeout(function() {
                    renderAll(2.6, 14);
                  }, 100);
                });
              });
            }
            if (document.readyState === 'loading') {
              document.addEventListener('DOMContentLoaded', schedule);
            } else {
              schedule();
            }
          })();
        </script>

        <script>
          (function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.forEach(function(tooltipTriggerEl) {
              new bootstrap.Tooltip(tooltipTriggerEl);
            });
          })();
        </script>

</body>

</html>