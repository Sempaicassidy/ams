<?php
include_once '../../../config/config.php';
//session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PMCAM</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <style>
    body {
      background-color: #f5f7fa;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .sidebar {
      height: 100vh;
      background: linear-gradient(180deg, #007bff, #004aad);
      color: #fff;
      padding: 1.5rem 1rem;
    }

    .sidebar a {
      color: #fff;
      display: flex;
      align-items: center;
      gap: .75rem;
      text-decoration: none;
      padding: .75rem 1rem;
      border-radius: 8px;
    }

    .sidebar a:hover,
    .sidebar a.active {
      background-color: rgba(255, 255, 255, 0.15);
    }

    .header {
      background-color: #fff;
      padding: 1rem 2rem;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
      margin-bottom: 2rem;
      border-radius: 0.5rem;
    }

    .table th {
      background: #004aad;
      color: white;
      text-align: center;
    }
  </style>
</head>

<body>

  <div class="container-fluid">
    <div class="row">

      <!-- Sidebar -->
      <nav class="col-md-2 d-none d-md-block sidebar">
        <h3 class="text-center"><i class="fas fa-brain me-2"></i>PMCAM</h3>
        <a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="#" class="active"><i class="fas fa-users-cog"></i> Manage Users</a>
        <a href="devices.php"><i class="fas fa-microchip"></i> Manage Assets</a>
        <a href="report.php"><i class="fas fa-chart-line"></i> Reports</a>
        <a href="setting.php"><i class="fas fa-cog"></i> Settings</a>
        <a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </nav>

      <!-- Main Content -->
      <main class="col-md-10 ms-sm-auto content">
        <div class="header">
          <h2 class="mb-0">Welcome, Admin</h2>
          <p class="text-muted color-danger">This is the dashboard for the admin, <b class="text-danger">be sure to use it wisely</b></p>
        </div>

        <!-- Alerts -->
        <?php if (isset($_GET['success'])): ?>
          <div class="alert alert-success"><?= htmlspecialchars($_GET['success']); ?></div>
        <?php elseif (isset($_GET['error'])): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4><i class="bi bi-people-fill me-2"></i> User Management</h4>
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus"></i> Add User
          </button>
        </div>

        <!-- Users Table -->
        <div class="table-responsive">
          <table class="table table-hover table-bordered align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Role</th>
                <th>Department</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $stmt = $conn->prepare("SELECT users.id, users.firstname, users.lastname, department.deptname, department.id AS dept_id, users.role 
                                    FROM users 
                                    JOIN department ON users.department = department.id");
              $stmt->execute();
              $result = $stmt->get_result();
              $i = 1;

              if ($result->num_rows > 0):
                while ($row = $result->fetch_assoc()):
              ?>
                  <tr>
                    <td><?= $i++; ?></td>
                    <td><?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']); ?></td>
                    <td><?= htmlspecialchars($row['role']); ?></td>
                    <td><?= htmlspecialchars($row['deptname']); ?></td>
                    <td>
                      <button class="btn btn-sm btn-outline-warning me-1 edit-btn"
                        data-bs-toggle="modal"
                        data-bs-target="#updateUserModal"
                        data-id="<?= $row['id']; ?>"
                        data-firstname="<?= $row['firstname']; ?>"
                        data-lastname="<?= $row['lastname']; ?>"
                        data-role="<?= $row['role']; ?>"
                        data-department-id="<?= $row['dept_id']; ?>"
                        >
                        <i class="bi bi-pencil-square"></i> Edit
                      </button>
                      <a href="delete_user.php?id=<?= $row['id']; ?>"
                        onclick="return confirm('Are you sure you want to delete this user?');"
                        class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-trash"></i> Delete
                      </a>
                    </td>
                  </tr>
                <?php endwhile;
              else: ?>
                <tr>
                  <td colspan="5" class="text-center text-muted">No users found</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </main>
    </div>
  </div>

  <!-- Add User Modal -->
  <div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form action="add_user.php" method="POST">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Add New User</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="text" name="firstname" placeholder="First Name" class="form-control mb-2" required>
            <input type="text" name="middlename" placeholder="Middle Name" class="form-control mb-2" required>
            <input type="text" name="lastname" placeholder="Last Name" class="form-control mb-2" required>
            <input type="text" name="username" placeholder="Username" class="form-control mb-2" required>
            <input type="text" name="phone" placeholder="Phone" class="form-control mb-2" required>
            <select name="department" class="form-control mb-2" required>
              <option value="">Select Department</option>
              <?php
              $dept = $conn->query("SELECT * FROM department");
              while ($d = $dept->fetch_assoc()) {
                echo "<option value='{$d['id']}'>{$d['deptname']}</option>";
              }
              ?>
            </select>

            <select name="role" class="form-control" required>
              <option value="">Select Role</option>
              <?php
              // Tumia taarifa ya SHOW COLUMNS ili kupata maadili ya ENUM kutoka kwenye hifadhidata
              $query = "SHOW COLUMNS FROM users LIKE 'role'";
              $result = $conn->query($query);

              if ($result && $result->num_rows > 0) {
                // Pata matokeo ya safu ya 'Type'
                $row = $result->fetch_assoc();
                $enum_definition = $row['Type'];

                // Tumia regular expression ili kutoa maadili
                preg_match_all("/'([^']+)'/", $enum_definition, $matches);
                $roles = $matches[1];

                foreach ($roles as $role) {
                  echo "<option value='{$role}'>{$role}</option>";
                }

                $result->free();
              } else {
                // Andika ujumbe wa makosa ikiwa swali halikufanikiwa au kama safu haikupatikana
                echo "Error: " . $conn->error;
              }
              ?>

            </select>
            <input type="password" name="password" placeholder="Password" class="form-control mb-2" required>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary w-100">Add User</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Update User Modal -->
  <div class="modal fade" id="updateUserModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form action="update_user.php" method="POST">
          <div class="modal-header bg-warning text-dark">
            <h5 class="modal-title">Update User</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="id" id="upd_id">
            <input type="text" name="firstname" id="upd_firstname" class="form-control mb-2" required>
            <input type="text" name="lastname" id="upd_lastname" class="form-control mb-2" required>
            <select name="role" id="upd_role" class="form-control mb-2" required>
              <option value="">Select Role</option>
              <?php
              $query = "SHOW COLUMNS FROM users LIKE 'role'";
              $resRoles = $conn->query($query);
              if ($resRoles && $resRoles->num_rows > 0) {
                $rrow = $resRoles->fetch_assoc();
                $enum_def = $rrow['Type'];
                preg_match_all("/'([^']+)'/", $enum_def, $mm);
                $roles = $mm[1];
                foreach ($roles as $r) {
                  echo "<option value='{$r}'>{$r}</option>";
                }
                $resRoles->free();
              }
              ?>
            </select>
            <select name="department" id="upd_department" class="form-control" required>
              <?php
              $dept = $conn->query("SELECT * FROM department");
              while ($d = $dept->fetch_assoc()) {
                echo "<option value='{$d['id']}'>{$d['deptname']}</option>";
              }
              ?>
            </select>
            <input type="password" name="password" id="upd_password" class="form-control mb-2">

          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-success w-100">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('click', e => {
      const btn = e.target.closest('.edit-btn');
      if (!btn) return;
      document.getElementById('upd_id').value = btn.dataset.id;
      document.getElementById('upd_firstname').value = btn.dataset.firstname;
      document.getElementById('upd_lastname').value = btn.dataset.lastname;
      const roleEl = document.getElementById('upd_role');
      const deptEl = document.getElementById('upd_department');
      if (roleEl && btn.dataset.role) roleEl.value = btn.dataset.role;
      if (deptEl && btn.dataset.departmentId) deptEl.value = btn.dataset.departmentId;
    });
  </script>

</body>

</html>