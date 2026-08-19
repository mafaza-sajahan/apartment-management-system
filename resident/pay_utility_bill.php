<?php
session_start();

require '../db.php';

date_default_timezone_set('Asia/Colombo');

/* =========================================================
   RESIDENT AUTHENTICATION
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'resident'
) {
    header('Location: ../login.php');
    exit;
}

$resident_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET BILL ID
========================================================= */

$bill_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$bill_id || $bill_id < 1) {

    header(
        'Location: bills.php?error=invalid_bill'
    );

    exit;
}


/* =========================================================
   LOAD UTILITY BILL
========================================================= */

$stmt = $conn->prepare(

"SELECT

utility_bills.*,
units.unit_number

FROM utility_bills

INNER JOIN units
ON units.id = utility_bills.unit_id

WHERE
utility_bills.id = ?
AND utility_bills.resident_id = ?

LIMIT 1"

);

if (!$stmt) {
    die('Unable to load utility bill.');
}

$stmt->bind_param(
    "ii",
    $bill_id,
    $resident_id
);

$stmt->execute();

$result =
$stmt->get_result();

if ($result->num_rows !== 1) {

    header(
        'Location: bills.php?error=bill_not_found'
    );

    exit;
}

$bill =
$result->fetch_assoc();

$stmt->close();


/* =========================================================
   ONLY PENDING BILLS CAN BE PAID
========================================================= */

if ($bill['status'] !== 'pending') {

    header(
        'Location: bills.php?error=already_paid'
    );

    exit;
}


/* =========================================================
   CHECK EXISTING PAYMENT
========================================================= */

$stmtPayment = $conn->prepare(

"SELECT
id,
status,
payment_method,
transaction_reference

FROM payments

WHERE utility_bill_id = ?

ORDER BY id DESC

LIMIT 1"

);

$stmtPayment->bind_param(
    "i",
    $bill_id
);

$stmtPayment->execute();

$paymentResult =
$stmtPayment->get_result();

$existingPayment = null;

if ($paymentResult->num_rows === 1) {

    $existingPayment =
    $paymentResult->fetch_assoc();
}

$stmtPayment->close();


/* =========================================================
   RESIDENT DETAILS
========================================================= */

$residentName =
$_SESSION['name'];

$initial =
strtoupper(
substr(
$residentName,
0,
1
)
);

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
Pay Utility Bill
</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
rel="stylesheet"
>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
rel="stylesheet"
>

<style>

body{
    background:#F5F3EF;
}

.payment-card{

    max-width:700px;

    margin:40px auto;

    background:#fff;

    border-radius:16px;

    box-shadow:0 10px 25px rgba(0,0,0,.08);

    overflow:hidden;
}

.card-header{

    background:#102F30;

    color:#fff;

    padding:25px;
}

.card-body{

    padding:30px;
}

.info-row{

    display:flex;

    justify-content:space-between;

    padding:12px 0;

    border-bottom:1px solid #eee;
}

.info-row strong{

    color:#102F30;
}

.pay-btn{

    width:100%;

    margin-top:25px;

    background:#102F30;

    color:#fff;

    border:none;

    border-radius:10px;

    height:48px;

    font-weight:700;
}

.pay-btn:hover{

    background:#184344;
}

</style>

</head>

<body>

<?php require 'sidebar.php'; ?>

<div class="main-content">

<div class="payment-card">

<div class="card-header">

<h3>

<?php
echo ucfirst($bill['type']);
?>

Bill Payment

</h3>

</div>

<div class="card-body">

<div class="info-row">

<span>Unit</span>

<strong>

<?php
echo htmlspecialchars(
$bill['unit_number']
);
?>

</strong>

</div>

<div class="info-row">

<span>Bill Type</span>

<strong>

<?php
echo ucfirst($bill['type']);
?>

</strong>

</div>

<div class="info-row">

<span>Billing Month</span>

<strong>

<?php
echo htmlspecialchars(
$bill['month']
);
?>

</strong>

</div>

<div class="info-row">

<span>Amount</span>

<strong>

Rs.

<?php
echo number_format(
$bill['amount'],
2
);
?>

</strong>

</div>

<?php if($existingPayment): ?>

<div class="alert alert-warning mt-4">

Payment already exists.

Status:

<strong>

<?php
echo htmlspecialchars(
$existingPayment['status']
);
?>

</strong>

</div>

<?php else: ?>

<form
id="paymentForm"
method="POST"
action="process_utility_payment.php"
>


<input
type="hidden"
name="bill_id"
value="<?php echo (int)$bill['id']; ?>"
>

<input
type="hidden"
id="payment_method"
name="payment_method"
value="online"
>

<div class="mt-4">

<label class="form-label">

Payment Method

</label>

<div class="mt-4">

<label class="form-label fw-bold">

Payment Method

</label>

<div class="form-check mt-2">

<input
class="form-check-input"
type="radio"
name="paymentOption"
value="online"
checked
>

<label class="form-check-label">

Online Card Payment

</label>

</div>

<div class="form-check">

<input
class="form-check-input"
type="radio"
name="paymentOption"
value="cash"
>

<label class="form-check-label">

Cash Payment

</label>

</div>

</div>

</div>

<button
type="submit"
class="pay-btn"
>

<i class="bi bi-credit-card"></i>

Pay Utility Bill

</button>

</form>

<?php endif; ?>

</div>

</div>

</div>
<script>

document
.getElementById("paymentForm")
.addEventListener("submit",function(e){

let option=document.querySelector(
'input[name="paymentOption"]:checked'
).value;

if(option==="online"){

this.action=
"card_payment.php?type=utility&id=<?php echo (int)$bill['id']; ?>";

document.getElementById("payment_method").value="online";

}else{

this.action="process_utility_payment.php";

document.getElementById("payment_method").value="cash";

}

});

</script>

</body>

</html>