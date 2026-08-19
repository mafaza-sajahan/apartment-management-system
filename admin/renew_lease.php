<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: leases.php");
    exit;
}

$lease_id = (int)$_GET['id'];

$stmt = $conn->prepare("
SELECT
    l.*,
    u.unit_number,
    r.name AS resident_name
FROM leases l
INNER JOIN users r
    ON l.resident_id = r.id
INNER JOIN units u
    ON l.unit_id = u.id
WHERE l.id = ?
LIMIT 1
");

$stmt->bind_param("i",$lease_id);
$stmt->execute();

$lease = $stmt->get_result()->fetch_assoc();

if(!$lease){
    die("Lease not found.");
}
?>

<?php
if(isset($_POST['renew'])){

    $months = (int)$_POST['duration'];

    // Calculate new dates
    $newStartDate = date('Y-m-d', strtotime($lease['end_date'].' +1 day'));
    $newEndDate = date('Y-m-d', strtotime($newStartDate." +$months months -1 day"));

    $update = $conn->prepare("
        UPDATE leases
        SET
            start_date = ?,
            end_date = ?,
            duration_months = ?,
            status = 'active',
            updated_at = NOW()
        WHERE id = ?
    ");

    $update->bind_param(
        "ssii",
        $newStartDate,
        $newEndDate,
        $months,
        $lease_id
    );

    if($update->execute()){
        header("Location: leases.php?renewed=1");
        exit;
    }else{
        $error = "Failed to renew lease.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Renew Lease - Apartment Hub</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

<style>

body{
    background:#f6f7f8;
}

.main-content{
    margin-left:280px;
    padding:30px;
}

.card{
    border:none;
    border-radius:15px;
    box-shadow:0 5px 20px rgba(0,0,0,.08);
}

.card-header{
    background:#163435;
    color:white;
    font-weight:bold;
    font-size:20px;
}

.info-box{
    background:#f8f9fa;
    border-radius:10px;
    padding:15px;
    margin-bottom:20px;
}

.info-box p{
    margin-bottom:8px;
}

.btn-renew{
    background:#163435;
    color:white;
}

.btn-renew:hover{
    background:#21494b;
    color:white;
}

</style>

</head>

<body>

<?php require 'sidebar.php'; ?>

<div class="main-content">

<div class="card">

<div class="card-header">

<i class="bi bi-arrow-repeat"></i>

Renew Lease

</div>

<div class="card-body">

<?php if(isset($error)): ?>

<div class="alert alert-danger">

<?= $error ?>

</div>

<?php endif; ?>

<div class="info-box">

<p><strong>Resident:</strong>
<?= htmlspecialchars($lease['resident_name']) ?></p>

<p><strong>Unit:</strong>
<?= htmlspecialchars($lease['unit_number']) ?></p>

<p><strong>Current Start Date:</strong>
<?= date('d M Y',strtotime($lease['start_date'])) ?></p>

<p><strong>Current End Date:</strong>
<?= date('d M Y',strtotime($lease['end_date'])) ?></p>

<p><strong>Current Rent:</strong>

Rs. <?= number_format($lease['agreed_monthly_rent'],2) ?>

</p>

</div>

<form method="POST">

<div class="mb-4">

<label class="form-label">

Renew Duration

</label>

<select
name="duration"
class="form-select"
required>

<option value="3">

3 Months

</option>

<option value="6" selected>

6 Months

</option>

</select>

</div>

<div class="d-flex gap-2">

<button
type="submit"
name="renew"
class="btn btn-renew">

<i class="bi bi-check-circle"></i>

Renew Lease

</button>

<a
href="leases.php"
class="btn btn-secondary">

Cancel

</a>

</div>

</form>

</div>

</div>

</div>

</body>

</html>