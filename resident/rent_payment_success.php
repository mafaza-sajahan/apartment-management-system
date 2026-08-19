<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') {
    header("Location: ../login.php");
    exit;
}

$payment_id = filter_input(INPUT_GET,'payment_id',FILTER_VALIDATE_INT);

if(!$payment_id){
    header("Location: rents.php");
    exit;
}

$resident_id=(int)$_SESSION['user_id'];

$stmt=$conn->prepare("
SELECT
p.id,
p.amount,
p.payment_method,
p.transaction_reference,
p.paid_at,
r.receipt_number
FROM payments p
LEFT JOIN receipts r
ON r.payment_id=p.id
WHERE p.id=?
AND p.resident_id=?
LIMIT 1
");

$stmt->bind_param("ii",$payment_id,$resident_id);
$stmt->execute();

$result=$stmt->get_result();

if($result->num_rows!==1){
    header("Location: rents.php");
    exit;
}

$data=$result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Payment Successful</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

<div class="card shadow-lg border-0">

<div class="card-body text-center p-5">

<div class="text-success mb-4">
<i class="bi bi-check-circle-fill" style="font-size:70px;"></i>
</div>

<h2 class="fw-bold text-success">
Payment Successful
</h2>

<p class="text-muted">
Your monthly rent payment has been completed successfully.
</p>

<hr>

<?php if(isset($_GET['cash_request'])): ?>

<div class="alert alert-success">

    Your cash payment request has been submitted successfully.
    Please wait for admin approval.

</div>

<?php endif; ?>

<table class="table table-bordered">

<tr>
<th>Payment ID</th>
<td><?=htmlspecialchars($data['id'])?></td>
</tr>

<tr>
<th>Amount</th>
<td>Rs. <?=number_format($data['amount'],2)?></td>
</tr>

<tr>
<th>Payment Method</th>
<td><?=ucfirst($data['payment_method'])?></td>
</tr>

<tr>
<th>Transaction Reference</th>
<td><?=htmlspecialchars($data['transaction_reference'])?></td>
</tr>

<tr>
<th>Receipt Number</th>
<td><?=htmlspecialchars($data['receipt_number'])?></td>
</tr>

<tr>
<th>Paid At</th>
<td><?=date('d M Y h:i A',strtotime($data['paid_at']))?></td>
</tr>

</table>

<div class="mt-4">

<a href="download_rent_receipt.php?payment_id=<?=$data['id']?>"
class="btn btn-success">
<i class="bi bi-download"></i>
Download Receipt
</a>

<a href="rent.php"
class="btn btn-secondary">
<i class="bi bi-arrow-left"></i>
Back to My Rents
</a>

</div>

</div>

</div>

</div>

</body>
</html>
