<?php
// pages/device/view.php
include_once '../../config/config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$bc = isset($_GET['bc']) ? trim($_GET['bc']) : '';
$device = null;
if ($bc !== '') {
    if ($stmt = $conn->prepare("SELECT d.*, dep.deptname FROM devices d LEFT JOIN department dep ON d.department = dep.id WHERE d.barcode = ? LIMIT 1")) {
        $stmt->bind_param('s', $bc);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            $device = $res && $res->num_rows === 1 ? $res->fetch_assoc() : null;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Device Details</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-4">
    <div class="d-flex align-items-center mb-3">
      <i class="fas fa-microchip me-2 text-primary"></i>
      <h4 class="mb-0">Device Details</h4>
    </div>

    <?php if ($bc === ''): ?>
      <div class="alert alert-warning">No barcode provided.</div>
    <?php elseif (!$device): ?>
      <div class="alert alert-danger">No device found for barcode: <strong><?php echo htmlspecialchars($bc); ?></strong></div>
    <?php else: ?>
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <div class="mb-2"><strong>Name:</strong> <?php echo htmlspecialchars($device['devname'] ?? '-'); ?></div>
              <div class="mb-2"><strong>Model:</strong> <?php echo htmlspecialchars($device['model'] ?? '-'); ?></div>
              <div class="mb-2"><strong>Serial Number:</strong> <?php echo htmlspecialchars($device['serialnumber'] ?? '-'); ?></div>
              <div class="mb-2"><strong>Manufacturer:</strong> <?php echo htmlspecialchars($device['manufacture'] ?? '-'); ?></div>
            </div>
            <div class="col-md-6">
              <div class="mb-2"><strong>Department:</strong> <?php echo htmlspecialchars($device['deptname'] ?? '-'); ?></div>
              <div class="mb-2"><strong>Status:</strong> <?php echo htmlspecialchars($device['status'] ?? '-'); ?></div>
              <div class="mb-2"><strong>Barcode:</strong> <?php echo htmlspecialchars($device['barcode'] ?? '-'); ?></div>
              <div class="mb-2"><strong>Type:</strong> <?php echo htmlspecialchars($device['devtype'] ?? '-'); ?></div>
            </div>
          </div>

          <hr>
          <div class="row g-3">
            <div class="col-md-6">
              <strong>User Manual:</strong>
              <?php if (!empty($device['usermanual'])): ?>
                <a class="btn btn-sm btn-outline-primary ms-2" target="_blank" href="../../processors/view_file.php?path=<?php echo urlencode($device['usermanual']); ?>">Open</a>
              <?php else: ?>
                <span class="text-muted ms-2">Not available</span>
              <?php endif; ?>
            </div>
            <div class="col-md-6">
              <strong>Handling Manual:</strong>
              <?php if (!empty($device['handlingmanual'])): ?>
                <a class="btn btn-sm btn-outline-primary ms-2" target="_blank" href="../../processors/view_file.php?path=<?php echo urlencode($device['handlingmanual']); ?>">Open</a>
              <?php else: ?>
                <span class="text-muted ms-2">Not available</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="mt-3">
      <a href="javascript:history.back()" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
  </div>
</body>
</html>
