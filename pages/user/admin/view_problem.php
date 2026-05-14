<?php
// pages/user/admin/view_problem.php
require_once __DIR__ . '/../../../config/config.php';

$techId = isset($_GET['tech_id']) ? (int)$_GET['tech_id'] : 0;
if ($techId <= 0) {
  echo '<div class="alert alert-danger">Invalid technician.</div>';
  exit;
}

echo '<div class="table-responsive">';
echo '<table class="table table-sm table-striped">';
echo '<thead class="table-light"><tr>';
echo '<th>#</th><th>Problem</th><th>Description</th><th>Date</th>';
echo '</tr></thead><tbody>';

// Try 1: reports table (problems resolved by technician)
$sql1 = "SELECT id, COALESCE(problem_title, issue_title, CONCAT('Report #', id)) AS title,
                COALESCE(description, details, '') AS descr,
                COALESCE(created_at, reported_at, updated_at, NOW()) AS ts
         FROM reports WHERE resolved_by = ?
         ORDER BY ts DESC LIMIT 100";
if ($stmt = mysqli_prepare($conn, $sql1)) {
  mysqli_stmt_bind_param($stmt, 'i', $techId);
  if (mysqli_stmt_execute($stmt)) {
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
      $i = 1;
      while ($r = mysqli_fetch_assoc($res)) {
        echo '<tr>';
        echo '<td>'. $i++ .'</td>';
        echo '<td>'. htmlspecialchars($r['title'] ?? '') .'</td>';
        echo '<td>'. htmlspecialchars($r['descr'] ?? '') .'</td>';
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
$sql2 = "SELECT id, COALESCE(problem_title, issue_title, CONCAT('Report #', id)) AS title,
                COALESCE(description, details, '') AS descr,
                COALESCE(created_at, reported_at, updated_at, NOW()) AS ts
         FROM report WHERE resolved_by = ?
         ORDER BY ts DESC LIMIT 100";
if ($stmt = mysqli_prepare($conn, $sql2)) {
  mysqli_stmt_bind_param($stmt, 'i', $techId);
  if (mysqli_stmt_execute($stmt)) {
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
      $i = 1;
      while ($r = mysqli_fetch_assoc($res)) {
        echo '<tr>';
        echo '<td>'. $i++ .'</td>';
        echo '<td>'. htmlspecialchars($r['title'] ?? '') .'</td>';
        echo '<td>'. htmlspecialchars($r['descr'] ?? '') .'</td>';
        echo '<td>'. htmlspecialchars($r['ts'] ?? '') .'</td>';
        echo '</tr>';
      }
      echo '</tbody></table></div>';
      exit;
    }
  }
  mysqli_stmt_close($stmt);
}

// Try 3: legacy isues table (resolvedby)
$sql3 = "SELECT id,
                COALESCE(issuetype, 'Issue') AS title,
                COALESCE(description, details, '') AS descr,
                COALESCE(resolved_at, reported_at, NOW()) AS ts
         FROM isues WHERE resolvedby = ?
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
        echo '<td>'. htmlspecialchars($r['title'] ?? '') .'</td>';
        echo '<td>'. htmlspecialchars($r['descr'] ?? '') .'</td>';
        echo '<td>'. htmlspecialchars($r['ts'] ?? '') .'</td>';
        echo '</tr>';
      }
      echo '</tbody></table></div>';
      exit;
    }
  }
  mysqli_stmt_close($stmt);
}

echo '<tr><td colspan="4" class="text-muted">No problems found for this technician.</td></tr></tbody></table></div>';
