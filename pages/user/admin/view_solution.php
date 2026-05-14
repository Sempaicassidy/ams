<?php
// pages/user/admin/view_solution.php
require_once __DIR__ . '/../../../config/config.php';

$techId = isset($_GET['tech_id']) ? (int)$_GET['tech_id'] : 0;
if ($techId <= 0) {
  echo '<div class="alert alert-danger">Invalid technician.</div>';
  exit;
}

echo '<div class="table-responsive">';
echo '<table class="table table-sm table-striped">';
echo '<thead class="table-light"><tr>';
echo '<th>#</th><th>Method Used</th><th>Date</th>';
echo '</tr></thead><tbody>';

// Try 1: reports table
$sql1 = "SELECT COALESCE(method_used, resolution_note, '') AS method_used,
                COALESCE(created_at, updated_at, NOW()) AS ts
         FROM reports WHERE resolved_by = ?
         ORDER BY ts DESC LIMIT 100";
if ($stmt = mysqli_prepare($conn, $sql1)) {
  mysqli_stmt_bind_param($stmt, 'i', $techId);
  if (mysqli_stmt_execute($stmt)) {
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
      $i = 1;
      while ($r = mysqli_fetch_assoc($res)) {
        $m = trim((string)($r['method_used'] ?? ''));
        if ($m === '') continue;
        echo '<tr>';
        echo '<td>'. $i++ .'</td>';
        echo '<td>'. htmlspecialchars($m) .'</td>';
        echo '<td>'. htmlspecialchars($r['ts'] ?? '') .'</td>';
        echo '</tr>';
      }
      echo '</tbody></table></div>';
      exit;
    }
  }
  mysqli_stmt_close($stmt);
}

// Try 2: singular report table
$sql2 = "SELECT COALESCE(method_used, resolution_note, '') AS method_used,
                COALESCE(created_at, updated_at, NOW()) AS ts
         FROM report WHERE resolved_by = ?
         ORDER BY ts DESC LIMIT 100";
if ($stmt = mysqli_prepare($conn, $sql2)) {
  mysqli_stmt_bind_param($stmt, 'i', $techId);
  if (mysqli_stmt_execute($stmt)) {
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
      $i = 1;
      while ($r = mysqli_fetch_assoc($res)) {
        $m = trim((string)($r['method_used'] ?? ''));
        if ($m === '') continue;
        echo '<tr>';
        echo '<td>'. $i++ .'</td>';
        echo '<td>'. htmlspecialchars($m) .'</td>';
        echo '<td>'. htmlspecialchars($r['ts'] ?? '') .'</td>';
        echo '</tr>';
      }
      echo '</tbody></table></div>';
      exit;
    }
  }
  mysqli_stmt_close($stmt);
}

// Try 3: legacy isues table — if no explicit methods, show grouped issuetype as proxy
$sql3 = "SELECT issuetype AS method_used,
                COALESCE(resolved_at, reported_at, NOW()) AS ts
         FROM isues WHERE resolvedby = ? AND COALESCE(issuetype,'') <> ''
         ORDER BY ts DESC LIMIT 100";
if ($stmt = mysqli_prepare($conn, $sql3)) {
  mysqli_stmt_bind_param($stmt, 'i', $techId);
  if (mysqli_stmt_execute($stmt)) {
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
      $i = 1;
      while ($r = mysqli_fetch_assoc($res)) {
        echo '<tr>';
        echo '<td>'. $i++ .'</td>';
        echo '<td>'. htmlspecialchars($r['method_used'] ?? '') .'</td>';
        echo '<td>'. htmlspecialchars($r['ts'] ?? '') .'</td>';
        echo '</tr>';
      }
      echo '</tbody></table></div>';
      exit;
    }
  }
  mysqli_stmt_close($stmt);
}

echo '<tr><td colspan="3" class="text-muted">No solution methods recorded for this technician.</td></tr></tbody></table></div>';
