<?php
// processors/fetch_dashbord_status.php
// Provides: $totalUsers, $activeDevices, $pendingIssues, $totalDevices
// Assumes $conn is available (included before this file)

$totalUsers = 0;
$totalDevices = 0;
$activeDevices = 0;
$pendingIssues = 0;

// Simple counts with minimal fallbacks and safe defaults
if (isset($conn) && $conn instanceof mysqli) {
  // Total users
  if ($res = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM users")) {
    if ($row = mysqli_fetch_assoc($res)) {
      $totalUsers = (int)($row['c'] ?? 0);
    }
    mysqli_free_result($res);
  }

  // Devices (try devices, fallback to network_devices)
  if ($res = @mysqli_query($conn, "SELECT COUNT(*) AS total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) AS active FROM devices")) {
    if ($row = mysqli_fetch_assoc($res)) {
      $totalDevices = (int)($row['total'] ?? 0);
      $activeDevices = (int)($row['active'] ?? 0);
    }
    mysqli_free_result($res);
  } else if ($res = @mysqli_query($conn, "SELECT COUNT(*) AS total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) AS active FROM network_devices")) {
    if ($row = mysqli_fetch_assoc($res)) {
      $totalDevices = (int)($row['total'] ?? 0);
      $activeDevices = (int)($row['active'] ?? 0);
    }
    mysqli_free_result($res);
  }

  // Pending issues (try isues, fallback to issues)
  // if ($res = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM isues WHERE status='pending'")) {
  //   if ($row = mysqli_fetch_assoc($res)) {
  //     $pendingIssues = (int)($row['c'] ?? 0);
  //   }
  //   mysqli_free_result($res);
  // } else if ($res = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM issues WHERE status='pending'")) {
  //   if ($row = mysqli_fetch_assoc($res)) {
  //     $pendingIssues = (int)($row['c'] ?? 0);
  //   }
  //   mysqli_free_result($res);
  // }
}

