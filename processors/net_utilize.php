<?php
// processors/net_utilize.php
// Optional helper for admin "Data Usage by Device". Safe to include even if tables don't exist.
// Produces $netUsage (array of ['label' => string, 'mb' => float]) if data source is available.

$netUsage = [];
if (isset($conn) && $conn instanceof mysqli) {
  // Preferred: aggregate from a net_usage table (device_name, bytes_used)
  $sql = "SELECT device_name AS label, SUM(bytes_used)/1048576 AS mb
          FROM net_usage
          GROUP BY device_name
          ORDER BY mb DESC
          LIMIT 10";
  $try = @mysqli_query($conn, $sql);
  if ($try instanceof mysqli_result) {
    while ($row = mysqli_fetch_assoc($try)) {
      $netUsage[] = [
        'label' => (string)($row['label'] ?? ''),
        'mb' => (float)($row['mb'] ?? 0)
      ];
    }
    mysqli_free_result($try);
  } else {
    // Fallback: derive a rough metric from network_logs count per device/ip (as proxy)
    $sql2 = "SELECT COALESCE(device_name, ip_address) AS label, COUNT(*) * 5 AS mb
             FROM network_logs
             GROUP BY COALESCE(device_name, ip_address)
             ORDER BY mb DESC
             LIMIT 10";
    $try2 = @mysqli_query($conn, $sql2);
    if ($try2 instanceof mysqli_result) {
      while ($row = mysqli_fetch_assoc($try2)) {
        $netUsage[] = [
          'label' => (string)($row['label'] ?? ''),
          'mb' => (float)($row['mb'] ?? 0)
        ];
      }
      mysqli_free_result($try2);
    }
  }
}

// This file only defines $netUsage; the page JS can remain static or be wired to echo PHP arrays into JS later.
