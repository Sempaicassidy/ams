<?php
include '../../../config/config.php';

$counts = [
  'devices' => 0,
  'active' => 0,
  'issued' => 0,
  'departments' => 0,
  'req_pending' => 0,
  'ret_pending' => 0,
];

$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM devices");
if ($r && ($row = mysqli_fetch_assoc($r))) $counts['devices'] = intval($row['c']);
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM devices WHERE status='Active'");
if ($r && ($row = mysqli_fetch_assoc($r))) $counts['active'] = intval($row['c']);
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM devices WHERE status='Issued'");
if ($r && ($row = mysqli_fetch_assoc($r))) $counts['issued'] = intval($row['c']);
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM department");
if ($r && ($row = mysqli_fetch_assoc($r))) $counts['departments'] = intval($row['c']);
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_requests WHERE status='Pending'");
if ($r && ($row = mysqli_fetch_assoc($r))) $counts['req_pending'] = intval($row['c']);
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
$r = @mysqli_query($conn, "SELECT COUNT(*) c FROM device_returns WHERE status='Pending'");
if ($r && ($row = mysqli_fetch_assoc($r))) $counts['ret_pending'] = intval($row['c']);

$recent_requests = @mysqli_query($conn, "SELECT id, devname, quantity, priority, status, requested_by FROM device_requests ORDER BY id DESC LIMIT 10");
$recent_returns = @mysqli_query($conn, "SELECT dr.id, d.devname, d.barcode, dr.status, dr.requested_at, dr.processed_at FROM device_returns dr JOIN devices d ON dr.device_id=d.id ORDER BY dr.id DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manager Dashboard - PMCAM</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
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
    .kpi .value { font-size:1.4rem; font-weight:700; }
    .kpi .label { color:#6c757d; font-size:.9rem; }
  </style>
  </head>
<body>
  <div class="container-fluid">
    <div class="row">
      <nav class="col-md-2 d-none d-md-block sidebar">
        <h3><i class="fas fa-user-tie me-2"></i>PMCAM</h3>
        <a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="report.php"><i class="fas fa-chart-line"></i> Reports</a>
        <a href="setting.php"><i class="fas fa-cog"></i> Settings</a>
        <a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </nav>

      <main class="col-md-10 ms-sm-auto content">
        <div class="header bg-white p-3 rounded mb-3 d-flex justify-content-between align-items-center">
          <div>
            <h2 class="mb-0">Manager Dashboard</h2>
            <small class="text-muted">Overview of assets, requests and returns</small>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-primary"><i class="fas fa-microchip"></i></div>
                <div>
                  <div class="value"><?php echo $counts['devices']; ?></div>
                  <div class="label">Total Assets</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-success"><i class="fas fa-check-circle"></i></div>
                <div>
                  <div class="value"><?php echo $counts['active']; ?></div>
                  <div class="label">Active</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-warning"><i class="fas fa-arrow-up-from-bracket"></i></div>
                <div>
                  <div class="value"><?php echo $counts['issued']; ?></div>
                  <div class="label">Issued</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-secondary"><i class="fas fa-sitemap"></i></div>
                <div>
                  <div class="value"><?php echo $counts['departments']; ?></div>
                  <div class="label">Departments</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-info"><i class="fas fa-clipboard-list"></i></div>
                <div>
                  <div class="value"><?php echo $counts['req_pending']; ?></div>
                  <div class="label">Pending Requests</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card p-3">
              <div class="kpi">
                <div class="icon bg-danger"><i class="fas fa-clipboard-check"></i></div>
                <div>
                  <div class="value"><?php echo $counts['ret_pending']; ?></div>
                  <div class="label">Pending Returns</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-lg-7">
            <div class="card p-3">
              <h5 class="card-title mb-2"><i class="fas fa-clipboard me-2"></i>Recent Requests</h5>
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
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    if ($recent_requests && mysqli_num_rows($recent_requests) > 0) {
                      $i = 1;
                      while ($r = mysqli_fetch_assoc($recent_requests)) {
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
                    } else {
                      echo "<tr><td colspan='6' class='text-center'>No requests.</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <div class="col-lg-5">
            <div class="card p-3">
              <h5 class="card-title mb-2"><i class="fas fa-rotate-left me-2"></i>Recent Returns</h5>
              <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white">
                  <thead class="table-light">
                    <tr>
                      <th>#</th>
                      <th>Device</th>
                      <th>Barcode</th>
                      <th>Status</th>
                      <th>Requested</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    if ($recent_returns && mysqli_num_rows($recent_returns) > 0) {
                      $i = 1;
                      while ($r = mysqli_fetch_assoc($recent_returns)) {
                        echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . htmlspecialchars($r['devname']) . '</td>';
                        $bc = htmlspecialchars($r['barcode']);
                        $btn = $bc !== '' ? '<button type="button" class="btn btn-sm btn-outline-secondary ms-1 btn-view-barcode" data-barcode="'.htmlspecialchars($r['barcode'], ENT_QUOTES).'" data-name="'.htmlspecialchars($r['devname'], ENT_QUOTES).'">View</button>' : '';
                        echo '<td>' . ($bc !== '' ? $bc . ' ' . $btn : '-') . '</td>';
                        echo '<td>' . htmlspecialchars($r['status']) . '</td>';
                        echo '<td>' . htmlspecialchars($r['requested_at']) . '</td>';
                        echo '</tr>';
                        $i++;
                      }
                    } else {
                      echo "<tr><td colspan='5' class='text-center'>No returns.</td></tr>";
                    }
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

</body>
</html>
