<?php
include '../../../config/config.php';
include '../../../processors/fetch_dashbord_status.php';
include '../../../processors/fetch_Devices.php';
include '../../../processors/network_logs.php';
include '../../../processors/net_utilize.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PMCAM</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background-color: #f4f6f9;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

  /* Sidebar */
  .sidebar {
      height: 100vh;
      background: linear-gradient(180deg, #007bff, #004aad);
      color: #fff;
      padding: 1.5rem 1rem;
      box-shadow: 2px 0 10px rgba(0,0,0,0.1);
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
      gap: 0.75rem;
      padding: 0.75rem 1rem;
      border-radius: 10px;
      color: #fff;
      text-decoration: none;
      transition: all 0.3s ease;
      font-size: 0.95rem;
    }
    .sidebar a:hover, .sidebar a.active {
      background-color: rgba(255,255,255,0.15);
      transform: translateX(5px);
    }
    .content {
      padding: 2rem;
      position: relative;
    }

    .card {
      border-radius: 1rem;
      box-shadow: 0 0.125rem 0.5rem rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }

    .card-title {
      font-weight: bold;
    }

    .header {
      background-color: #fff;
      padding: 1rem 2rem;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
      margin-bottom: 2rem;
      border-radius: 0.5rem;
    }

    .radar-wrapper {
      position: relative;
      height: 50%;
      width: 100%;
      padding-bottom: 100%;
      background: radial-gradient(circle at center, #0f1626 0%, #000c1a 100%);
      border-radius: 50%;
      overflow: hidden;
      box-shadow: 0 0 20px rgba(0, 255, 255, 0.3);
    }

    .radar-sweep {
      position: absolute;
      top: 0;
      left: 50%;
      width: 2px;
      height: 100%;
      background: linear-gradient(to top, rgba(0, 255, 255, 0.6), transparent);
      transform-origin: bottom center;
      animation: sweep 5s linear infinite;
      z-index: 10;
    }

    .blip {
      position: absolute;
      width: 8px;
      height: 8px;
      background: #00ffff;
      border-radius: 50%;
      box-shadow: 0 0 8px #00ffff;
      animation: pulse 1s ease-in-out infinite;
    }

    @keyframes sweep {
      from {
        transform: rotate(0deg);
      }

      to {
        transform: rotate(360deg);
      }
    }

    @keyframes pulse {
      0% {
        transform: scale(1);
        opacity: 1;
      }

      50% {
        transform: scale(1.5);
        opacity: 0.5;
      }

      100% {
        transform: scale(1);
        opacity: 1;
      }
    }

    .pagination {
      margin-top: 15px;
      display: flex;
      justify-content: center;
      gap: 5px;
    }

    .pagination a {
      padding: 6px 12px;
      background-color: #e9ecef;
      border: 1px solid #dee2e6;
      color: #007bff;
      text-decoration: none;
      border-radius: 4px;
      font-weight: 500;
      transition: all 0.2s ease;
    }

    .pagination a:hover,
    .pagination a.active {
      background-color: #007bff;
      color: #fff;
    }
  </style>
</head>

<body>
  <div class="container-fluid">
    <div class="row">
      <!-- Sidebar -->
      <nav class="col-md-2 d-none d-md-block sidebar">
        <h3><i class="fas fa-brain me-2"></i>PMCAM</h3>
        <a href="#" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="users.php"><i class="fas fa-users-cog"></i> Manage Users</a>
        <a href="devices.php"><i class="fas fa-microchip"></i>Manage Assets</a>
        <a href="report.php"><i class="fas fa-chart-line"></i>Reports</a>
        <a href="setting.php"><i class="fas fa-cog"></i>Settings</a>
        <a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </nav>

      <!-- Main Content -->
      <main class="col-md-10 ms-sm-auto content">
        <div class="header">
          <h2 class="mb-0">Welcome, Admin</h2>
          <p class="text-muted color-danger">This is the dashboard for the admin, <b class="text-danger">be sure to use it wisely</b></p>
        </div>

        <div class="row g-4">
          <div class="col-md-3">
            <div class="card p-3">
              <h5 class="card-title text-primary"><i class="fas fa-user"></i> Total Users</h5>
              <p class="fs-4" id="totalUsers"><?php echo $totalUsers; ?></p>
            </div>
          </div>

          <div class="col-md-3">
            <div class="card p-3">
              <h5 class="card-title text-success"><i class="fas fa-laptop-medical"></i> On use Assets</h5>
              <p class="fs-4"><?php echo $activeDevices; ?></p>
            </div>
          </div>

          <div class="col-md-3">
            <div class="card p-3">
              <h5 class="card-title text-danger"><i class="fas fa-exclamation-triangle"></i> Pending Issues</h5>
              <p class="fs-4"><?php echo $pendingIssues; ?></p>
            </div>
          </div>

          <div class="col-md-3">
            <div class="card p-3">
              <h5 class="card-title text-warning"><i class="fas fa-server"></i> Total Devices</h5>
              <p class="fs-4"><?php echo $totalDevices; ?></p>
            </div>
          </div>
        </div>


        <div class="row">
          <div class="card p-4 mt-4">
            <div class="row">
              <!-- Network Devices Table -->
              <div class="col-md-6">
                <h4 class="card-title mb-3"><i class="fas fa-network-wired me-2"></i>Network Devices</h4>
                <div class="table-responsive">
                  <table class="table table-bordered bg-white">
                    <thead class="table-light">
                      <tr>
                        <th>#</th>
                        <th>Device Name</th>
                        <th>Department</th>
                        <th>Barcode</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $devicesPerPage = 5;
                      $currentPage = isset($_GET['page']) ? $_GET['page'] : 1;
                      $offset = ($currentPage - 1) * $devicesPerPage;

                      $devicesQuery = "SELECT 
              devices.devname,
              devices.department,
              devices.barcode,
              devices.status,
              department.deptname
            FROM devices
            JOIN department ON devices.department = department.id
            LIMIT $offset, $devicesPerPage";

                      $resultDevices = mysqli_query($conn, $devicesQuery);

                      if ($resultDevices && mysqli_num_rows($resultDevices) > 0) {
                        $i = 1 + $offset;
                        while ($rowDevices = mysqli_fetch_assoc($resultDevices)) {
                          echo "<tr>";
                          echo "<td>$i</td>";
                          echo "<td>" . ucwords(strtolower(htmlspecialchars($rowDevices['devname']))) . "</td>";
                          echo "<td>" . ucwords(strtolower(htmlspecialchars($rowDevices['deptname']))) . "</td>";
                          echo "<td>" . htmlspecialchars($rowDevices['barcode']) . "</td>";
                          echo "<td>" . htmlspecialchars($rowDevices['status']) . "</td>";
                          echo "</tr>";
                          $i++;
                        }
                      } else {
                        echo "<tr><td colspan='5' class='text-center'>No devices found.</td></tr>";
                      }
                      ?>
                    </tbody>
                  </table>
                  <?php
                  $totalDevicesQuery = "SELECT COUNT(*) AS total FROM devices";
                  $resultTotalDevices = mysqli_query($conn, $totalDevicesQuery);
                  $totalDevices = mysqli_fetch_assoc($resultTotalDevices)['total'];
                  $totalPages = ceil($totalDevices / $devicesPerPage);
                  echo "<div class='pagination'>";
                  for ($page = 1; $page <= $totalPages; $page++) {
                    $active = ($page == $currentPage) ? 'active' : '';
                    echo "<a class='$active' href='?page=$page'>$page</a>";
                  }
                  echo "</div>";
                  ?>
                </div>
              </div>

              <!-- Staff by Department Table -->
              <div class="col-md-6">
                <h4 class="card-title mb-3"><i class="fas fa-users me-2"></i>Staffs by Department</h4>
                <div class="table-responsive">
                  <table class="table table-bordered bg-white">
                    <thead class="table-light">
                      <tr>
                        <th>#</th>
                        <th>Staff</th>
                        <th>Department</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $staffPerPage = 5;
                      $currentStaffPage = isset($_GET['staff_page']) ? $_GET['staff_page'] : 1;
                      $staffOffset = ($currentStaffPage - 1) * $staffPerPage;

                      $sqlStaff = "SELECT 
                users.firstname, 
                users.middlename, 
                users.lastname, 
                department.deptname 
              FROM users 
              JOIN department ON users.department = department.id 
              ORDER BY department.deptname ASC 
              LIMIT $staffOffset, $staffPerPage";

                      $resStaff = mysqli_query($conn, $sqlStaff);

                      if ($resStaff && mysqli_num_rows($resStaff) > 0) {
                        $i = 1 + $staffOffset;
                        while ($s = mysqli_fetch_assoc($resStaff)) {
                          echo "<tr>";
                          echo "<td>$i</td>";
                          echo "<td>" . ucwords(strtolower(htmlspecialchars($s['firstname'] . ' ' . $s['middlename'] . ' ' . $s['lastname']))) . "</td>";
                          echo "<td>" . ucwords(strtolower(htmlspecialchars($s['deptname']))) . "</td>";
                          echo "</tr>";
                          $i++;
                        }
                      } else {
                        echo "<tr><td colspan='3' class='text-center'>No staff found.</td></tr>";
                      }
                      ?>
                    </tbody>
                  </table>
                  <?php
                  $totalStaffQuery = "SELECT COUNT(*) AS total FROM users";
                  $resultTotalStaff = mysqli_query($conn, $totalStaffQuery);
                  $totalStaff = mysqli_fetch_assoc($resultTotalStaff)['total'];
                  $totalStaffPages = ceil($totalStaff / $staffPerPage);
                  echo "<div class='pagination'>";
                  for ($page = 1; $page <= $totalStaffPages; $page++) {
                    $active = ($page == $currentStaffPage) ? 'active' : '';
                    echo "<a class='$active' href='?staff_page=$page'>$page</a>";
                  }
                  echo "</div>";
                  ?>
                </div>
              </div>
            </div>
          </div>


          <div class="card p-4 mt-4">
            <h4 class="card-title mb-3"><i class="fas fa-history me-2"></i>Recent System Activities</h4>
            <div class="table-responsive">
              <table class="table table-bordered bg-white">
                <thead class="table-light">
                  <tr>
                    <th>#</th>
                    <th>Issue Type</th>
                    <th>Issue Priority</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $logs = "SELECT * FROM isues ORDER BY id DESC LIMIT 5";
                  $resultlogs = mysqli_query($conn, $logs);
                  if ($resultlogs && mysqli_num_rows($resultlogs) > 0) {
                    $i = 1;
                    while ($rowlogs = mysqli_fetch_assoc($resultlogs)) {
                      echo "<tr>";
                      echo "<td>$i</td>";
                      echo "<td>" . ucwords(strtolower(htmlspecialchars($rowlogs['issuetype']))) . "</td>";
                      echo "<td>" . ucwords(strtolower(htmlspecialchars($rowlogs['issuepriority']))) . "</td>";
                      echo "</tr>";
                      $i++;
                    }
                  } else {
                    echo "<tr><td colspan='3' class='text-center'>No logs found.</td></tr>";
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
      </main>
    </div>
  </div>



</body>

</html>