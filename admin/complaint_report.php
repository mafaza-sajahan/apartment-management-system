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
    $_SESSION['role'] != 'admin'
) {

    header("Location: ../login.php");
    exit;

}


/* =========================================================
   ADMIN DETAILS
========================================================= */

$admin_id = $_SESSION['user_id'];

$stmt = $conn->prepare("

SELECT

id,
name,
email

FROM users

WHERE id=?

LIMIT 1

");

$stmt->bind_param("i",$admin_id);

$stmt->execute();

$admin = $stmt->get_result()->fetch_assoc();

$stmt->close();

$adminName = $admin['name'];

$nameParts = explode(" ",trim($adminName));

$initials = strtoupper(substr($nameParts[0],0,1));

if(count($nameParts)>1){

$initials .= strtoupper(substr(end($nameParts),0,1));

}


/* =========================================================
   GET COMPLAINT REQUESTS
========================================================= */

$sql = "

SELECT

r.*,

u.unit_number,

us.name AS resident_name,

us.email,

us.phone

FROM requests r

INNER JOIN users us
ON r.resident_id = us.id

INNER JOIN units u
ON r.unit_id = u.id

WHERE r.type='complaint'

ORDER BY r.created_at DESC

";

$result = $conn->query($sql);

$complaints = [];

while($row = $result->fetch_assoc()){

    $complaints[] = $row;

}


/* =========================================================
   SUMMARY
========================================================= */

$totalComplaints = count($complaints);

$pendingComplaints = 0;

$inProgressComplaints = 0;

$resolvedComplaints = 0;

foreach($complaints as $complaint){

    if($complaint['status']=="pending"){

        $pendingComplaints++;

    }

    elseif(
        $complaint['status']=="in progress" ||
        $complaint['status']=="in_progress"
    ){

        $inProgressComplaints++;

    }

    elseif($complaint['status']=="resolved"){

        $resolvedComplaints++;

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>

Complaint Report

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
    font-weight:700;
}

.user-role{
    color:#777;
    font-size:13px;
}

.page-title h1{
    color:#163435;
    font-size:32px;
    font-weight:800;
    margin-bottom:5px;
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
    transition:.25s;
}

.stat-card:hover{
    transform:translateY(-4px);
}

.stat-card h2{
    color:#163435;
    font-size:30px;
    font-weight:800;
    margin-bottom:5px;
}

.stat-card p{
    margin:0;
    color:#777;
}

@media(max-width:992px){

.stats{

grid-template-columns:repeat(2,1fr);

}

}

@media(max-width:576px){

.stats{

grid-template-columns:1fr;

}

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

Complaint Report

</h1>

<p>

View and print all resident complaint requests.

</p>

</div>


<div class="stats">

<div class="stat-card">

<h2>

<?= $totalComplaints; ?>

</h2>

<p>

Total Complaints

</p>

</div>

<div class="stat-card">

<h2>

<?= $pendingComplaints; ?>

</h2>

<p>

Pending

</p>

</div>

<div class="stat-card">

<h2>

<?= $inProgressComplaints; ?>

</h2>

<p>

In Progress

</p>

</div>

<div class="stat-card">

<h2>

<?= $resolvedComplaints; ?>

</h2>

<p>

Resolved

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
id="searchComplaint"
class="form-control"
placeholder="Search resident, title, priority or status..."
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
     COMPLAINT TABLE
========================================================= -->

<div class="card border-0 shadow-sm rounded-4">

<div class="card-body">

<h5 class="mb-4">

Resident Complaint Requests

</h5>

<div class="table-responsive">

<table
class="table table-hover align-middle"
id="complaintTable"
>

<thead class="table-dark">

<tr>

<th>ID</th>

<th>Resident</th>

<th>Unit</th>

<th>Title</th>

<th>Priority</th>

<th>Description</th>

<th>Assigned Worker</th>

<th>Admin Reply</th>

<th>Status</th>

<th>Date</th>

</tr>

</thead>

<tbody>

<?php if(count($complaints)>0): ?>

<?php foreach($complaints as $complaint): ?>

<tr>

<td>

#<?= $complaint['id']; ?>

</td>

<td>

<strong>

<?= htmlspecialchars($complaint['resident_name']); ?>

</strong>

<br>

<small class="text-muted">

<?= htmlspecialchars($complaint['email']); ?>

</small>

<br>

<small class="text-muted">

<?= htmlspecialchars($complaint['phone']); ?>

</small>

</td>

<td>

<?= htmlspecialchars($complaint['unit_number']); ?>

</td>

<td>

<?= htmlspecialchars($complaint['title']); ?>

</td>

<td>

<span class="badge bg-info">

<?= htmlspecialchars($complaint['priority']); ?>

</span>

</td>

<td style="min-width:250px;">

<?= htmlspecialchars($complaint['description']); ?>

</td>

<td>

<?= !empty($complaint['assigned_worker'])
? htmlspecialchars($complaint['assigned_worker'])
: "-"; ?>

</td>

<td>

<?= !empty($complaint['admin_reply'])
? htmlspecialchars($complaint['admin_reply'])
: "-"; ?>

</td>

<td>

<?php

$statusClass="bg-secondary";

switch(strtolower($complaint['status'])){

case "pending":
$statusClass="bg-warning";
break;

case "in progress":
case "in_progress":
$statusClass="bg-primary";
break;

case "resolved":
$statusClass="bg-success";
break;

case "rejected":
$statusClass="bg-danger";
break;

}

?>

<span class="badge <?= $statusClass; ?>">

<?= ucwords(str_replace("_"," ",$complaint['status'])); ?>

</span>

</td>

<td>

<?= date("d M Y",strtotime($complaint['created_at'])); ?>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="10" class="text-center py-5">

<i class="bi bi-exclamation-circle fs-1 text-secondary"></i>

<h5 class="mt-3">

No Complaint Requests Found

</h5>

<p class="text-muted">

Complaint requests will appear here.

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

/* =========================================================
   COMPLAINT SEARCH
========================================================= */

document
.getElementById("searchComplaint")
.addEventListener("keyup", function(){

    let value = this.value.toLowerCase();

    let rows = document.querySelectorAll(
        "#complaintTable tbody tr"
    );

    rows.forEach(function(row){

        let text = row.innerText.toLowerCase();

        if(text.indexOf(value) > -1){

            row.style.display = "";

        }else{

            row.style.display = "none";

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

#searchComplaint{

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

font-size:12px;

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
