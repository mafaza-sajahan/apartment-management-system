<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$sql = "
SELECT
    p.id AS payment_id,
    p.amount,
    p.payment_method,
    p.status,
    p.paid_at,
    r.id AS rent_id,
    r.billing_month,
    u.name AS resident_name,
    un.unit_number
FROM payments p
JOIN rents r ON p.rent_id = r.id
JOIN users u ON p.resident_id = u.id
JOIN units un ON r.unit_id = un.id
WHERE
    p.payment_type='rent'
    AND p.payment_method='cash'
    AND p.status='awaiting_cash_confirmation'
ORDER BY p.paid_at DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>

<title>Rent Payments</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="container mt-4">

<h3>

<i class="bi bi-cash-stack"></i>

Pending Rent Payments

</h3>


<?php if(isset($_GET['approved'])): ?>

<div class="alert alert-success">
    Cash rent payment approved successfully.
</div>

<?php endif; ?>


<?php if(isset($_GET['rejected'])): ?>

<div class="alert alert-danger">
    Cash rent payment rejected successfully.
</div>

<?php endif; ?>


<table class="table table-bordered table-hover">

<thead class="table-dark">

<tr>

<th>Resident</th>

<th>Unit</th>

<th>Month</th>

<th>Amount</th>

<th>Method</th>

<th>Status</th>

<th>Action</th>

</tr>

</thead>

<tbody>

</tbody>

</table>

</div>

</body>

</html>
