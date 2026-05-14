<?php
// processors/fetch_Devices.php
// Exposes $result: mysqli_result of network devices for admin index page
// Requires $conn to be defined by including config before this file

$result = null;
if (isset($conn) && $conn instanceof mysqli) {
  // Primary source: network_devices table
  $sql = "SELECT device_name, serial_number, ip_address, location, status FROM network_devices ORDER BY device_name";
  $try = @mysqli_query($conn, $sql);
  if ($try instanceof mysqli_result) {
    $result = $try;
  } else {
    // Fallback: devices table if available
    $sql2 = "SELECT devname AS device_name, serialnumber AS serial_number, ip_address, location, status FROM devices ORDER BY devname";
    $try2 = @mysqli_query($conn, $sql2);
    if ($try2 instanceof mysqli_result) {
      $result = $try2;
    }
  }
}
