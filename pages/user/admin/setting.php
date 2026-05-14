<?php
include '../../../config/config.php';
//session_start();

// Assume admin is logged in
// $admin_id = $_SESSION['user_id'] ?? null;
// if(!$admin_id){
//     header("Location: ../../auth/login.php");
//     exit;
//}

// Fetch current settings
$settings_q = mysqli_query($conn, "SELECT * FROM settings LIMIT 1");
$settings = mysqli_fetch_assoc($settings_q);

// Handle POST for General Settings
if(isset($_POST['save_general'])){
    $system_name = mysqli_real_escape_string($conn, $_POST['system_name']);
    $hospital_name = mysqli_real_escape_string($conn, $_POST['hospital_name']);
    mysqli_query($conn, "UPDATE settings SET system_name='$system_name', hospital_name='$hospital_name' WHERE id={$settings['id']}");
    header("Location: settings.php?success=general");
    exit;
}

// Handle POST for Notifications
if(isset($_POST['update_notifications'])){
    $emailNotif = isset($_POST['email_notifications']) ? 1 : 0;
    $smsNotif = isset($_POST['sms_alerts']) ? 1 : 0;
    mysqli_query($conn, "UPDATE settings SET email_notifications='$emailNotif', sms_alerts='$smsNotif' WHERE id={$settings['id']}");
    header("Location: settings.php?success=notifications");
    exit;
}

// Handle POST for Account Preferences
if(isset($_POST['apply_preferences'])){
    $language = mysqli_real_escape_string($conn, $_POST['language']);
    $theme = mysqli_real_escape_string($conn, $_POST['theme']);
    mysqli_query($conn, "UPDATE settings SET language='$language', theme='$theme' WHERE id={$settings['id']}");
    header("Location: settings.php?success=preferences");
    exit;
}

// Handle POST for Security Settings (Password)
if(isset($_POST['update_password'])){
    $searchUser = mysqli_real_escape_string($conn, $_POST['search_user']);
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    if($newPassword !== $confirmPassword){
        $error = "Passwords do not match";
    } else {
        // Find user
        $user_q = mysqli_query($conn, "SELECT * FROM users WHERE username='$searchUser' OR email='$searchUser' LIMIT 1");
        if(mysqli_num_rows($user_q) > 0){
            $user = mysqli_fetch_assoc($user_q);
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET password='$hashed' WHERE id={$user['id']}");
            header("Location: settings.php?success=password");
            exit;
        } else {
            $error = "User not found";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PMCTEMO - Settings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container my-5">
<h2 class="text-primary mb-4">System Settings</h2>

<?php if(isset($_GET['success'])): ?>
<div class="alert alert-success">
<?php
switch($_GET['success']){
    case 'general': echo "General settings updated"; break;
    case 'notifications': echo "Notification settings updated"; break;
    case 'preferences': echo "Account preferences updated"; break;
    case 'password': echo "Password updated successfully"; break;
}
?>
</div>
<?php endif; ?>

<?php if(isset($error)): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row">
<!-- General Settings -->
<div class="col-md-6 mb-4">
<div class="card p-4">
<div class="mb-3"><b>General Settings</b></div>
<form method="POST">
<div class="mb-3">
<label>System Name</label>
<input type="text" class="form-control" name="system_name" value="<?= htmlspecialchars($settings['system_name']) ?>" required>
</div>
<div class="mb-3">
<label>Hospital Name</label>
<input type="text" class="form-control" name="hospital_name" value="<?= htmlspecialchars($settings['hospital_name']) ?>" required>
</div>
<button type="submit" name="save_general" class="btn btn-primary">Save Changes</button>
</form>
</div>
</div>

<!-- Notifications -->
<div class="col-md-6 mb-4">
<div class="card p-4">
<div class="mb-3"><b>Notifications</b></div>
<form method="POST">
<div class="form-check form-switch mb-2">
<input class="form-check-input" type="checkbox" name="email_notifications" <?= $settings['email_notifications'] ? 'checked':'' ?>>
<label class="form-check-label">Enable Email Notifications</label>
</div>
<div class="form-check form-switch mb-2">
<input class="form-check-input" type="checkbox" name="sms_alerts" <?= $settings['sms_alerts'] ? 'checked':'' ?>>
<label class="form-check-label">Enable SMS Alerts</label>
</div>
<button type="submit" name="update_notifications" class="btn btn-primary">Update Notifications</button>
</form>
</div>
</div>

<!-- Account Preferences -->
<div class="col-md-6 mb-4">
<div class="card p-4">
<div class="mb-3"><b>Account Preferences</b></div>
<form method="POST">
<div class="mb-3">
<label>Language</label>
<select name="language" class="form-select">
<option value="en" <?= $settings['language']=='en'?'selected':'' ?>>English</option>
<option value="sw" <?= $settings['language']=='sw'?'selected':'' ?>>Swahili</option>
</select>
</div>
<div class="mb-3">
<label>Theme</label>
<select name="theme" class="form-select">
<option value="light" <?= $settings['theme']=='light'?'selected':'' ?>>Light</option>
<option value="dark" <?= $settings['theme']=='dark'?'selected':'' ?>>Dark</option>
</select>
</div>
<button type="submit" name="apply_preferences" class="btn btn-primary">Apply Preferences</button>
</form>
</div>
</div>

<!-- Security Settings -->
<div class="col-md-6 mb-4">
<div class="card p-4">
<div class="mb-3"><b>Security Settings</b></div>
<form method="POST">
<div class="mb-3">
<label>Search User</label>
<input type="text" class="form-control" name="search_user" placeholder="Username or Email" required>
</div>
<div class="mb-3">
<label>New Password</label>
<input type="password" class="form-control" name="new_password" required>
</div>
<div class="mb-3">
<label>Confirm Password</label>
<input type="password" class="form-control" name="confirm_password" required>
</div>
<button type="submit" name="update_password" class="btn btn-danger">Update Password</button>
</form>
</div>
</div>

</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
