<?php
session_start();

require '../db.php';

date_default_timezone_set('Asia/Colombo');

/* =========================================================
   ADMIN LOGIN
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'admin'
){
    header("Location: ../login.php");
    exit;
}

/* =========================================================
   ADMIN DETAILS
========================================================= */

$adminName = $_SESSION['name'] ?? 'Administrator';

$nameParts = explode(' ', trim($adminName));

$initials = strtoupper(substr($nameParts[0],0,1));

if(count($nameParts)>1){
    $initials .= strtoupper(substr(end($nameParts),0,1));
}

/* =========================================================
   GET RESIDENTS
========================================================= */

$sql = "

SELECT
u.id,
u.name,
u.email,
u.phone,
u.status,
u.created_at,
units.unit_number
FROM users u
LEFT JOIN units
ON u.unit_id = units.id
WHERE u.role='resident'
ORDER BY u.created_at DESC

WHERE role='resident'

ORDER BY created_at DESC

";

$result = $conn->query($sql);

$residents=[];

while($row=$result->fetch_assoc()){

$residents[]=$row;

}

/* =========================================================
   SUMMARY
========================================================= */

$totalResidents = count($residents);

$activeResidents =
count(
array_filter(
$residents,
fn($r)=>$r['status']=="active"
)
);

$inactiveResidents =
$totalResidents-
$activeResidents;

$assignedUnits =
count(
array_filter(
$residents,
fn($r)=>!empty($r['unit_id'])
)
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>

Resident Report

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
    font-size:32px;
    font-weight:800;
    color:#163435;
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

Resident Report

</h1>

<p>

View and print all resident information.

</p>

</div>



<div class="stats">

<div class="stat-card">

<h2>

<?= $totalResidents; ?>

</h2>

<p>

Total Residents

</p>

</div>



<div class="stat-card">

<h2>

<?= $activeResidents; ?>

</h2>

<p>

Active Residents

</p>

</div>



<div class="stat-card">

<h2>

<?= $inactiveResidents; ?>

</h2>

<p>

Inactive Residents

</p>

</div>



<div class="stat-card">

<h2>

<?= $assignedUnits; ?>

</h2>

<p>

Assigned Units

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
id="searchResident"
class="form-control"
placeholder="Search by name, email or phone..."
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
     RESIDENT TABLE
========================================================= -->

<div class="card border-0 shadow-sm rounded-4">

<div class="card-body">

<h5 class="mb-4">

All Residents

</h5>

<div class="table-responsive">

<table
class="table table-hover align-middle"
id="residentTable"
>

<thead class="table-dark">

<tr>

<th>ID</th>

<th>Name</th>

<th>Email</th>

<th>Phone</th>

<th>Unit</th>

<th>Status</th>

<th>Registered</th>

</tr>

</thead>

<tbody>

<?php if(count($residents)>0): ?>

<?php foreach($residents as $resident): ?>

<tr>

<td>

<?= $resident['id']; ?>

</td>

<td>

<strong>

<?= htmlspecialchars($resident['name']); ?>

</strong>

</td>

<td>

<?= htmlspecialchars($resident['email']); ?>

</td>

<td>

<?= htmlspecialchars($resident['phone']); ?>

</td>

<td>

<?php

echo !empty($resident['unit_number'])
    ? htmlspecialchars($resident['unit_number'])
    : "-";

?>

</td>

<td>

<?php

$statusClass="bg-secondary";

if($resident['status']=="active"){

$statusClass="bg-success";

}elseif($resident['status']=="inactive"){

$statusClass="bg-danger";

}

?>

<span class="badge <?= $statusClass; ?>">

<?= ucfirst($resident['status']); ?>

</span>

</td>

<td>

<?= date("d M Y",strtotime($resident['created_at'])); ?>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="7" class="text-center py-5">

<i class="bi bi-people fs-1 text-secondary"></i>

<h5 class="mt-3">

No Residents Found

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
   SEARCH RESIDENT
========================================================= */

document.getElementById("searchResident").addEventListener("keyup", function(){

    let value = this.value.toLowerCase();

    let rows = document.querySelectorAll("#residentTable tbody tr");

    rows.forEach(function(row){

        let text = row.innerText.toLowerCase();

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

.topbar{

display:none;

}

.btn{

display:none !important;

}

#searchResident{

display:none;

}

.sidebar{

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

}

</style>

</div>

</body>

</html>