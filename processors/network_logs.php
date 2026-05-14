<?php
// processors/network_logs.php
// Exposes $resultnetlogs for admin Network Logs table.
// Requires $conn (from config) to be available before include.

$resultnetlogs = null;
if (isset($conn) && $conn instanceof mysqli) {
  // Preferred table: network_logs with columns (log_time, ip_address, event, status)
  $sql = "SELECT log_time, ip_address, event, status FROM network_logs ORDER BY log_time DESC LIMIT 100";
  $try = @mysqli_query($conn, $sql);
  if ($try instanceof mysqli_result) {
    $resultnetlogs = $try;
  } else {
    // Fallback to generic logs table if network_logs not present
    // Map columns: logged_at -> log_time, action -> event
    $sql2 = "SELECT logged_at AS log_time, ip_address, action AS event, status FROM logs ORDER BY logged_at DESC LIMIT 100";
    $try2 = @mysqli_query($conn, $sql2);
    if ($try2 instanceof mysqli_result) {
      $resultnetlogs = $try2;
    }
  }
}
