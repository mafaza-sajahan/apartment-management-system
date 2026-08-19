<?php
session_start();

require '../db.php';

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'resident'
) {
    header('Location: ../login.php');
    exit;
}

$resident_id = (int)$_SESSION['user_id'];

$payment_id = filter_input(
    INPUT_GET,
    'payment_id',
    FILTER_VALIDATE_INT
);

if (!$payment_id) {

    header('Location: bills.php');

    exit;
}

$stmt = $conn->prepare(

"SELECT

p.amount,
p.payment_method,
p.transaction_reference,
p.paid_at,

r.receipt_number,

u.type,
u.month,

un.unit_number,

us.name

FROM payments p

INNER JOIN receipts r
ON r.payment_id = p.id

INNER JOIN utility_bills u
ON u.id = p.utility_bill_id

INNER JOIN units un
ON un.id = u.unit_id

INNER JOIN users us
ON us.id = p.resident_id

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

    header('Location: bills.php');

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
Utility Payment Receipt
</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
rel="stylesheet"
>

<style>

body{
    background:#F5F3EF;
}

.receipt-card{

    max-width:800px;

    margin:40px auto;

    background:#ffffff;

    padding:35px;

    border-radius:16px;

    box-shadow:0 10px 28px rgba(0,0,0,.08);
}

.receipt-title{

    text-align:center;

    color:#102F30;

    margin-bottom:30px;
}

.table td,
.table th{

    padding:12px;
}

.footer{

    margin-top:35px;

    text-align:center;

    color:#666;

    font-size:13px;
}

@media print{

.no-print{

display:none;

}

body{

background:#fff;

}

.receipt-card{

box-shadow:none;

margin:0;

max-width:100%;

}

}

</style>

</head>

<body>

<div class="receipt-card">

<div class="receipt-title">

<h2>Apartment Hub</h2>

<h5>Utility Payment Receipt</h5>

</div>

<table class="table table-bordered">

<tr>
<th>Receipt Number</th>
<td><?php echo htmlspecialchars($data['receipt_number']); ?></td>
</tr>

<tr>
<th>Resident</th>
<td><?php echo htmlspecialchars($data['name']); ?></td>
</tr>

<tr>
<th>Unit</th>
<td><?php echo htmlspecialchars($data['unit_number']); ?></td>
</tr>

<tr>
<th>Bill Type</th>
<td><?php echo ucfirst($data['type']); ?></td>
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
<th>Payment Date</th>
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

<div class="text-center mt-4 no-print">

<button
onclick="window.print()"
class="btn btn-success"
>

Print Receipt

</button>

<a
href="bills.php"
class="btn btn-secondary"
>

Back

</a>

</div>

<div class="footer">

Thank you for your payment.<br>

Apartment Hub Management System

</div>

</div>

</body>

</html>         