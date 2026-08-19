<?php
session_start();

require '../db.php';

date_default_timezone_set('Asia/Colombo');

/* =========================================================
   ADMIN LOGIN
========================================================= */

if(
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role']!='admin'
){
    header("Location: ../login.php");
    exit;
}

/* =========================================================
   ADMIN DETAILS
========================================================= */

$adminName=$_SESSION['name'] ?? "Administrator";

$nameParts=explode(" ",trim($adminName));

$initials=strtoupper(substr($nameParts[0],0,1));

if(count($nameParts)>1){

$initials.=strtoupper(substr(end($nameParts),0,1));

}

/* =========================================================
   GET LEASES
========================================================= */

$sql="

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

$result=$conn->query($sql);

$leases=[];

while($row=$result->fetch_assoc()){

$leases[]=$row;

}

/* =========================================================
   SUMMARY
========================================================= */

$totalLeases=count($leases);

$activeLeases=count(array_filter($leases,function($l){

return $l['status']=="active";

}));

$upcomingLeases=count(array_filter($leases,function($l){

return $l['status']=="upcoming";

}));

$completedLeases=count(array_filter($leases,function($l){

return $l['status']=="completed";

}));

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>

Lease Report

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

.stats{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
    margin:30px 0;
}

.stat-card{
    background:#fff;
    border-radius:15px;
    padding:22px;
    box-shadow:0 5px 18px rgba(0,0,0,.06);
    transition:.2s;
}

.stat-card:hover{
    transform:translateY(-3px);
}

.stat-card h2{
    color:#163435;
    font-size:30px;
    font-weight:800;
    margin-bottom:5px;
}

.stat-card p{
    color:#777;
    margin:0;
}

</style>

</head>

<body>

<?php require 'sidebar.php'; ?>

<div class="main-content">

<div class="topbar">

<div>

<h4>

Reports

</h4>

</div>

<div class="user-info">

<div>

<div>

<?= htmlspecialchars($adminName); ?>

</div>

<div class="user-role">

Administrator

</div>

</div>

<div class="user-avatar">

<?= htmlspecialchars($initials); ?>

</div>

</div>

</div>

<div class="page-title">

<h1>

Lease Report

</h1>

<p>

View and print all lease agreements.

</p>

</div>

<div class="stats">

<div class="stat-card">

<h2>

<?= $totalLeases; ?>

</h2>

<p>

Total Leases

</p>

</div>

<div class="stat-card">

<h2>

<?= $activeLeases; ?>

</h2>

<p>

Active Leases

</p>

</div>

<div class="stat-card">

<h2>

<?= $upcomingLeases; ?>

</h2>

<p>

Upcoming Leases

</p>

</div>

<div class="stat-card">

<h2>

<?= $completedLeases; ?>

</h2>

<p>

Completed Leases

</p>

</div>

</div>

<!-- =========================================================
     SEARCH + ACTIONS
========================================================= -->

<div class="d-flex justify-content-between align-items-center mb-4">

<div class="w-50">

<input
type="text"
id="searchLease"
class="form-control"
placeholder="Search resident, unit or lease status..."
>

</div>

<div>

<button
class="btn btn-success"
onclick="window.print()"
>

<i class="bi bi-printer"></i>

Print Report

</button>

<a
href="reports.php"
class="btn btn-secondary ms-2"
>

<i class="bi bi-arrow-left"></i>

Back

</a>

</div>

</div>



<!-- =========================================================
     LEASE TABLE
========================================================= -->

<div class="card border-0 shadow-sm rounded-4">

<div class="card-body">

<h5 class="mb-4">

All Lease Agreements

</h5>

<div class="table-responsive">

<table
class="table table-hover align-middle"
id="leaseTable"
>

<thead class="table-dark">

<tr>

<th>Lease ID</th>

<th>Resident</th>

<th>Unit</th>

<th>Start Date</th>

<th>End Date</th>

<th>Monthly Rent</th>

<th>Status</th>

</tr>

</thead>

<tbody>

<?php if(count($leases)>0): ?>

<?php foreach($leases as $lease): ?>

<tr>

<td>

<strong>

#<?= $lease['id']; ?>

</strong>

</td>

<td>

<strong>

<?= htmlspecialchars($lease['resident_name']); ?>

</strong>

<br>

<small class="text-muted">

<?= htmlspecialchars($lease['email']); ?>

</small>

<br>

<small class="text-muted">

<?= htmlspecialchars($lease['phone']); ?>

</small>

</td>

<td>

<?= htmlspecialchars($lease['unit_number']); ?>

</td>

<td>

<?= date("d M Y",strtotime($lease['start_date'])); ?>

</td>

<td>

<?= date("d M Y",strtotime($lease['end_date'])); ?>

</td>

<td>

<strong>

Rs.

<?= number_format($lease['agreed_monthly_rent'],2); ?>

</strong>

</td>

<td>

<?php

$statusClass="bg-secondary";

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

<span class="badge <?= $statusClass; ?>">

<?= ucfirst($lease['status']); ?>

</span>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="7" class="text-center py-5">

<i class="bi bi-file-earmark-text fs-1 text-secondary"></i>

<h5 class="mt-3">

No Lease Records Found

</h5>

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</div>

<script>

/* =========================================================
   LEASE SEARCH
========================================================= */

document
.getElementById("searchLease")
.addEventListener("keyup",function(){

let value=this.value.toLowerCase();

let rows=document.querySelectorAll(
"#leaseTable tbody tr"
);

rows.forEach(function(row){

let text=row.innerText.toLowerCase();

if(text.indexOf(value)>-1){

row.style.display="";

}else{

row.style.display="none";

}

});

});

</script>


<style>

/* =========================================================
   PRINT STYLE
========================================================= */

@media print{

body{

background:white;

}

.sidebar{

display:none !important;

}

.topbar{

display:none !important;

}

.btn{

display:none !important;

}

#searchLease{

display:none !important;

}

.main-content{

margin-left:0;

padding:0;

}

.card{

box-shadow:none !important;

border:none !important;

}

.page-title{

margin-bottom:30px;

}

table{

font-size:13px;

}

thead{

display:table-header-group;

}

tr{

page-break-inside:avoid;

}

}

</style>

</div>

</body>

</html>