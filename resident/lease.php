<?php
session_start();
require '../db.php';

date_default_timezone_set('Asia/Colombo');

/* ==========================================
   RESIDENT LOGIN
========================================== */

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') {
    header("Location: ../login.php");
    exit;
}

$resident_id = $_SESSION['user_id'];

$conn->query("
UPDATE leases
SET status = CASE
    WHEN CURDATE() < start_date THEN 'upcoming'
    WHEN CURDATE() BETWEEN start_date AND end_date THEN 'active'
    WHEN CURDATE() > end_date THEN 'completed'
END
");


/* ==========================================
   RESIDENT DETAILS
========================================== */

$stmtResident = $conn->prepare("
SELECT
    id,
    name,
    email,
    moving_date
FROM users
WHERE id=?
LIMIT 1
");

$stmtResident->bind_param("i",$resident_id);
$stmtResident->execute();

$resident = $stmtResident->get_result()->fetch_assoc();

$stmtResident->close();


/* ==========================================
   GET LATEST LEASE
========================================== */

$stmtLease = $conn->prepare("
SELECT

l.*,

u.unit_number,
u.bedrooms,
u.rent_amount

FROM leases l

INNER JOIN units u
ON l.unit_id=u.id

WHERE l.resident_id=?

ORDER BY l.end_date DESC

LIMIT 1
");

$stmtLease->bind_param("i",$resident_id);
$stmtLease->execute();

$lease = $stmtLease->get_result()->fetch_assoc();

$stmtLease->close();

if(!$lease){
    die("No lease record found.");
}

$today = date('Y-m-d');

if ($today < $lease['start_date']) {

    $lease['status'] = 'upcoming';

} elseif ($today > $lease['end_date']) {

    $lease['status'] = 'completed';

} else {

    $lease['status'] = 'active';

}


/* ==========================================
   RENT SUMMARY
========================================== */

$stmtRent = $conn->prepare("
SELECT

COUNT(*) total_months,

SUM(status='paid') paid_months,

SUM(status='pending') pending_months,

SUM(status='overdue') overdue_months,

SUM(
CASE
WHEN status IN('pending','overdue')
THEN amount
ELSE 0
END
) outstanding

FROM rents

WHERE resident_id=?

AND lease_id=?
");

$stmtRent->bind_param(
"ii",
$resident_id,
$lease['id']
);

$stmtRent->execute();

$rentSummary =
$stmtRent->get_result()->fetch_assoc();

$stmtRent->close();


/* ==========================================
   LEASE PROGRESS
========================================== */

$today = new DateTime();

$start = new DateTime($lease['start_date']);

$end = new DateTime($lease['end_date']);

$totalDays = $start->diff($end)->days;

if($today < $start){

    $progress = 0;

}else{

    $usedDays = min(
        $start->diff($today)->days,
        $totalDays
    );

    $progress = round(
        ($usedDays/$totalDays)*100
    );

}


/* ==========================================
   DAYS REMAINING
========================================== */

$remainingDays = $today->diff($end)->days;

if($today > $end){

    $remainingDays = 0;

}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>My Lease</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

body{
    background:#f6f7f8;
    font-family:'Inter',sans-serif;
}

.main-content{
    margin-left:280px;
    padding:30px;
}

.page-title h2{
    color:#163435;
    font-weight:800;
}

.page-title p{
    color:#777;
}

.card-box{
    background:#fff;
    border:none;
    border-radius:18px;
    box-shadow:0 5px 18px rgba(0,0,0,.06);
    margin-bottom:25px;
}

.summary-card{
    padding:25px;
    text-align:center;
}

.summary-card i{
    font-size:30px;
    color:#163435;
}

.summary-card h6{
    margin-top:15px;
    color:#777;
    font-size:14px;
}

.summary-card h3{
    font-weight:700;
    color:#163435;
}

.section-title{
    color:#163435;
    font-weight:700;
    margin-bottom:20px;
}

.progress{
    height:22px;
    border-radius:30px;
}

.progress-bar{
    background:#198754;
    font-weight:bold;
}

.table td{
    padding:12px;
}

.badge{
    font-size:14px;
}

body{
    background:#f6f7f8;
    font-family:'Inter',sans-serif;
}

.main-content{
    margin-left:280px;
    padding:30px;
}

.hero-card{

    background:#163435;

    border-radius:25px;

    padding:40px;

    box-shadow:0 15px 35px rgba(0,0,0,.15);

}

.hero-icon{

    width:120px;

    height:120px;

    border-radius:30px;

    background:rgba(255,255,255,.08);

    display:flex;

    justify-content:center;

    align-items:center;

    margin:auto;

}

.hero-icon i{

    color:white;

    font-size:25px;

}

.progress-custom{

    height:20px;

    border-radius:30px;

    overflow:hidden;

    background:rgba(255,255,255,.2);

}

.progress-custom .progress-bar{

    background:#3ddc97;

    font-weight:bold;

}

.dashboard-card{

    background:#163435;

    color:white;

    border-radius:22px;

    padding:28px;

    display:flex;

    gap:20px;

    align-items:center;

    transition:.3s;

    box-shadow:0 10px 25px rgba(0,0,0,.08);

}

.dashboard-card:hover{

    transform:translateY(-6px);

}

.icon-box{

    width:65px;

    height:65px;

    border-radius:18px;

    background:white;

    color:#163435;

    display:flex;

    justify-content:center;

    align-items:center;

    font-size:20px;

}

.card-title-small{

    color:#d8e7e5;

    font-size:12px;

    letter-spacing:1px;

    margin-bottom:5px;

}

.dashboard-card h3{

    margin:0;

    font-size:15px;

    font-weight:700;

}


.info-card{

    background:white;

    border-radius:22px;

    padding:28px;

    box-shadow:0 10px 25px rgba(0,0,0,.08);

    height:100%;

}

.info-header{

    display:flex;

    align-items:center;

    gap:12px;

    color:#163435;

    font-size:15px;

    font-weight:700;

    margin-bottom:25px;

}

.info-header i{

    font-size:15px;

}

.info-row{

    display:flex;

    justify-content:space-between;

    align-items:center;

    padding:14px 0;

    border-bottom:1px solid #edf0f2;

}

.info-row:last-child{

    border-bottom:none;

}

.info-row span{

    color:#777;

}

.payment-grid{

    display:grid;

    grid-template-columns:repeat(2,1fr);

    gap:18px;

}

.payment-box{

    background:#163435;

    color:white;

    border-radius:18px;

    text-align:center;

    padding:22px;

}

.payment-box small{

    color:#c8dbd7;

    font-size:13px;

}

.payment-box h3{

    margin-top:10px;

    font-size:17px;

    font-weight:700;

}

.timeline{

    display:flex;

    justify-content:space-between;

    gap:20px;

    flex-wrap:wrap;

}

.timeline-item{

    display:flex;

    align-items:center;

    gap:18px;

    flex:1;

}

.timeline-icon{

    width:60px;

    height:60px;

    border-radius:50%;

    color:white;

    display:flex;

    align-items:center;

    justify-content:center;

    font-size:15px;

}

.timeline-item h6{

    margin-bottom:4px;

    color:#163435;

    font-weight:700;

}

.timeline-item small{

    color:#777;

}

.rule-item{

    display:flex;

    align-items:center;

    gap:12px;

    padding:12px 0;

    border-bottom:1px solid #efefef;

}

.rule-item:last-child{

    border-bottom:none;

}

/* =========================
LEASE HEADER
========================= */

.lease-header{

    margin-bottom:22px;

    display:flex;

    align-items:flex-end;

    justify-content:space-between;

    gap:18px;

}

.lease-title h1{

    margin:0 0 6px;

    color:#102F30;

    font-size:15px;

    font-weight:800;

}

.lease-title p{

    margin:0;

    color:#8A918C;

    font-size:12px;

}

.download-btn{

    min-height:40px;

    padding:10px 18px;

    display:inline-flex;

    align-items:center;

    gap:8px;

    background:#102F30;

    color:#fff;

    border-radius:10px;

    text-decoration:none;

    font-weight:700;

}

.download-btn:hover{

    background:#183F40;

    color:#fff;

}
</style>

</head>

<body>

<?php require 'sidebar.php'; ?>

<div class="main-content">

<!-- ==========================
TOP HEADER
========================== -->
<div class="lease-header">

    <div class="lease-title">

        <h1>My Lease</h1>

        <p>
            View your lease agreement, payment details and lease duration.
        </p>

    </div>

    <a href="print_lease.php?id=<?= $lease['id'] ?>"
       target="_blank"
       class="download-btn">

        <i class="bi bi-printer"></i>

        Print Lease

    </a>

</div>





<!-- ==========================
HERO CARD
========================== -->

<div class="hero-card mb-4">

<div class="row align-items-center">

<div class="col-lg-8">

<h2 class="text-white fw-bold">

Welcome,

<?= htmlspecialchars($resident['name']) ?>

</h2>

<p class="text-white-50">

Apartment Hub • Unit

<?= htmlspecialchars($lease['unit_number']) ?>

</p>

<div class="mt-4">

<div class="d-flex justify-content-between text-white mb-2">

<span>

<?= date('d M Y',strtotime($lease['start_date'])) ?>

</span>

<span>

<?= date('d M Y',strtotime($lease['end_date'])) ?>

</span>

</div>

<div class="progress progress-custom">

<div
class="progress-bar"

style="width:<?= $progress ?>%">

<?= $progress ?>%

</div>

</div>

<p class="text-white-50 mt-3 mb-0">

<i class="bi bi-clock-history"></i>

<?= $remainingDays ?>

Days Remaining

</p>

</div>

</div>

<div class="col-lg-4 text-center">

<div class="hero-icon">

<i class="bi bi-building-check"></i>

</div>

</div>

</div>

</div>





<!-- ==========================
DASHBOARD CARDS
========================== -->

<div class="row g-4 mb-4">

<div class="col-md-3">

<div class="dashboard-card">

<div class="icon-box">

<i class="bi bi-cash-stack"></i>

</div>

<div>

<div class="card-title-small">

MONTHLY RENT

</div>

<h3>

Rs.

<?= number_format($lease['agreed_monthly_rent']) ?>

</h3>

</div>

</div>

</div>



<div class="col-md-3">

<div class="dashboard-card">

<div class="icon-box">

<i class="bi bi-patch-check"></i>

</div>

<div>

<div class="card-title-small">

LEASE STATUS

</div>

<h3>

<?= ucfirst($lease['status']) ?>

</h3>

</div>

</div>

</div>



<div class="col-md-3">

<div class="dashboard-card">

<div class="icon-box">

<i class="bi bi-calendar3"></i>

</div>

<div>

<div class="card-title-small">

DURATION

</div>

<h3>

<?= $lease['duration_months'] ?>

Months

</h3>

</div>

</div>

</div>



<div class="col-md-3">

<div class="dashboard-card">

<div class="icon-box">

<i class="bi bi-wallet2"></i>

</div>

<div>

<div class="card-title-small">

OUTSTANDING

</div>

<h3>

Rs.

<?= number_format($rentSummary['outstanding']) ?>

</h3>

</div>

</div>

</div>

</div>


<!-- =========================================
LEASE DETAILS & PAYMENT OVERVIEW
========================================= -->

<div class="row g-4 mb-4">

    <!-- Lease Details -->

    <div class="col-lg-7">

        <div class="info-card">

            <div class="info-header">

                <i class="bi bi-file-earmark-text-fill"></i>

                <span>Lease Details</span>

            </div>

            <div class="info-body">

                <div class="info-row">

                    <span>Resident</span>

                    <strong><?= htmlspecialchars($resident['name']) ?></strong>

                </div>

                <div class="info-row">

                    <span>Email</span>

                    <strong><?= htmlspecialchars($resident['email']) ?></strong>

                </div>

                <div class="info-row">

                    <span>Apartment Unit</span>

                    <strong><?= htmlspecialchars($lease['unit_number']) ?></strong>

                </div>

                <div class="info-row">

                    <span>Bedrooms</span>

                    <strong><?= $lease['bedrooms'] ?></strong>

                </div>

                <div class="info-row">

                    <span>Move-in Date</span>

                    <strong>


    <td><?= date("d F Y", strtotime($lease['start_date'])) ?>

                    </strong>

                </div>

                <div class="info-row">

                    <span>Lease Start</span>

                    <strong>

                        <?= date('d M Y',strtotime($lease['start_date'])) ?>

                    </strong>

                </div>

                <div class="info-row">

                    <span>Lease End</span>

                    <strong>

                        <?= date('d M Y',strtotime($lease['end_date'])) ?>

                    </strong>

                </div>

            </div>

        </div>

    </div>



    <!-- Payment Overview -->

    <div class="col-lg-5">

        <div class="info-card">

            <div class="info-header">

                <i class="bi bi-wallet-fill"></i>

                <span>Payment Overview</span>

            </div>

            <div class="payment-grid">

                <div class="payment-box">

                    <small>Paid</small>

                    <h3><?= $rentSummary['paid_months'] ?></h3>

                </div>

                <div class="payment-box">

                    <small>Pending</small>

                    <h3><?= $rentSummary['pending_months'] ?></h3>

                </div>

                <div class="payment-box">

                    <small>Overdue</small>

                    <h3><?= $rentSummary['overdue_months'] ?></h3>

                </div>

                <div class="payment-box">

                    <small>Total Months</small>

                    <h3><?= $rentSummary['total_months'] ?></h3>

                </div>

            </div>

            <hr>

            <div class="d-flex justify-content-between align-items-center">

                <span class="text-muted">

                    Outstanding Balance

                </span>

                <h4 class="text-danger mb-0">

                    Rs. <?= number_format($rentSummary['outstanding'],2) ?>

                </h4>

            </div>

        </div>

    </div>

</div>


<!-- =========================================
LEASE TIMELINE
========================================= -->

<div class="info-card mb-4">

    <div class="info-header">

        <i class="bi bi-clock-history"></i>

        <span>Lease Timeline</span>

    </div>

    <div class="timeline">

        <div class="timeline-item">

            <div class="timeline-icon bg-success">

                <i class="bi bi-house-door-fill"></i>

            </div>

            <div>

                <h6>Lease Started</h6>

                <small>

                    <?= date('d M Y',strtotime($lease['start_date'])) ?>

                </small>

            </div>

        </div>

        <div class="timeline-item">

            <div class="timeline-icon bg-primary">

                <i class="bi bi-cash-stack"></i>

            </div>

            <div>

                <h6>Monthly Rent</h6>

                <small>

                    Rs. <?= number_format($lease['agreed_monthly_rent'],2) ?>

                </small>

            </div>

        </div>

        <div class="timeline-item">

            <div class="timeline-icon bg-warning">

                <i class="bi bi-calendar-check"></i>

            </div>

            <div>

                <h6>Lease Ends</h6>

                <small>

                    <?= date('d M Y',strtotime($lease['end_date'])) ?>

                </small>

            </div>

        </div>

    </div>

</div>



<!-- =========================================
RENEWAL + RULES
========================================= -->

<div class="row g-4 mb-4">

<div class="col-lg-6">

<div class="info-card">

<div class="info-header">

<i class="bi bi-arrow-repeat"></i>

<span>Lease Renewal</span>

</div>

<?php if($remainingDays>30): ?>

<div class="alert alert-success">

<i class="bi bi-check-circle-fill"></i>

Your lease is active.

Please contact the management office before expiry if you wish to renew it.

</div>

<?php elseif($remainingDays>0): ?>

<div class="alert alert-warning">

<i class="bi bi-exclamation-triangle-fill"></i>

Your lease expires in

<strong>

<?= $remainingDays ?>

days

</strong>.

Please contact the office to renew your lease.

</div>

<?php else: ?>

<div class="alert alert-danger">

<i class="bi bi-x-circle-fill"></i>

Your lease has expired.

Please contact the apartment office immediately.

</div>

<?php endif; ?>

</div>

</div>



<div class="col-lg-6">

<div class="info-card">

<div class="info-header">

<i class="bi bi-shield-check"></i>

<span>Apartment Rules</span>

</div>

<div class="rule-item">

<i class="bi bi-check-circle-fill text-success"></i>

Pay your rent before the due date.

</div>

<div class="rule-item">

<i class="bi bi-check-circle-fill text-success"></i>

Keep common areas clean.

</div>

<div class="rule-item">

<i class="bi bi-check-circle-fill text-success"></i>

Report maintenance issues promptly.

</div>

<div class="rule-item">

<i class="bi bi-check-circle-fill text-success"></i>

Inform management before moving out.

</div>

<div class="rule-item">

<i class="bi bi-check-circle-fill text-success"></i>

Follow apartment community regulations.

</div>

</div>

</div>

</div>



<!-- =========================================
ACTION BUTTONS
========================================= -->

<div class="d-flex justify-content-end gap-3 mb-5">

<a href="lease.php" class="btn btn-secondary px-4">

<i class="bi bi-arrow-left"></i>

Back

</a>

<a href="print_lease.php?id=<?= $lease['id'] ?>"
   target="_blank"
   class="btn btn-success px-4">

    <i class="bi bi-printer"></i>

    Print Lease

</a>


</div>

</body>
</html>

