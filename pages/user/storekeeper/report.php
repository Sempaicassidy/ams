<?php
require_once('../../../config/config.php');

/* =========================
   FILTERS (SAFE)
========================= */
$status = $_GET['status'] ?? '';
$where  = "WHERE 1=1";

if ($status !== '') {
    $status = mysqli_real_escape_string($conn, $status);
    $where .= " AND d.status='$status'";
}

/* =========================
   HELPER FUNCTION
========================= */
function getCount($conn, $sql) {
    $res = mysqli_query($conn, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_row($res);
        return $row[0] ?? 0;
    }
    return 0;
}

/* =========================
   DASHBOARD STATS
========================= */
$totalDevices   = getCount($conn, "SELECT COUNT(*) FROM devices");
$activeDevices  = getCount($conn, "SELECT COUNT(*) FROM devices WHERE status='active'");
$issuedDevices  = getCount($conn, "SELECT COUNT(*) FROM devices WHERE issue_status='Issued'");
$maintenance    = getCount($conn, "SELECT COUNT(*) FROM devices WHERE status='maintenance'");

/* =========================
   MAIN QUERY
========================= */
$devices = mysqli_query($conn, "
    SELECT d.*, dept.deptname
    FROM devices d
    LEFT JOIN department dept ON d.department = dept.id
    $where
    ORDER BY d.id DESC
    LIMIT 100
");
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<title>PMCAMS</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>
/* achana na mengine, acha haya tu kwanza */
body {
    background:#f1f5f9;
    font-family: system-ui, sans-serif;
}
 .report-header {
            background:#fff;
            border-radius:16px;
            padding:40px;
            border-top:8px solid var(--primary);
            box-shadow:0 10px 25px rgba(0,0,0,.06);
        }

        .logo-box {
            width:70px;
            height:70px;
            border-radius:12px;
            background:#e5e7eb;
            display:flex;
            align-items:center;
            justify-content:center;
            font-weight:800;
            color:#1f2937;
        }

        .stat-card {
            border:none;
            border-radius:18px;
            color:#fff;
            transition:.3s;
        }

        .stat-card:hover {
            transform:translateY(-6px);
        }

        .bg-blue {background:linear-gradient(45deg,#2563eb,#1e40af);}
        .bg-green {background:linear-gradient(45deg,#22c55e,#15803d);}
        .bg-orange {background:linear-gradient(45deg,#f59e0b,#b45309);}
        .bg-red {background:linear-gradient(45deg,#ef4444,#991b1b);}

        .table-container {
            background:#fff;
            border-radius:16px;
            padding:25px;
            box-shadow:0 10px 25px rgba(0,0,0,.06);
        }

        table th {
            text-transform:uppercase;
            letter-spacing:1px;
            font-size:.75rem;
            color:#475569;
        }

        table td {
            font-size:.9rem;
        }

        .badge-status {
            padding:7px 14px;
            border-radius:20px;
            font-size:.75rem;
            min-width:110px;
        }

        .signature-box {
            display:none;
        }

        @media print {
            body {background:#fff;}
            .no-print {display:none !important;}
            .signature-box {
                display:block;
                margin-top:80px;
            }
        }
</style>
</head>


<body>

<div class="container py-5">

    <!-- HEADER -->
    <div class="report-header d-flex justify-content-between align-items-center mb-5">
        <div class="d-flex align-items-center gap-3">
            <div class="logo-box">LOGO</div>
            <div>
                <h1 class="fw-bold mb-0">PMCAMS</h1>
                <h6 class="text-uppercase text-muted mb-1">
                    Asset & Store Management System
                </h6>
                <small class="text-muted">
                    Official Management Report | <?= date('d M, Y') ?>
                </small>
            </div>
        </div>

        <button onclick="window.print()" class="btn btn-dark btn-lg no-print">
            <i class="fas fa-print me-2"></i> Print Official Copy
        </button>
    </div>

    <!-- EXECUTIVE SUMMARY -->
    <div class="mb-5 p-4 rounded bg-white shadow-sm">
        <h5 class="fw-bold text-uppercase mb-2">Executive Summary</h5>
        <p class="mb-0 text-muted">
            Ripoti hii inaonyesha hali ya vifaa vya PMCAMS hadi tarehe
            <strong><?= date('d M, Y') ?></strong>.
            Jumla ya vifaa ni <strong><?= $totalDevices ?></strong>,
            kati ya hivyo <strong><?= $activeDevices ?></strong> vipo tayari kutumika,
            <strong><?= $issuedDevices ?></strong> vimetolewa,
            na <strong><?= $maintenance ?></strong> vipo kwenye matengenezo.
        </p>
    </div>

    <!-- STATS -->
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="card stat-card bg-blue text-center p-4">
                <h6 class="opacity-75">TOTAL ASSETS</h6>
                <h2 class="fw-bold"><?= $totalDevices ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-green text-center p-4">
                <h6 class="opacity-75">AVAILABLE</h6>
                <h2 class="fw-bold"><?= $activeDevices ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-orange text-center p-4">
                <h6 class="opacity-75">ISSUED</h6>
                <h2 class="fw-bold"><?= $issuedDevices ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-red text-center p-4">
                <h6 class="opacity-75">MAINTENANCE</h6>
                <h2 class="fw-bold"><?= $maintenance ?></h2>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-container">
        <div class="d-flex justify-content-between mb-4">
            <h4 class="fw-bold text-uppercase">Detailed Asset Register</h4>

            <form class="no-print">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="active" <?= $status=='active'?'selected':'' ?>>Active</option>
                    <option value="maintenance" <?= $status=='maintenance'?'selected':'' ?>>Maintenance</option>
                </select>
            </form>
        </div>

        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Device</th>
                    <th>Serial</th>
                    <th>Department</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php
            if ($devices && mysqli_num_rows($devices) > 0) {
                $i = 1;
                while ($d = mysqli_fetch_assoc($devices)) {

                    $statusVal = $d['status'] ?? 'unknown';
                    $badge = $statusVal == 'active' ? 'bg-success'
                           : ($statusVal == 'maintenance' ? 'bg-danger' : 'bg-secondary');

                    echo "
                    <tr>
                        <td>{$i}</td>
                        <td>
                            <div class='fw-bold'>".htmlspecialchars($d['devname'] ?? 'N/A')."</div>
                            <small class='text-muted'>".htmlspecialchars($d['model'] ?? 'N/A')."</small>
                        </td>
                        <td><code>".htmlspecialchars($d['serialnumber'] ?? 'N/A')."</code></td>
                        <td>".htmlspecialchars($d['deptname'] ?? 'STORE')."</td>
                        <td class='text-center'>
                            <span class='badge badge-status {$badge}'>".strtoupper($statusVal)."</span>
                        </td>
                    </tr>";
                    $i++;
                }
            } else {
                echo "<tr><td colspan='5' class='text-center text-muted py-5'>No records found</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>

    <!-- SIGNATURES -->
    <div class="signature-box text-center">
        <div class="row">
            <div class="col-4">
                <p>Prepared By</p>
                <div class="border-top mx-4"></div>
                <p class="fw-bold mt-2">Store Keeper</p>
            </div>
            <div class="col-4">
                <p>Reviewed By</p>
                <div class="border-top mx-4"></div>
                <p class="fw-bold mt-2">IT Supervisor</p>
            </div>
            <div class="col-4">
                <p>Approved By</p>
                <div class="border-top mx-4"></div>
                <p class="fw-bold mt-2">Chief Medical Officer</p>
            </div>
        </div>
    </div>

</div>

</body>
</html>
