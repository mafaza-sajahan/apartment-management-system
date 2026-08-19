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
   GET UTILITY BILLS
========================================================= */

$sql="

SELECT

ub.*,

u.unit_number,

us.name resident_name,

us.email,

us.phone

FROM utility_bills ub

INNER JOIN users us
ON ub.resident_id=us.id

INNER JOIN units u
ON ub.unit_id=u.id

ORDER BY ub.due_date DESC

";

$result=$conn->query($sql);

$bills=[];

while($row=$result->fetch_assoc()){

$bills[]=$row;

}

/* =========================================================
   SUMMARY
========================================================= */

$totalBills=count($bills);

$paidBills=count(array_filter($bills,function($b){

return $b['status']=="paid";

}));

$pendingBills=count(array_filter($bills,function($b){

return $b['status']=="pending";

}));

$overdueBills=count(array_filter($bills,function($b){

return $b['status']=="overdue";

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

Utility Report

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

Utility Report

</h1>

<p>

View and print all utility bill records.

</p>

</div>

<div class="stats">

<div class="stat-card">

<h2>

<?= $totalBills; ?>

</h2>

<p>

Total Utility Bills

</p>

</div>

<div class="stat-card">

<h2>

<?= $paidBills; ?>

</h2>

<p>

Paid Bills

</p>

</div>

<div class="stat-card">

<h2>

<?= $pendingBills; ?>

</h2>

<p>

Pending Bills

</p>

</div>

<div class="stat-card">

<h2>

<?= $overdueBills; ?>

</h2>

<p>

Overdue Bills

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
id="searchUtility"
class="form-control"
placeholder="Search resident, unit or utility type..."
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
     UTILITY TABLE
========================================================= -->

<div class="card border-0 shadow-sm rounded-4">

<div class="card-body">

<h5 class="mb-4">

All Utility Bills

</h5>

<div class="table-responsive">

<table
class="table table-hover align-middle"
id="utilityTable"
>

<thead class="table-dark">

<tr>

<th>Bill ID</th>

<th>Resident</th>

<th>Unit</th>

<th>Utility Type</th>

<th>Amount</th>

<th>Due Date</th>

<th>Paid Date</th>

<th>Status</th>

</tr>

</thead>

<tbody>

<?php if(count($bills)>0): ?>

<?php foreach($bills as $bill): ?>

<tr>

<td>

#<?= $bill['id']; ?>

</td>

<td>

<strong>

<?= htmlspecialchars($bill['resident_name']); ?>

</strong>

<br>

<small class="text-muted">

<?= htmlspecialchars($bill['email']); ?>

</small>

<br>

<small class="text-muted">

<?= htmlspecialchars($bill['phone']); ?>

</small>

</td>

<td>

<?= htmlspecialchars($bill['unit_number']); ?>

</td>

<td>

<?= ucfirst(htmlspecialchars($bill['utility_type'])); ?>

</td>

<td>

<strong>

Rs.

<?= number_format($bill['amount'],2); ?>

</strong>

</td>

<td>

<?= date("d M Y",strtotime($bill['due_date'])); ?>

</td>

<td>

<?php

if(
!empty($bill['paid_date']) &&
$bill['paid_date']!="0000-00-00"
){

echo date(
"d M Y",
strtotime($bill['paid_date'])
);

}else{

echo "-";

}

?>

</td>

<td>

<?php

$statusClass="bg-secondary";

switch($bill['status']){

case "paid":
$statusClass="bg-success";
break;

case "pending":
$statusClass="bg-warning";
break;

case "overdue":
$statusClass="bg-danger";
break;

}

?>

<span class="badge <?= $statusClass; ?>">

<?= ucfirst($bill['status']); ?>

</span>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="8" class="text-center py-5">

<i class="bi bi-lightning-charge fs-1 text-secondary"></i>

<h5 class="mt-3">

No Utility Bills Found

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
   UTILITY SEARCH
========================================================= */

document
.getElementById("searchUtility")
.addEventListener("keyup",function(){

let value=this.value.toLowerCase();

let rows=document.querySelectorAll(
"#utilityTable tbody tr"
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

#searchUtility{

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
