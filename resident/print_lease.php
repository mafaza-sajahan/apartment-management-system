<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Invalid Lease.");
}

$lease_id = (int)$_GET['id'];

$sql = "
SELECT

l.*,

u.unit_number,
u.bedrooms,
u.rent_amount,

usr.name,
usr.email,
usr.phone,
usr.moving_date

FROM leases l

INNER JOIN units u
ON l.unit_id = u.id

INNER JOIN users usr
ON l.resident_id = usr.id

WHERE l.id = ?

LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i",$lease_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows==0){
    die("Lease not found.");
}

$lease=$result->fetch_assoc();

$status="Active";

$today=date("Y-m-d");

if($today<$lease['start_date'])
    $status="Upcoming";

if($today>$lease['end_date'])
    $status="Completed";
?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">

<title>

Lease Agreement

</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

body{

background:#eee;

padding:40px;

font-family:Arial,sans-serif;

}

.print-area{

background:white;

max-width:900px;

margin:auto;

padding:50px;

box-shadow:0 10px 30px rgba(0,0,0,.15);

}

.logo{

font-size:40px;

color:#163435;

font-weight:bold;

}

.title{

font-size:30px;

font-weight:bold;

color:#163435;

margin-top:10px;

}

.subtitle{

color:#666;

margin-bottom:40px;

}

.section-title{

font-size:22px;

font-weight:bold;

color:#163435;

margin-top:35px;

margin-bottom:20px;

border-bottom:2px solid #163435;

padding-bottom:8px;

}

.table td{

padding:12px;

}

.signature{

margin-top:80px;

}

.line{

border-top:2px solid black;

margin-top:50px;

padding-top:10px;

text-align:center;

}

@media print{

body{

background:white;

padding:0;

}

.print-area{

box-shadow:none;

width:100%;

}

.no-print{

display:none;

}

}

</style>

</head>

<body>

<div class="print-area">

<div class="text-center">

<div class="logo">

<i class="bi bi-buildings-fill"></i>

Apartment Hub

</div>

<div class="title">

LEASE AGREEMENT

</div>

<div class="subtitle">

Apartment Management System

</div>

</div>

<!-- ==========================================
RESIDENT INFORMATION
========================================== -->

<h3 class="section-title">
    Resident Information
</h3>

<table class="table table-bordered">

<tr>
    <th width="30%">Resident Name</th>
    <td><?= htmlspecialchars($lease['name']) ?></td>
</tr>

<tr>
    <th>Email</th>
    <td><?= htmlspecialchars($lease['email']) ?></td>
</tr>

<tr>
    <th>Phone Number</th>
    <td><?= htmlspecialchars($lease['phone']) ?></td>
</tr>

<tr>
    <th>Move-in Date</th>
    <td><?= date("d F Y", strtotime($lease['start_date'])) ?></td>
</tr>

</table>



<!-- ==========================================
APARTMENT INFORMATION
========================================== -->

<h3 class="section-title">
    Apartment Information
</h3>

<table class="table table-bordered">

<tr>
    <th width="30%">Unit Number</th>
    <td><?= htmlspecialchars($lease['unit_number']) ?></td>
</tr>

<tr>
    <th>Bedrooms</th>
    <td><?= $lease['bedrooms'] ?></td>
</tr>

</table>



<!-- ==========================================
LEASE INFORMATION
========================================== -->

<h3 class="section-title">
    Lease Information
</h3>

<table class="table table-bordered">

<tr>
    <th width="30%">Lease Start Date</th>
    <td><?= date('d F Y',strtotime($lease['start_date'])) ?></td>
</tr>

<tr>
    <th>Lease End Date</th>
    <td><?= date('d F Y',strtotime($lease['end_date'])) ?></td>
</tr>

<tr>
    <th>Lease Duration</th>
    <td><?= $lease['duration_months'] ?> Months</td>
</tr>

<tr>
    <th>Monthly Rent</th>
    <td>
<?= $lease['rent_amount'] ?>    </td>
</tr>

<tr>
    <th>Status</th>
    <td>

<?php

if($status=="Active")
{
    echo "<span class='badge bg-success'>Active</span>";
}
elseif($status=="Upcoming")
{
    echo "<span class='badge bg-primary'>Upcoming</span>";
}
else
{
    echo "<span class='badge bg-danger'>Completed</span>";
}

?>

    </td>
</tr>

</table>

<!-- ==========================================
LEASE TERMS & CONDITIONS
========================================== -->

<h3 class="section-title">
    Terms & Conditions
</h3>

<ol class="ps-3" style="line-height:2;">
    <li>The resident agrees to pay the monthly rent on or before the due date.</li>
    <li>The apartment shall be used only for residential purposes.</li>
    <li>The resident is responsible for maintaining the apartment in good condition.</li>
    <li>Any damages caused by the resident shall be repaired at the resident's expense.</li>
    <li>The resident must comply with all Apartment Hub rules and regulations.</li>
    <li>The management office must be informed before vacating the apartment.</li>
</ol>


<!-- ==========================================
SIGNATURES
========================================== -->

<div class="row signature">

    <div class="col-6 text-center">

        <div class="line">
            Resident Signature
        </div>

    </div>

    <div class="col-6 text-center">

        <div class="line">
            Apartment Manager
        </div>

    </div>

</div>


<div class="mt-5 text-end">

    <strong>

        Printed Date :

        <?= date('d F Y') ?>

    </strong>

</div>


<hr class="my-5">

<div class="text-center text-muted">

    Apartment Hub Management System<br>

    This document was generated electronically.

</div>


<div class="text-center mt-4 no-print">

    <button class="btn btn-success me-2" onclick="window.print()">

        <i class="bi bi-printer"></i>

        Print

    </button>

    <button class="btn btn-secondary" onclick="window.close()">

        <i class="bi bi-x-circle"></i>

        Close

    </button>

</div>

</div>


<script>

window.onload=function(){

    window.print();

};

</script>

</body>

</html>
