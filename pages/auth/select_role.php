<?php
session_start();

// Ensure roles are available from session
if (!isset($_SESSION['pending_roles']) || !is_array($_SESSION['pending_roles']) || count($_SESSION['pending_roles']) < 2) {
    // Nothing to select, go home
    header('Location: ../../index.php');
    exit();
}
$roles = $_SESSION['pending_roles'];
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Select Role - PMCTEMO</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-6">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Select Your Role</h5>
          </div>
          <div class="card-body">
            <p class="mb-4">Hello <strong><?php echo htmlspecialchars($username); ?></strong>, your account has multiple roles. Please select which role you want to use for this session.</p>
            <form action="../../processors/select_role.php" method="POST">
              <?php foreach ($roles as $role): $r = strtolower(trim($role)); ?>
                <div class="form-check mb-2">
                  <input class="form-check-input" type="radio" name="role" id="role_<?php echo htmlspecialchars($r); ?>" value="<?php echo htmlspecialchars($r); ?>" required />
                  <label class="form-check-label text-capitalize" for="role_<?php echo htmlspecialchars($r); ?>">
                    <?php echo htmlspecialchars($r); ?>
                  </label>
                </div>
              <?php endforeach; ?>
              <div class="d-grid mt-4">
                <button type="submit" class="btn btn-primary">Continue</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
