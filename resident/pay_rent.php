<?php
/* 
 NOTE:
 This file is a template starter for resident/pay_rent.php.
 It matches the workflow already built in your project.

 Replace/extend with your existing sidebar/topbar as needed.
*/

session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') {
    header("Location: ../login.php");
    exit;
}

$resident_id = (int)$_SESSION['user_id'];

$rent_id = filter_input(INPUT_GET,'rent_id',FILTER_VALIDATE_INT);

if(!$rent_id){
    header("Location: rents.php");
    exit;
}

$stmt=$conn->prepare("
SELECT r.*,u.unit_number
FROM rents r
JOIN units u ON u.id=r.unit_id
WHERE r.id=? AND r.resident_id=?
LIMIT 1
");

$stmt->bind_param("ii",$rent_id,$resident_id);
$stmt->execute();
$result=$stmt->get_result();

if($result->num_rows!==1){
    header("Location: rents.php");
    exit;
}

$rent=$result->fetch_assoc();

if($rent['status']!='pending'){
    header("Location: rents.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Pay Rent</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

<div class="card shadow">

<div class="card-header text-white"
     style="background:#4F6259;">
<h3 class="mb-0">Monthly Rent Payment</h3>
</div>

<div class="card-body">

<table class="table">
<tr><th>Unit</th><td><?=htmlspecialchars($rent['unit_number'])?></td></tr>
<tr><th>Billing Month</th><td><?php
if (!empty($rent['billing_month']) && $rent['billing_month'] != '0000-00-00') {
    echo date('F Y', strtotime($rent['billing_month']));
} else {
    echo date('F Y', strtotime($rent['due_date']));
}
?></td></tr>
<tr><th>Due Date</th><td><?=date('d M Y',strtotime($rent['due_date']))?></td></tr>
<tr><th>Amount</th><td>Rs. <?=number_format($rent['amount'],2)?></td></tr>
</table>

<form id="paymentForm" method="POST">

<input type="hidden" name="rent_id" value="<?= $rent['id'] ?>">


<div class="mb-4">

    <label class="form-label fw-bold">
        Payment Method
    </label>

    <div class="form-check mb-3">

        <input class="form-check-input"
               type="radio"
               name="payment_method"
               value="online"
               checked>

        <label class="form-check-label fw-bold">

            <i class="bi bi-credit-card text-success"></i>

            Online Payment

        </label>

        <small class="text-muted d-block ms-4">
            Your payment will be confirmed immediately after payment.
        </small>

    </div>

    <div class="form-check">

        <input class="form-check-input"
               type="radio"
               name="payment_method"
               value="cash">

        <label class="form-check-label fw-bold">

            <i class="bi bi-cash text-warning"></i>

            Cash Payment

        </label>

        <small class="text-muted d-block ms-4">
            Your payment request will be sent to the administrator for approval.
        </small>

    </div>

</div>


<div class="alert alert-warning mt-3" id="cashNotice">
    <i class="bi bi-exclamation-triangle-fill"></i>

    <strong>Cash Payment Notice</strong>

    <br>

    Cash payments require administrator approval.

    Your payment will remain pending until it is approved.

</div>

<button
    class="btn text-white px-4"
    style="background:#4F6259;">

    <i class="bi bi-credit-card"></i>
    Proceed to Payment

</button>

<a href="rent.php" class="btn btn-outline-secondary px-4">

    <i class="bi bi-arrow-left"></i>

    Back

</a>

</form>

</div>

</div>

</div>

<script>
document.getElementById("paymentForm").addEventListener("submit", function(e){

    const method =
    document.querySelector(
        'input[name="payment_method"]:checked'
    ).value;

    if(method==="online"){

        e.preventDefault();

        const rentId =
        document.querySelector(
            'input[name="rent_id"]'
        ).value;

        window.location.href =
        "card_payment.php?type=rent&id="+rentId;

    }else{

        this.action =
        "process_rent_payment.php";

    }

});

</script>



</body>
</html>
