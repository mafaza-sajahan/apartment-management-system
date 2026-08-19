<?php
session_start();

require '../db.php';

$today = date('Y-m-d');

$conn->query("
UPDATE leases
SET status='completed'
WHERE end_date < '$today'
AND status='active'
");

date_default_timezone_set('Asia/Colombo');


/* ==========================
   ADMIN LOGIN
========================== */

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}


/* ==========================
   ADMIN DETAILS
========================== */

$admin_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
SELECT id,name,email
FROM users
WHERE id=?
LIMIT 1
");

$stmt->bind_param("i",$admin_id);
$stmt->execute();

$admin = $stmt->get_result()->fetch_assoc();

$adminName = $admin['name'];

$nameParts = explode(' ',trim($adminName));

$initials = strtoupper(substr($nameParts[0],0,1));

if(count($nameParts)>1){
    $initials .= strtoupper(substr(end($nameParts),0,1));
}


/* ==========================
   GET LEASES
========================== */

$sql = "

SELECT

l.*,

u.unit_number,

r.name resident_name,
r.email,
r.phone

FROM leases l

INNER JOIN users r
ON l.resident_id=r.id

INNER JOIN units u
ON l.unit_id=u.id

ORDER BY l.created_at DESC

";

$result = $conn->query($sql);

$leases = [];

while($row=$result->fetch_assoc()){
    $leases[]=$row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Leases - Apartment Hub</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
    width:42px;
    height:42px;
    border-radius:50%;
    background:#163435;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:bold;
}

.user-role{
    color:#888;
    font-size:13px;
}

.page-title h1{
    font-size:20px;
    font-weight:800;
    color:#163435;
}

.page-title p{
    color:#888;
}

.stats{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
    margin-bottom:30px;
}


.stat-card{

    background:linear-gradient(135deg,#183F40,#102F30);

    border-radius:15px;

    padding:20px;

    box-shadow:0 5px 15px rgba(0,0,0,.05);

}

.stat-card h2{

    font-size:20px;

    color:white;

    margin-bottom:5px;

}

.stat-card p{

    margin:0;

    color:white;

}

.table-card{

    background:white;

    border-radius:15px;

    padding:25px;

    box-shadow:0 5px 20px rgba(0,0,0,.05);

}

.table thead{

    background:#163435;

    color:white;

}

.badge-active{

    background:#198754;

}

.badge-upcoming{

    background:#0d6efd;

}

.badge-completed{

    background:#6c757d;

}




/* TOPBAR */

.parking-topbar-left{
    display:flex;
    align-items:center;
    gap:12px;
    min-width:0;
}

.parking-page-title{
    margin:0;
    display:flex;
    align-items:center;
    gap:10px;
    color:#102F30;
    font-size:20px;
    font-weight:700;
}

.parking-page-title i{
    color:#627460;
}

.parking-admin-text{
    text-align:right;
}

.parking-admin-name{
    font-size:14px;
    font-weight:700;
    color:#102F30;
}

.parking-admin-role{
    font-size:12px;
    color:#888;
}

/* PAGE HEADING */

.page-heading{
    margin-bottom:25px;
}

.page-heading h1{
    font-size:36px;
    font-weight:800;
    color:#102F30;
    margin-bottom:5px;
}

.page-heading p{
    color:#6d6d6d;
    margin:0;
}
</style>

</head>

<body>

<?php require 'sidebar.php'; ?>

<div class="main-content">

    <!-- TOPBAR -->
    <div class="topbar">

        <div class="lease-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()">
                <i class="bi bi-list"></i>
            </button>

            <h5 class="parking-page-title">
                <i class="bi bi-file-earmark-text"></i>
                <span>Lease Management</span>
            </h5>

        </div>

        <div class="admin-info">

            <div class="parking-admin-text">

                <div class="parking-admin-name">
                    <?= htmlspecialchars($adminName); ?>
                </div>

                <div class="parking-admin-role">
                    Administrator
                </div>

            </div>

            <div class="admin-avatar">
                <?= htmlspecialchars($initials); ?>
            </div>

        </div>

    </div>

<div class="page-title">

<div class="page-heading">

    <h3>Manage Lease Agreements</h3>

    <p>
        Create, renew and manage apartment lease agreements.
    </p>

</div>

</div>

<div class="stats">

<div class="stat-card ">

<h2><?= count($leases) ?></h2>

<p>Total Leases</p>

</div>

<div class="stat-card">

<h2><?= count(array_filter($leases,function($l){return $l['status']=='active';})) ?></h2>

<p>Active</p>

</div>

<div class="stat-card">

<h2><?= count(array_filter($leases,function($l){return $l['status']=='upcoming';})) ?></h2>

<p>Upcoming</p>

</div>

<div class="stat-card">

<h2><?= count(array_filter($leases,function($l){return $l['status']=='completed';})) ?></h2>

<p>Completed</p>

</div>

</div>

<div class="table-card">

<h5 class="mb-4">
All Lease Agreements
</h5>
<div class="table-responsive">


<?php if(isset($_GET['renewed'])): ?>

<div class="alert alert-success">

<i class="bi bi-check-circle-fill"></i>

Lease renewed successfully.

</div>

<?php endif; ?>

<table class="table table-hover align-middle">

<thead>

<tr>

<th>Lease ID</th>

<th>Resident</th>

<th>Unit</th>

<th>Start Date</th>

<th>End Date</th>

<th>Monthly Rent</th>

<th>Status</th>

<th>Actions</th>

</tr>

</thead>

<tbody>

<?php if(count($leases)>0): ?>

<?php foreach($leases as $lease): ?>

<tr>

<td>

<strong>
<?= $lease['id'] ?>
</strong>

</td>

<td>

<strong>

<?= htmlspecialchars($lease['resident_name']) ?>

</strong>

<br>

<small class="text-muted">

<?= htmlspecialchars($lease['email']) ?>

</small>

<br>

<small class="text-muted">

<?= htmlspecialchars($lease['phone']) ?>

</small>

</td>

<td>

<?= htmlspecialchars($lease['unit_number']) ?>

</td>

<td>

<?= date('d M Y',strtotime($lease['start_date'])) ?>

</td>

<td>

<?= date('d M Y',strtotime($lease['end_date'])) ?>

</td>

<td>

<strong>

Rs.
<?= number_format($lease['agreed_monthly_rent'],2) ?>

</strong>

</td>

<td>

<?php

$statusClass="badge bg-secondary";

if($lease['status']=="active")
$statusClass="badge bg-success";

elseif($lease['status']=="upcoming")
$statusClass="badge bg-primary";

elseif($lease['status']=="completed")
$statusClass="badge bg-dark";

?>

<span class="<?= $statusClass ?>">

<?= ucfirst($lease['status']) ?>

</span>

</td>

<td>

<a
href="view_lease.php?id=<?= $lease['id'] ?>"
class="btn btn-sm btn-outline-primary">

<i class="bi bi-eye"></i>

View

</a>

<a
href="print_lease.php?id=<?= $lease['id'] ?>"
class="btn btn-sm btn-outline-success">

<i class="bi bi-printer"></i>

Print

</a>



<?php if($lease['status']=="active" || $lease['status']=="upcoming"): ?>

<a
href="renew_lease.php?id=<?= $lease['id'] ?>"
class="btn btn-sm btn-outline-warning">

<i class="bi bi-arrow-repeat"></i>

Renew

</a>

<?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="8" class="text-center py-5">

<i class="bi bi-file-earmark-text fs-1 text-secondary"></i>

<h5 class="mt-3">

No Lease Agreements Found

</h5>

<p class="text-muted">

Lease records will appear here after advance payment confirmation.

</p>

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</div>

<script>

document.addEventListener("DOMContentLoaded",function(){

    const rows=document.querySelectorAll("tbody tr");

    rows.forEach(function(row){

        row.addEventListener("mouseenter",function(){

            this.style.transition="0.2s";
            this.style.background="#f8f9fa";

        });

        row.addEventListener("mouseleave",function(){

            this.style.background="";

        });

    });

});

</script>

</body>

</html>