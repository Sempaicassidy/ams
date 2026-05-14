<?php
include '../../../config/config.php';

// Fetch all devices with department names
$query = "SELECT 
    devices.id, 
    devices.devname AS device_name, 
    devices.serialnumber AS serial_number, 
    devices.manufacture, 
    devices.model, 
    devices.devtype, 
    devices.value, 
    devices.deprate, 
    devices.worth, 
    devices.barcode, 
    devices.status, 
    department.deptname 
 FROM devices 
 LEFT JOIN department ON devices.department = department.id
 ORDER BY devices.id DESC"; // Au mpangilio unaotaka

$result = $conn->query($query);

// Check for success/error messages
$success_msg = $_GET['success'] ?? '';
$error_msg   = $_GET['error'] ?? '';



if (isset($_GET['delete'])) {
    $device_id = intval($_GET['delete']);

    // Delete device
    $delete = $conn->query("DELETE FROM devices WHERE id = $device_id");

    if ($delete) {
        header("Location: devices.php?success=Device deleted successfully!");
        exit;
    } else {
        $error = $conn->error;
        header("Location: devices.php?error=Failed to delete device: $error");
        exit;
    }
} 
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>PMCAM</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
  <style>
    body {
      background-color: #f4f6f9;
      font-family: 'Segoe UI', sans-serif;
    }

    .sidebar {
      height: 100vh;
      background: linear-gradient(180deg, #007bff, #004aad);
      color: #fff;
      padding: 1.5rem 1rem;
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
      gap: .75rem;
      padding: .75rem 1rem;
      border-radius: 10px;
      color: #fff;
      text-decoration: none;
      transition: all .3s ease;
      font-size: .95rem;
    }

    .sidebar a:hover,
    .sidebar a.active {
      background-color: rgba(255, 255, 255, .15);
      transform: translateX(5px);
    }

    .page-header {
      background-color: #fff;
      padding: 1rem 2rem;
      box-shadow: 0 2px 4px rgba(0, 0, 0, .05);
      margin-bottom: 2rem;
      border-radius: .5rem;
    }

    .table {
      background: #fff;
      border-radius: .5rem;
      overflow: hidden;
      box-shadow: 0 2px 5px rgba(0, 0, 0, .05);
    }

    .table th {
      background: #004aad;
      color: #fff;
      text-align: center;
      font-weight: 600;
    }

    .table td {
      text-align: center;
      vertical-align: middle;
    }

    .btn-primary,
    .btn-secondary {
      border-radius: 25px;
      padding: .5rem 1.25rem;
      font-weight: 500;
    }
  </style>
</head>

<body>
  <div class="container-fluid">
    <div class="row">
      <!-- Sidebar -->
      <nav class="col-md-2 d-none d-md-block sidebar">
        <h3><i class="fas fa-brain me-2"></i>PMCAM</h3>
        <a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="users.php"><i class="fas fa-users-cog"></i> Manage Users</a>
        <a href="#" class="active"><i class="fas fa-microchip"></i> Manage Assets</a>
        <a href="report.php"><i class="fas fa-chart-line"></i> Reports</a>
        <a href="setting.php"><i class="fas fa-cog"></i> Settings</a>
        <a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </nav>

      <main class="col-md-10 p-4">
        <div class="page-header">
        <h2 class="mb-0">Welcome, Admin</h2>
          <p class="text-muted color-danger">This is the dashboard for the admin, <b class="text-danger">be sure to use it wisely</b></p>
        </div>
        <div class="d-flex justify-content-end mb-3">
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDeviceModal">
            <i class="fas fa-plus"></i> Add New Asset
          </button>
        </div>

        <?php if ($success_msg): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <div class="card p-3">
          <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Device Name</th>
                  <th>Manufacturer</th>
                  <th>Serial Number</th>
                  <th>Asset Model</th>
                  <th>Asset Type</th>
                  <th>Asset Worth</th>
                  <th>Depreciation Rate</th>
                  <th>Current Worth</th>
                  <th>Asset Barcode</th>
                  <th>Department</th>
                  <th>Asset Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if ($result && $result->num_rows > 0) {
                  $i = 1;
                  while ($row = $result->fetch_assoc()) {
                    $statusClass = ($row['status'] == 'active') ? 'success' : (($row['status'] == 'maintenance') ? 'warning' : 'secondary');
                    echo "
      <tr>
        <td>{$i}</td>
        <td>" . htmlspecialchars($row['device_name']) . "</td>
        <td>" . htmlspecialchars($row['manufacture']) . "</td>
        <td>" . htmlspecialchars($row['serial_number']) . "</td>
        <td>" . htmlspecialchars($row['model']) . "</td>
        <td>" . htmlspecialchars($row['devtype']) . "</td>
        <td>" . htmlspecialchars($row['value']) . "</td>
        <td>" . htmlspecialchars($row['deprate']) . "</td>
        <td>" . htmlspecialchars($row['worth']) . "</td>
        <td>" . (
            ($row['barcode'] !== '' && $row['barcode'] !== null)
              ? (htmlspecialchars($row['barcode']) . " <button type='button' class='btn btn-sm btn-outline-secondary ms-1 btn-view-barcode' data-barcode='" . htmlspecialchars($row['barcode'], ENT_QUOTES) . "' data-name='" . htmlspecialchars($row['device_name'], ENT_QUOTES) . "'>View</button>")
              : "-"
          ) . "</td>
        <td>" . htmlspecialchars($row['deptname']) . "</td>
        <td><span class='badge bg-{$statusClass}'>" . htmlspecialchars(ucfirst($row['status'])) . "</span></td>
        <td>
          <button class='btn btn-sm btn-info' data-bs-toggle='modal' data-bs-target='#viewDeviceModal' onclick='viewDevice(" . json_encode($row) . ")'>
            <i class='fas fa-eye'></i>
          </button>
          <a href='devices.php?edit=" . $row['id'] . "' class='btn btn-warning btn-sm'>
            <i class='fas fa-edit'></i> Edit
          </a>
          <a href='devices.php?delete=" . $row['id'] . "' class='btn btn-danger btn-sm'>
            <i class='fas fa-trash'></i> Delete
          </a>
        </td>
      </tr>
    ";
                    $i++;
                  }
                } else {
                  echo "<tr><td colspan='8' class='text-center text-muted'>No devices found</td></tr>";
                }
                ?>

              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  </div>

  <!-- View Device Modal -->
  <div class="modal fade" id="viewDeviceModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">View Device</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body"></div>
      </div>
    </div>
  </div>
  <?php


  $editDevice = null; // default

  // --- 1️⃣ Fetch device for editing ---
  if (isset($_GET['edit'])) {
    $deviceId = intval($_GET['edit']);
    $query = $conn->query("SELECT * FROM devices WHERE id = $deviceId");

    if ($query && $query->num_rows > 0) {
      $editDevice = $query->fetch_assoc();
    } else {
      $editDevice = null;
    }
  }
  ?>

  <!-- Update Device Modal -->
  <div class="modal fade <?= isset($editDevice) ? 'show' : '' ?>" id="updateDeviceModal" tabindex="-1" style="<?= isset($editDevice) ? 'display:block;' : '' ?>">
    <div class="modal-dialog">
      <div class="modal-content">
        <form action="update_device.php" method="POST">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Update Device</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="device_id" value="<?= $editDevice['id'] ?? '' ?>">

            <input type="text" name="devname" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['devname'] ?? '') ?>" placeholder="Device Name" required>
            <input type="text" name="serialnumber" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['serialnumber'] ?? '') ?>" placeholder="Serial Number" required>
            <input type="text" name="model" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['model'] ?? '') ?>" placeholder="Model" required>
            <input type="text" name="manufacture" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['manufacture'] ?? '') ?>" placeholder="Manufacturer" required>
            <input type="text" name="barcode" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['barcode'] ?? '') ?>" placeholder="Barcode" required>
            <input type="text" name="deptname" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['deptname'] ?? '') ?>" placeholder="Department" required>
            <input type="text" name="devtype" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['devtype'] ?? '') ?>" placeholder="Device Type" required>
            <input type="number" step="0.01" name="value" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['value'] ?? '') ?>" placeholder="Value" required>
            <input type="number" step="0.01" name="deprate" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['deprate'] ?? '') ?>" placeholder="Depreciation Rate (%)" required>
            <input type="number" step="0.01" name="worth" class="form-control mb-2" value="<?= htmlspecialchars($editDevice['worth'] ?? '') ?>" placeholder="Current Worth" required>

            <select name="status" class="form-select mb-2" required>
              <option value="active" <?= (isset($editDevice) && $editDevice['status'] == 'active') ? 'selected' : '' ?>>Active</option>
              <option value="maintenance" <?= (isset($editDevice) && $editDevice['status'] == 'maintenance') ? 'selected' : '' ?>>Maintenance</option>
              <option value="inactive" <?= (isset($editDevice) && $editDevice['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary w-100">Save Changes</button>
          </div>
        </form>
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
          <div class="mb-2 fw-semibold" id="bcDeviceName"></div>
          <svg id="bcSvg"></svg>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="button" class="btn btn-primary" id="bcPrintBtn">Print</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      <?php if (isset($editDevice)): ?>
        var editModal = new bootstrap.Modal(document.getElementById('updateDeviceModal'));
        editModal.show();
      <?php endif; ?>
    });
  </script>

  <script>
    function viewDevice(data) {
      const modal = document.querySelector('#viewDeviceModal .modal-body');
      modal.innerHTML = `
    <p><strong>Device Name:</strong> ${data.devname}</p>
    <p><strong>Department:</strong> ${data.deptname}</p>
    <p><strong>Manufacturer:</strong> ${data.manufacture}</p>
    <p><strong>Serial Number:</strong> ${data.serialnumber}</p>
    <p><strong>Model:</strong> ${data.model}</p>
    <p><strong>Device Type:</strong> ${data.devtype}</p>
    <p><strong>Status:</strong> 
      <span class="badge bg-${data.status=='active'?'success':(data.status=='maintenance'?'warning':'secondary')}">
        ${data.status}
      </span>
    </p>
  `;
    }

    function editDevice(data) {
      document.getElementById('upd_device_id').value = data.id;
      document.getElementById('upd_device_name').value = data.devname;
      document.getElementById('upd_serial_number').value = data.serialnumber;
      document.getElementById('upd_mac_address').value = data.mac_address || '';
      document.getElementById('upd_location').value = data.location || '';
      document.getElementById('upd_status').value = data.status;
    }
  </script>

  <script>
    (function(){
      document.addEventListener('click', function(e){
        const btn = e.target.closest('.btn-view-barcode');
        if (!btn) return;
        const code = btn.getAttribute('data-barcode') || '';
        const name = btn.getAttribute('data-name') || '';
        const svg = document.getElementById('bcSvg');
        const nameEl = document.getElementById('bcDeviceName');
        if (nameEl) nameEl.textContent = name;
        if (svg && typeof JsBarcode !== 'undefined' && code) {
          while (svg.firstChild) svg.removeChild(svg.firstChild);
          JsBarcode(svg, code, { format: 'CODE128', width: 2, height: 80, displayValue: true, fontSize: 14 });
          const modalEl = document.getElementById('barcodeModal');
          if (modalEl) { new bootstrap.Modal(modalEl).show(); }
        }
      });

      const printBtn = document.getElementById('bcPrintBtn');
      if (printBtn) {
        printBtn.addEventListener('click', function(){
          const svg = document.getElementById('bcSvg');
          const nameEl = document.getElementById('bcDeviceName');
          if (!svg) return;
          const w = window.open('', '_blank'); if (!w) return;
          const title = nameEl ? nameEl.textContent : 'Device Barcode';
          w.document.write('<html><head><title>'+title+'</title><style>body{font-family:Arial,Helvetica,sans-serif;text-align:center;margin:20px;} .name{margin-bottom:8px;font-weight:600;}</style></head><body>');
          if (nameEl) w.document.write('<div class="name">'+title+'</div>');
          w.document.write(svg.outerHTML);
          w.document.write('<script>window.onload=function(){window.print();setTimeout(function(){window.close();},200);};<\/script>');
          w.document.write('</body></html>');
          w.document.close();
        });
      }
    })();
  </script>

  <!-- Add Device Modal -->
  <div class="modal fade" id="addDeviceModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form action="add_device.php" method="POST">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Add New Device</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="text" name="devname" placeholder="Device Name" class="form-control mb-2" required>
            <input type="text" name="manufacture" placeholder="Manufacturer" class="form-control mb-2" required>
            <input type="text" name="serialnumber" placeholder="Serial Number" class="form-control mb-2" required>
            <input type="text" name="model" placeholder="Model" class="form-control mb-2" required>
            <input type="text" name="devtype" placeholder="Device Type" class="form-control mb-2" required>
            <input type="number" step="0.01" name="value" placeholder="Purchase Cost" class="form-control mb-2" required>
            <input type="number" step="0.01" name="deprate" placeholder="Depreciation Rate (%)" class="form-control mb-2" required>
            <select name="department" class="form-select mb-2" required>
              <option value="">Select Department</option>
              <?php
              $dept_q = $conn->query("SELECT * FROM department");
              while ($d = $dept_q->fetch_assoc()) {
                echo "<option value='{$d['id']}'>{$d['deptname']}</option>";
              }
              ?>
            </select>
            <select name="status" class="form-select mb-2" required>
              <option value="active">Active</option>
              <option value="maintenance">Maintenance</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary w-100">Save Device</button>
          </div>
        </form>
      </div>
    </div>
  </div>

</body>

</html>