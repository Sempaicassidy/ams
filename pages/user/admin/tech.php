<?php
include '../../../config/config.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>PMCTEMO</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    body {
      background-color: #f4f6f9;
      font-family: 'Segoe UI', sans-serif;
    }

    .sidebar {
      background: linear-gradient(180deg, #007bff, #0056b3);
      color: #fff;
      padding: 1rem;
      height: 100vh;
    }

    .sidebar a {
      display: block;
      color: #fff;
      padding: 0.75rem;
      text-decoration: none;
      margin-bottom: 0.5rem;
      border-radius: 0.25rem;
    }

    .sidebar a:hover,
    .sidebar a.active {
      background-color: #004090;
    }

    .page-header {
      padding: 1rem 2rem;
      background-color: #fff;
      border-bottom: 1px solid #dee2e6;
      margin-bottom: 1rem;
    }

    .card {
      border-radius: 0.75rem;
      box-shadow: 0 0.125rem 0.5rem rgba(0, 0, 0, 0.1);
    }
  </style>
</head>

<body>
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-2 sidebar">
        <h4><i class="fas fa-brain me-2"></i>PMCTEMO</h4>
        <a href="../admin/index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="../admin/users.php"><i class="fas fa-users-cog"></i> Manage Users</a>
        <a href="../admin/tech.php" class="active"><i class="fas fa-user-md"></i> Technicians</a>
        <a href="../admin/devices.php"><i class="fas fa-microchip"></i> Devices</a>
        <a href="../admin/livescan.php"><i class="fas fa-wifi"></i> Live Scan</a>
        <a href="../admin/report.php"><i class="fas fa-chart-line"></i> Reports</a>
        <a href="../admin/setting.php"><i class="fas fa-cog"></i> Settings</a>
        <a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
      <div class="col-md-10">
        <div class="page-header">
          <h4 class="mb-0"><i class="fas fa-tools me-2"></i>Technician Solutions Overview</h4>
          <p class="text-muted">Track how technicians solve issues across the system</p>
        </div>

        <div class="card p-4">
          <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Technician</th>
                  <th>Department</th>
                  <th>Solutions Given</th>
                  <th>Methods Used</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php
                // Prefer pulling technician metrics from reports table
                // 1) Try 'reports' with position filter, then role filter, then no filter
                $q_reports_pos = "SELECT 
                                    u.id AS tech_id,
                                    COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                    COALESCE(d.deptname, u.department) AS department,
                                    COUNT(r.id) AS solutions,
                                    GROUP_CONCAT(DISTINCT r.method_used SEPARATOR ', ') AS methods
                                  FROM users u
                                  LEFT JOIN department d ON d.id = u.department
                                  LEFT JOIN reports r ON u.id = r.resolved_by
                                  WHERE u.position = 'technician'
                                  GROUP BY u.id";
                $result = @mysqli_query($conn, $q_reports_pos);
                if ($result === false) {
                  $q_reports_role = "SELECT 
                                        u.id AS tech_id,
                                        COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                        COALESCE(d.deptname, u.department) AS department,
                                        COUNT(r.id) AS solutions,
                                        GROUP_CONCAT(DISTINCT r.method_used SEPARATOR ', ') AS methods
                                      FROM users u
                                      LEFT JOIN department d ON d.id = u.department
                                      LEFT JOIN reports r ON u.id = r.resolved_by
                                      WHERE u.role = 'technician'
                                      GROUP BY u.id";
                  $result = @mysqli_query($conn, $q_reports_role);
                }
                if ($result === false) {
                  $q_reports_all = "SELECT 
                                      u.id AS tech_id,
                                      COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                      COALESCE(d.deptname, u.department) AS department,
                                      COUNT(r.id) AS solutions,
                                      GROUP_CONCAT(DISTINCT r.method_used SEPARATOR ', ') AS methods
                                    FROM users u
                                    LEFT JOIN department d ON d.id = u.department
                                    LEFT JOIN reports r ON u.id = r.resolved_by
                                    GROUP BY u.id";
                  $result = @mysqli_query($conn, $q_reports_all);
                }

                // 2) Try 'report' (singular) with similar fallbacks
                if ($result === false) {
                  $q_report_pos = "SELECT 
                                      u.id AS tech_id,
                                      COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                      COALESCE(d.deptname, u.department) AS department,
                                      COUNT(r.id) AS solutions,
                                      GROUP_CONCAT(DISTINCT r.method_used SEPARATOR ', ') AS methods
                                    FROM users u
                                    LEFT JOIN department d ON d.id = u.department
                                    LEFT JOIN report r ON u.id = r.resolved_by
                                    WHERE u.position = 'technician'
                                    GROUP BY u.id";
                  $result = @mysqli_query($conn, $q_report_pos);
                  if ($result === false) {
                    $q_report_role = "SELECT 
                                        u.id AS tech_id,
                                        COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                        COALESCE(d.deptname, u.department) AS department,
                                        COUNT(r.id) AS solutions,
                                        GROUP_CONCAT(DISTINCT r.method_used SEPARATOR ', ') AS methods
                                      FROM users u
                                      LEFT JOIN department d ON d.id = u.department
                                      LEFT JOIN report r ON u.id = r.resolved_by
                                      WHERE u.role = 'technician'
                                      GROUP BY u.id";
                    $result = @mysqli_query($conn, $q_report_role);
                  }
                  if ($result === false) {
                    $q_report_all = "SELECT 
                                        u.id AS tech_id,
                                        COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                        COALESCE(d.deptname, u.department) AS department,
                                        COUNT(r.id) AS solutions,
                                        GROUP_CONCAT(DISTINCT r.method_used SEPARATOR ', ') AS methods
                                      FROM users u
                                      LEFT JOIN department d ON d.id = u.department
                                      LEFT JOIN report r ON u.id = r.resolved_by
                                      GROUP BY u.id";
                    $result = @mysqli_query($conn, $q_report_all);
                  }
                }

                // 3) Try legacy 'isues' (position -> role -> all)
                if ($result === false) {
                  $q_isues_pos = "SELECT 
                                    u.id AS tech_id,
                                    COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                    COALESCE(d.deptname, u.department) AS department,
                                    COUNT(i.id) AS solutions,
                                    GROUP_CONCAT(DISTINCT i.issuetype SEPARATOR ', ') AS methods
                                  FROM users u
                                  LEFT JOIN department d ON d.id = u.department
                                  LEFT JOIN isues i ON u.id = i.resolvedby
                                  WHERE u.position = 'technician'
                                  GROUP BY u.id";
                  $result = @mysqli_query($conn, $q_isues_pos);
                  if ($result === false) {
                    $q_isues_role = "SELECT 
                                      u.id AS tech_id,
                                      COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                      COALESCE(d.deptname, u.department) AS department,
                                      COUNT(i.id) AS solutions,
                                      GROUP_CONCAT(DISTINCT i.issuetype SEPARATOR ', ') AS methods
                                    FROM users u
                                    LEFT JOIN department d ON d.id = u.department
                                    LEFT JOIN isues i ON u.id = i.resolvedby
                                    WHERE u.role = 'technician'
                                    GROUP BY u.id";
                    $result = @mysqli_query($conn, $q_isues_role);
                  }
                  if ($result === false) {
                    $q_isues_all = "SELECT 
                                      u.id AS tech_id,
                                      COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                      COALESCE(d.deptname, u.department) AS department,
                                      COUNT(i.id) AS solutions,
                                      GROUP_CONCAT(DISTINCT i.issuetype SEPARATOR ', ') AS methods
                                    FROM users u
                                    LEFT JOIN department d ON d.id = u.department
                                    LEFT JOIN isues i ON u.id = i.resolvedby
                                    GROUP BY u.id";
                    $result = @mysqli_query($conn, $q_isues_all);
                  }
                }

                // 4) Users-only fallback (position -> role -> all)
                if ($result === false) {
                  $u_pos = "SELECT u.id AS tech_id,
                                  COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                  COALESCE(d.deptname, u.department) AS department,
                                  0 AS solutions,
                                  NULL AS methods
                            FROM users u
                            LEFT JOIN department d ON d.id = u.department
                            WHERE u.position = 'technician'";
                  $result = @mysqli_query($conn, $u_pos);
                  if ($result === false) {
                    $u_role = "SELECT u.id AS tech_id,
                                    COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                    COALESCE(d.deptname, u.department) AS department,
                                    0 AS solutions,
                                    NULL AS methods
                              FROM users u
                              LEFT JOIN department d ON d.id = u.department
                              WHERE u.role = 'technician'";
                    $result = @mysqli_query($conn, $u_role);
                  }
                  if ($result === false) {
                    $u_all = "SELECT u.id AS tech_id,
                                   COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.lastname,''))), ''), u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)) AS full_name,
                                   COALESCE(d.deptname, u.department) AS department,
                                   0 AS solutions,
                                   NULL AS methods
                              FROM users u
                              LEFT JOIN department d ON d.id = u.department";
                    $result = @mysqli_query($conn, $u_all);
                  }
                }

                if ($result === false) {
                  echo '<tr><td colspan="6" class="text-danger">Failed to load technicians: ' . htmlspecialchars(mysqli_error($conn)) . '</td></tr>';
                } elseif (mysqli_num_rows($result) === 0) {
                  echo '<tr><td colspan="6" class="text-muted">No records found.</td></tr>';
                } else {
                  $i = 1;
                  while ($row = mysqli_fetch_assoc($result)) {
                    echo "<tr>";
                    echo "<td>" . $i++ . "</td>";
                    echo "<td>" . htmlspecialchars($row['full_name'] ?? '') . "</td>";
                    echo "<td>" . htmlspecialchars($row['department'] ?? '') . "</td>";
                    echo "<td><span class='badge bg-success'>" . htmlspecialchars($row['solutions'] ?? '0') . "</span></td>";
                    $methods = trim((string)($row['methods'] ?? ''));
                    echo "<td>" . ($methods !== '' ? htmlspecialchars($methods) : '<span class=\'text-muted\'>—</span>') . "</td>";
                    echo "<td>
                            <button class='btn btn-info btn-sm' data-bs-toggle='modal' data-bs-target='#problemModal' onclick='loadProblem(" . (int)$row['tech_id'] . ")'><i class='fas fa-eye'></i> View Problem</button>
                            <button class='btn btn-success btn-sm' data-bs-toggle='modal' data-bs-target='#solutionModal' onclick='loadSolution(" . (int)$row['tech_id'] . ")'><i class='fas fa-lightbulb'></i> View Solution</button>
                          </td>";
                    echo "</tr>";
                  }
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Problem Modal -->
  <div class="modal fade" id="problemModal" tabindex="-1" aria-labelledby="problemModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">

    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="problemModalLabel">Technician Problem Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body" id="problemDetails">
          <!-- Content loaded by JS -->
        </div>
      </div>
    </div>
  </div>

  <!-- Solution Modal -->
  <div class="modal fade" id="solutionModal" tabindex="-1" aria-labelledby="solutionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="solutionModalLabel">Technician Solutions</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body" id="solutionDetails">
          <!-- Content loaded by JS -->
        </div>
      </div>
    </div>
  </div>

  <script>
    function loadProblem(tech_id) {
      fetch('view_problem.php?tech_id=' + tech_id)
        .then(res => res.text())
        .then(html => {
          document.getElementById("problemDetails").innerHTML = html;
        });
    }

    function loadSolution(tech_id) {
      fetch('view_solution.php?tech_id=' + tech_id)
        .then(res => res.text())
        .then(html => {
          document.getElementById("solutionDetails").innerHTML = html;
        });
    }
  </script>

</body>

</html>
