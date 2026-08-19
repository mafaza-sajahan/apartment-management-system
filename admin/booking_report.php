<?php
session_start();

require '../db.php';

date_default_timezone_set('Asia/Colombo');

/* =========================================================
   ADMIN LOGIN
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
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
   GET BOOKINGS
========================================================= */

$sql = "

SELECT

b.*,

u.unit_number,

r.name AS resident_name,

r.email,

r.phone

FROM bookings b

INNER JOIN users r
ON b.resident_id = r.id

INNER JOIN units u
ON b.unit_id = u.id

ORDER BY b.created_at DESC

";

$result = $conn->query($sql);

$bookings = [];

while($row = $result->fetch_assoc()){

    $bookings[] = $row;

}

/* =========================================================
   SUMMARY
========================================================= */

$totalBookings = count($bookings);

$pendingBookings = count(array_filter($bookings,function($b){

    return $b['status']=="pending";

}));

$approvedBookings = count(array_filter($bookings,function($b){

    return $b['status']=="approved";

}));

$confirmedBookings = count(array_filter($bookings,function($b){

    return $b['status']=="confirmed";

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

Booking Report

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
    color:white;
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
}

.stat-card h2{
    color:#163435;
    font-size:30px;
    font-weight:800;
}

.stat-card p{
    margin:0;
    color:#777;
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

Booking Report

</h1>

<p>

View and print all booking records.

</p>

</div>

<div class="stats">

<div class="stat-card">

<h2>

<?= $totalBookings; ?>

</h2>

<p>

Total Bookings

</p>

</div>

<div class="stat-card">

<h2>

<?= $pendingBookings; ?>

</h2>

<p>

Pending

</p>

</div>

<div class="stat-card">

<h2>

<?= $approvedBookings; ?>

</h2>

<p>

Approved

</p>

</div>

<div class="stat-card">

<h2>

<?= $confirmedBookings; ?>

</h2>

<p>

Confirmed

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
id="searchBooking"
class="form-control"
placeholder="Search resident, unit or status..."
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
     BOOKINGS TABLE
========================================================= -->

<div class="card border-0 shadow-sm rounded-4">

<div class="card-body">

<h5 class="mb-4">

All Bookings

</h5>

<div class="table-responsive">

<table
class="table table-hover align-middle"
id="bookingTable"
>

<thead class="table-dark">

<tr>

<th>ID</th>

<th>Resident</th>

<th>Unit</th>

<th>Booking Date</th>

<th>Move-in Date</th>

<th>Status</th>

</tr>

</thead>

<tbody>

<?php if(count($bookings)>0): ?>

<?php foreach($bookings as $booking): ?>

<tr>

<td>

<?= $booking['id']; ?>

</td>

<td>

<strong>

<?= htmlspecialchars($booking['resident_name']); ?>

</strong>

<br>

<small class="text-muted">

<?= htmlspecialchars($booking['email']); ?>

</small>

<br>

<small class="text-muted">

<?= htmlspecialchars($booking['phone']); ?>

</small>

</td>

<td>

<?= htmlspecialchars($booking['unit_number']); ?>

</td>

<td>

<?= date("d M Y",strtotime($booking['created_at'])); ?>

</td>

<td>

<?= date("d M Y",strtotime($booking['preferred_move_in_date'])); ?>

</td>

<td>

<?php

$statusClass="bg-secondary";

switch($booking['status']){

case "pending":
$statusClass="bg-warning";
break;

case "approved":
$statusClass="bg-primary";
break;

case "confirmed":
$statusClass="bg-success";
break;

case "rejected":
$statusClass="bg-danger";
break;

case "awaiting_advance":
$statusClass="bg-info";
break;

}

?>

<span class="badge <?= $statusClass; ?>">

<?= ucwords(str_replace("_"," ",$booking['status'])); ?>

</span>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="6" class="text-center py-5">

<i class="bi bi-calendar-x fs-1 text-secondary"></i>

<h5 class="mt-3">

No Bookings Found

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
   BOOKING SEARCH
========================================================= */

document
.getElementById("searchBooking")
.addEventListener("keyup",function(){

let value=this.value.toLowerCase();

let rows=document.querySelectorAll(
"#bookingTable tbody tr"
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

#searchBooking{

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

}

</style>

</div>

</body>

</html>