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
   GET RENTS
========================================================= */

$sql="

SELECT

rt.*,

u.unit_number,

us.name resident_name,

us.email,

us.phone

FROM rents rt

INNER JOIN users us
ON rt.resident_id=us.id

INNER JOIN units u
ON rt.unit_id=u.id

ORDER BY rt.due_date DESC

";

$result=$conn->query($sql);

$rents=[];

while($row=$result->fetch_assoc()){

$rents[]=$row;

}

/* =========================================================
   SUMMARY
========================================================= */

$totalRents=count($rents);

$paidRents=count(array_filter($rents,function($r){

return $r['status']=="paid";

}));

$pendingRents=count(array_filter($rents,function($r){

return $r['status']=="pending";

}));

$overdueRents=count(array_filter($rents,function($r){

return $r['status']=="overdue";

}));

?>

<!-- =========================================================
     SEARCH + ACTIONS
========================================================= -->

<div class="d-flex justify-content-between align-items-center mb-4">

<div class="w-50">

<input
type="text"
id="searchRent"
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
     RENT TABLE
========================================================= -->

<div class="card border-0 shadow-sm rounded-4">

<div class="card-body">

<h5 class="mb-4">

All Rent Records

</h5>

<div class="table-responsive">

<table
class="table table-hover align-middle"
id="rentTable"
>

<thead class="table-dark">

<tr>

<th>Rent ID</th>

<th>Resident</th>

<th>Unit</th>

<th>Due Date</th>

<th>Amount</th>

<th>Paid Date</th>

<th>Status</th>

</tr>

</thead>

<tbody>

<?php if(count($rents)>0): ?>

<?php foreach($rents as $rent): ?>

<tr>

<td>

#<?= $rent['id']; ?>

</td>

<td>

<strong>

<?= htmlspecialchars($rent['resident_name']); ?>

</strong>

<br>

<small class="text-muted">

<?= htmlspecialchars($rent['email']); ?>

</small>

<br>

<small class="text-muted">

<?= htmlspecialchars($rent['phone']); ?>

</small>

</td>

<td>

<?= htmlspecialchars($rent['unit_number']); ?>

</td>

<td>

<?= date("d M Y",strtotime($rent['due_date'])); ?>

</td>

<td>

<strong>

Rs.
<?= number_format($rent['amount'],2); ?>

</strong>

</td>

<td>

<?php

if(
!empty($rent['paid_date']) &&
$rent['paid_date']!="0000-00-00"
){

echo date(
"d M Y",
strtotime($rent['paid_date'])
);

}else{

echo "-";

}

?>

</td>

<td>

<?php

$statusClass="bg-secondary";

switch($rent['status']){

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

<?= ucfirst($rent['status']); ?>

</span>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="7" class="text-center py-5">

<i class="bi bi-cash-stack fs-1 text-secondary"></i>

<h5 class="mt-3">

No Rent Records Found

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
   RENT SEARCH
========================================================= */

document
.getElementById("searchRent")
.addEventListener("keyup",function(){

let value=this.value.toLowerCase();

let rows=document.querySelectorAll(
"#rentTable tbody tr"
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

#searchRent{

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