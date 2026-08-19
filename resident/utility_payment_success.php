<?php
session_start();

require '../db.php';

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'resident'
) {
    header('Location: ../login.php');
    exit;
}

$payment_id = filter_input(
    INPUT_GET,
    'payment_id',
    FILTER_VALIDATE_INT
);

if (!$payment_id) {

    header('Location: utilities.php');

    exit;
}

$resident_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare(

"SELECT

p.id,
p.amount,
p.payment_method,
p.transaction_reference,
p.paid_at,

u.type,
u.month,
un.unit_number,

r.receipt_number

FROM payments p

INNER JOIN utility_bills u
ON u.id = p.utility_bill_id

INNER JOIN units un
ON un.id = u.unit_id

LEFT JOIN receipts r
ON r.payment_id = p.id

WHERE
p.id = ?
AND p.resident_id = ?

LIMIT 1"

);

$stmt->bind_param(
    "ii",
    $payment_id,
    $resident_id
);

$stmt->execute();

$result =
$stmt->get_result();

if ($result->num_rows !== 1) {

    header('Location: utilities.php');

    exit;
}

$data =
$result->fetch_assoc();

$stmt->close();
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
Utility Payment Successful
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

.success-card{

    max-width:720px;

    margin:45px auto;

    background:#fff;

    border-radius:18px;

    padding:35px;

    box-shadow:0 12px 28px rgba(0,0,0,.08);

    text-align:center;
}

.success-icon{

    font-size:70px;

    color:#198754;
}

.info-table{

    margin-top:25px;
}

.info-table td{

    padding:10px;
}

.action-btns{

    margin-top:30px;
}

</style>

</head>

<body>

<div class="success-card">

<div class="success-icon">

<i class="bi bi-check-circle-fill"></i>

</div>

<h2 class="mt-3">

Payment Successful

</h2>

<p class="text-muted">

Your utility bill payment has been completed successfully.

</p>

<table class="table table-bordered info-table">

<tr>
<th>Bill Type</th>
<td><?php echo ucfirst($data['type']); ?></td>
</tr>

<tr>
<th>Unit</th>
<td><?php echo htmlspecialchars($data['unit_number']); ?></td>
</tr>

<tr>
<th>Billing Month</th>
<td><?php echo htmlspecialchars($data['month']); ?></td>
</tr>

<tr>
<th>Amount Paid</th>
<td>
Rs.
<?php echo number_format($data['amount'],2); ?>
</td>
</tr>

<tr>
<th>Payment Method</th>
<td>
<?php echo ucfirst($data['payment_method']); ?>
</td>
</tr>

<tr>
<th>Transaction Reference</th>
<td>
<?php echo htmlspecialchars($data['transaction_reference']); ?>
</td>
</tr>

<tr>
<th>Receipt Number</th>
<td>
<?php echo htmlspecialchars($data['receipt_number']); ?>
</td>
</tr>

<tr>
<th>Paid Date</th>
<td>
<?php
echo date(
'd M Y h:i A',
strtotime($data['paid_at'])
);
?>
</td>
</tr>

</table>

<div class="action-btns">

<a
href="utility_receipt.php?payment_id=<?php echo $payment_id; ?>"
class="btn btn-success"
>

<i class="bi bi-download"></i>

Download Receipt

</a>

<a
href="utilities.php"
class="btn btn-secondary"
>

<i class="bi bi-arrow-left"></i>

Back to Utilities

</a>

</div>

</div>

</body>

</html>