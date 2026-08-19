<?php
session_start();

require '../db.php';

date_default_timezone_set('Asia/Colombo');

/* =========================================================
   ADMIN AUTHENTICATION
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}


/* =========================================================
   ADMIN DETAILS
========================================================= */

$admin_id = (int)$_SESSION['user_id'];

$stmtAdmin = $conn->prepare("
SELECT
    id,
    name,
    email
FROM users
WHERE id=?
LIMIT 1
");

$stmtAdmin->bind_param("i",$admin_id);
$stmtAdmin->execute();

$admin = $stmtAdmin->get_result()->fetch_assoc();

$stmtAdmin->close();

$adminName = $admin['name'];

$nameParts = explode(' ',trim($adminName));

$initials = strtoupper(substr($nameParts[0],0,1));

if(count($nameParts)>1){
    $initials .= strtoupper(substr(end($nameParts),0,1));
}


/* =========================================================
   VALIDATE LEASE ID
========================================================= */

$lease_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if(!$lease_id){

    header("Location: leases.php");

    exit;

}


/* =========================================================
   GET LEASE DETAILS
========================================================= */

$stmtLease = $conn->prepare("

SELECT

l.*,

u.unit_number,

u.bedrooms,

u.rent_amount,

r.name AS resident_name,

r.email,

r.phone,

r.moving_date

FROM leases l

INNER JOIN users r
ON l.resident_id = r.id

INNER JOIN units u
ON l.unit_id = u.id

WHERE l.id = ?

LIMIT 1

");

$stmtLease->bind_param(
    "i",
    $lease_id
);

$stmtLease->execute();

$result = $stmtLease->get_result();

if($result->num_rows==0){

    header("Location: leases.php");

    exit;

}

$lease = $result->fetch_assoc();

$stmtLease->close();


/* =========================================================
   STATUS BADGE
========================================================= */

$statusClass = "bg-secondary";

switch($lease['status']){

    case "active":
        $statusClass="bg-success";
        break;

    case "upcoming":
        $statusClass="bg-primary";
        break;

    case "completed":
        $statusClass="bg-dark";
        break;

}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>

View Lease

</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
rel="stylesheet">

<link
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
rel="stylesheet">

<link
href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
rel="stylesheet">

<style>

body{

    font-family:'Inter',sans-serif;

    background:#f6f7f8;

}

.main-content{

    margin-left:280px;

    padding:30px;

}

.topbar{

    display:flex;

    justify-content:space-between;

    align-items:center;

    margin-bottom:25px;

}

.user-info{

    display:flex;

    align-items:center;

    gap:15px;

}

.user-avatar{

    width:45px;

    height:45px;

    border-radius:50%;

    background:#163435;

    color:#fff;

    display:flex;

    justify-content:center;

    align-items:center;

    font-weight:bold;

}

.user-role{

    color:#888;

    font-size:13px;

}

.page-title h1{

    color:#163435;

    font-size:32px;

    font-weight:800;

}

.page-title p{

    color:#777;

}

.card-box{

    background:#fff;

    border-radius:16px;

    padding:25px;

    box-shadow:0 5px 18px rgba(0,0,0,.06);

    margin-bottom:25px;

}

.section-title{

    font-size:20px;

    font-weight:700;

    color:#163435;

    margin-bottom:20px;

}

.table td{

    padding:12px;

}

.badge{

    font-size:14px;

}

.action-buttons{

    display:flex;

    gap:10px;

    margin-top:20px;

}

</style>

</head>

<body>

<?php require 'sidebar.php'; ?>

<div class="main-content">

<div class="topbar">

<div>

<h4>

Lease Management

</h4>

</div>

<div class="user-info">

<div>

<div>

<?= htmlspecialchars($adminName) ?>

</div>

<div class="user-role">

Administrator

</div>

</div>

<div class="user-avatar">

<?= htmlspecialchars($initials) ?>

</div>

</div>

</div>

<div class="page-title">

<h1>

Lease Details

</h1>

<p>

View complete lease agreement details.

</p>

</div>

<!-- =========================================================
     LEASE INFORMATION
========================================================= -->

<div class="card-box">

<h4 class="section-title">

<i class="bi bi-file-earmark-text"></i>

Lease Information

</h4>

<table class="table">

<tr>

<th width="250">Lease ID</th>

<td>#<?= $lease['id']; ?></td>

</tr>

<tr>

<th>Status</th>

<td>

<span class="badge <?= $statusClass ?>">

<?= ucfirst($lease['status']); ?>

</span>

</td>

</tr>

<tr>

<th>Start Date</th>

<td>

<?= date('d M Y',strtotime($lease['start_date'])); ?>

</td>

</tr>

<tr>

<th>End Date</th>

<td>

<?= date('d M Y',strtotime($lease['end_date'])); ?>

</td>

</tr>

<tr>

<th>Duration</th>

<td>

<?= $lease['duration_months']; ?>

Months

</td>

</tr>

<tr>

<th>Monthly Rent</th>

<td>

<strong>

Rs.

<?= number_format($lease['agreed_monthly_rent'],2); ?>

</strong>

</td>

</tr>

<tr>

<th>Activated At</th>

<td>

<?=

$lease['activated_at']

? date('d M Y h:i A',strtotime($lease['activated_at']))

: '-';

?>

</td>

</tr>

<tr>

<th>Completed At</th>

<td>

<?=

$lease['completed_at']

? date('d M Y h:i A',strtotime($lease['completed_at']))

: '-';

?>

</td>

</tr>

</table>

</div>



<!-- =========================================================
     RESIDENT INFORMATION
========================================================= -->

<div class="card-box">

<h4 class="section-title">

<i class="bi bi-person-circle"></i>

Resident Information

</h4>

<table class="table">

<tr>

<th width="250">

Resident Name

</th>

<td>

<?= htmlspecialchars($lease['resident_name']); ?>

</td>

</tr>

<tr>

<th>Email</th>

<td>

<?= htmlspecialchars($lease['email']); ?>

</td>

</tr>

<tr>

<th>Phone</th>

<td>

<?= htmlspecialchars($lease['phone']); ?>

</td>

</tr>

<tr>

<th>Moving Date</th>

<td>

<?=

$lease['moving_date']

? date('d M Y',strtotime($lease['moving_date']))

: '-';

?>

</td>

</tr>

</table>

</div>



<!-- =========================================================
     UNIT INFORMATION
========================================================= -->

<div class="card-box">

<h4 class="section-title">

<i class="bi bi-building"></i>

Unit Information

</h4>

<table class="table">

<tr>
    <th width="250">Unit Number</th>
    <td><?= htmlspecialchars($lease['unit_number']); ?></td>
</tr>

<tr>
    <th>Bedrooms</th>
    <td><?= $lease['bedrooms']; ?></td>
</tr>


<tr>
    <th>Monthly Rent</th>
    <td>
        <strong>
            Rs. <?= number_format($lease['rent_amount'],2); ?>
        </strong>
    </td>
</tr>

</table>

</div>

<!-- =========================================================
     ACTION BUTTONS
========================================================= -->

<div class="card-box">

<div class="action-buttons">


<a
href="print_lease.php?id=<?= $lease['id']; ?>"
class="btn btn-success">

<i class="bi bi-printer"></i>

Print Lease

</a>

<?php if($lease['status']=="active"): ?>

<a
href="complete_lease.php?id=<?= $lease['id']; ?>"
class="btn btn-danger"
onclick="return confirm('Are you sure you want to complete this lease?');">

<i class="bi bi-check-circle"></i>

Complete Lease

</a>

<?php endif; ?>

</div>

</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>