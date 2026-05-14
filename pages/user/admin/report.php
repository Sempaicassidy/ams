<?php
include '../../../config/config.php';

// Handle Add Report
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_title'])) {
    $faulttype       = mysqli_real_escape_string($conn, $_POST['faulttype']);
    $reason          = mysqli_real_escape_string($conn, $_POST['reason']);
    $reportedby      = mysqli_real_escape_string($conn, $_POST['reportedby']);
    $status          = mysqli_real_escape_string($conn, $_POST['status']);
    $solution        = mysqli_real_escape_string($conn, $_POST['solution']);
    $reportdate      = mysqli_real_escape_string($conn, $_POST['reportdate']);
    $deviceid        = mysqli_real_escape_string($conn, $_POST['deviceid']);
    $responsiblestaff= mysqli_real_escape_string($conn, $_POST['responsiblestaff']);
    $materialused    = mysqli_real_escape_string($conn, $_POST['materialused']);
    $value           = mysqli_real_escape_string($conn, $_POST['value']);
    $cost            = mysqli_real_escape_string($conn, $_POST['cost']);

    $insert = "INSERT INTO report (faulttype, reason, reportedby, status, solution, reportdate, deviceid, responsiblestaff, materialused, value, cost)
               VALUES ('$faulttype','$reason','$reportedby','$status','$solution','$reportdate','$deviceid','$responsiblestaff','$materialused','$value','$cost')";
    mysqli_query($conn, $insert);
    header("Location: reports.php?success=Report added successfully");
    exit;
}

// Handle Edit Report
if(isset($_GET['edit'])){
    $editId = intval($_GET['edit']);
    $editQuery = mysqli_query($conn, "SELECT * FROM report WHERE id = $editId LIMIT 1");
    if(mysqli_num_rows($editQuery) > 0){
        $editReport = mysqli_fetch_assoc($editQuery);
    }
}

// Handle Update Report
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_report_id'])){
    $id              = intval($_POST['update_report_id']);
    $faulttype       = mysqli_real_escape_string($conn, $_POST['faulttype']);
    $reason          = mysqli_real_escape_string($conn, $_POST['reason']);
    $reportedby      = mysqli_real_escape_string($conn, $_POST['reportedby']);
    $status          = mysqli_real_escape_string($conn, $_POST['status']);
    $solution        = mysqli_real_escape_string($conn, $_POST['solution']);
    $reportdate      = mysqli_real_escape_string($conn, $_POST['reportdate']);
    $deviceid        = mysqli_real_escape_string($conn, $_POST['deviceid']);
    $responsiblestaff= mysqli_real_escape_string($conn, $_POST['responsiblestaff']);
    $materialused    = mysqli_real_escape_string($conn, $_POST['materialused']);
    $value           = mysqli_real_escape_string($conn, $_POST['value']);
    $cost            = mysqli_real_escape_string($conn, $_POST['cost']);

    $update = "UPDATE report SET
        faulttype='$faulttype', reason='$reason', reportedby='$reportedby',
        status='$status', solution='$solution', reportdate='$reportdate',
        deviceid='$deviceid', responsiblestaff='$responsiblestaff', materialused='$materialused',
        value='$value', cost='$cost'
        WHERE id=$id";
    mysqli_query($conn, $update);
    header("Location: reports.php?success=Report updated successfully");
    exit;
}

// Handle Delete
if(isset($_GET['delete'])){
    $delId = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM report WHERE id=$delId");
    
}

// Pagination and search
$search = $_GET['search'] ?? '';
$page = intval($_GET['page'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = '';
if($search){
    $searchEscaped = mysqli_real_escape_string($conn, $search);
    $where = "WHERE r.faulttype LIKE '%$searchEscaped%' OR r.reason LIKE '%$searchEscaped%' OR r.reportedby LIKE '%$searchEscaped%'";
}

// Fetch total count for pagination
$totalResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM report r $where");
$totalRow = mysqli_fetch_assoc($totalResult);
$totalPages = ceil($totalRow['total'] / $perPage);

// Fetch paginated reports
$reports = mysqli_query($conn, "SELECT r.*, d.devname, dp.deptname FROM report r
                                LEFT JOIN devices d ON r.deviceid=d.id
                                LEFT JOIN department dp ON d.department=dp.id
                                $where
                                ORDER BY reportdate DESC
                                LIMIT $perPage OFFSET $offset");

// Fetch summary of devices by department
$summary = mysqli_query($conn, "SELECT dp.deptname, d.devname, COUNT(r.id) AS report_count
                                FROM report r
                                LEFT JOIN devices d ON r.deviceid=d.id
                                LEFT JOIN department dp ON d.department=dp.id
                                GROUP BY dp.deptname, d.devname");

$success_msg = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reports - PMCAM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<style>
body { background:#f0f2f5; font-family:'Segoe UI',sans-serif; }
.sidebar { height:100vh; background:linear-gradient(180deg,#007bff,#004aad); color:#fff; padding:1.5rem 1rem; position:sticky; top:0; }
.sidebar h3 { font-weight:bold; text-align:center; margin-bottom:2rem; font-size:1.7rem; }
.sidebar a { display:flex; align-items:center; gap:.75rem; padding:.75rem 1rem; border-radius:10px; color:#fff; text-decoration:none; transition:all .3s ease; font-size:.95rem; }
.sidebar a:hover, .sidebar a.active { background-color: rgba(255,255,255,.15); transform:translateX(5px); }
.content { padding:2rem; }
.header { background:#fff; padding:1rem 2rem; box-shadow:0 2px 4px rgba(0,0,0,.05); margin-bottom:2rem; border-radius:.5rem; }
.table th, .table td { text-align:center; vertical-align:middle; }
</style>
</head>
<body>
<div class="container-fluid">
<div class="row">
<nav class="col-md-2 d-none d-md-block sidebar">
<h3>PMCAM</h3>
<a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
<a href="users.php"><i class="fas fa-users-cog"></i> Manage Users</a>
<a href="devices.php"><i class="fas fa-microchip"></i> Manage Assets</a>
<a href="#" class="active"><i class="fas fa-chart-line"></i> Reports</a>
<a href="setting.php"><i class="fas fa-cog"></i> Settings</a>
<a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</nav>

<main class="col-md-10 ms-sm-auto content">
<div class="header">
<h2>Reports Dashboard</h2>
<?php if($success_msg): ?><div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div><?php endif; ?>
<div class="d-flex gap-2 mb-3">
<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReportModal">Add New Report</button>
<button class="btn btn-secondary" onclick="exportPDF()">Export PDF</button>
<button class="btn btn-secondary" onclick="exportExcel()">Export Excel</button>
<form class="ms-auto" method="get">
<input type="text" name="search" class="form-control" placeholder="Search reports..." value="<?= htmlspecialchars($search) ?>">
</form>
</div>
</div>

<div class="card p-3 mb-4">
<h5>Reports List</h5>
<div class="table-responsive">
<table class="table table-hover table-bordered" id="reportsTable">
<thead>
<tr>
<th>ID</th>
<th>Fault Type</th>
<th>Reason</th>
<th>Reported By</th>
<th>Status</th>
<th>Solution</th>
<th>Report Date</th>
<th>Device</th>
<th>Department</th>

<th>Actions</th>
</tr>
</thead>
<tbody>
<?php if($reports && mysqli_num_rows($reports) > 0): 
    while($r = mysqli_fetch_assoc($reports)): ?>
<tr>
<td><?= $r['id'] ?></td>
<td><?= htmlspecialchars($r['faulttype']) ?></td>
<td><?= htmlspecialchars($r['reason']) ?></td>
<td><?= htmlspecialchars($r['reportedby']) ?></td>
<td><?= htmlspecialchars($r['status']) ?></td>
<td><?= htmlspecialchars($r['solution']) ?></td>
<td><?= htmlspecialchars($r['reportdate']) ?></td>
<td><?= htmlspecialchars($r['devname']) ?></td>
<td><?= htmlspecialchars($r['deptname']) ?></td>

<td>
<a href="reports.php?edit=<?= $r['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
<a href="report.php?delete=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this report?');">Delete</a>
</td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="12" class="text-center">No reports found</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

<!-- Pagination -->
<nav>
<ul class="pagination justify-content-center mt-3">
<?php for($p=1; $p<=$totalPages; $p++): ?>
<li class="page-item <?= $p==$page?'active':'' ?>">
<a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
</li>
<?php endfor; ?>
</ul>
</nav>
</div>

<div class="card p-3 mb-4">
<h5>Report Summary by Department</h5>
<div class="table-responsive">
<table class="table table-bordered">
<thead>
<tr>
<th>Department</th>
<th>Device</th>
<th>Report Count</th>
</tr>
</thead>
<tbody>
<?php if($summary && mysqli_num_rows($summary)>0):
    while($s=mysqli_fetch_assoc($summary)): ?>
<tr>
<td><?= htmlspecialchars($s['deptname']) ?></td>
<td><?= htmlspecialchars($s['devname']) ?></td>
<td><?= $s['report_count'] ?></td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="3" class="text-center">No data</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</main>
</div>
</div>

<!-- Add Report Modal -->
<div class="modal fade" id="addReportModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">
<form action="reports.php" method="POST">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title">Add New Report</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
<input type="text" name="faulttype" class="form-control mb-2" placeholder="Fault Type" required>
<input type="text" name="reason" class="form-control mb-2" placeholder="Reason" required>
<input type="text" name="reportedby" class="form-control mb-2" placeholder="Reported By" required>
<select name="status" class="form-select mb-2" required>
<option value="pending">Pending</option>
<option value="in-progress">In Progress</option>
<option value="resolved">Resolved</option>
</select>
<input type="text" name="solution" class="form-control mb-2" placeholder="Solution">
<input type="date" name="reportdate" class="form-control mb-2" required>
<input type="text" name="deviceid" class="form-control mb-2" placeholder="Device ID" required>
<input type="text" name="responsiblestaff" class="form-control mb-2" placeholder="Responsible Staff">
<input type="text" name="materialused" class="form-control mb-2" placeholder="Material Used">
<input type="number" step="0.01" name="value" class="form-control mb-2" placeholder="Value">
<input type="number" step="0.01" name="cost" class="form-control mb-2" placeholder="Cost">
</div>
<div class="modal-footer">
<button type="submit" name="add_title" class="btn btn-primary w-100">Save Report</button>
</div>
</form>
</div>
</div>
</div>

<script>
function exportPDF(){
    const doc = new window.jspdf.jsPDF();
    doc.text("Reports Export", 10, 10);
    doc.save("reports.pdf");
}
function exportExcel(){
    let table = document.querySelector("#reportsTable");
    let wb = XLSX.utils.table_to_book(table, {sheet:"Reports"});
    XLSX.writeFile(wb, "reports.xlsx");
}
</script>
</body>
</html>
