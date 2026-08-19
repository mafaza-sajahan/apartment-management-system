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


/* =========================================================
   POST ONLY
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Location: dashboard.php');

    exit;
}


/* =========================================================
   INPUT
========================================================= */

$type = trim($_POST['type'] ?? '');

$id = (int)($_POST['id'] ?? 0);

$card_number =
preg_replace(
    '/\D/',
    '',
    $_POST['card_number'] ?? ''
);

$card_name =
trim($_POST['card_name'] ?? '');

$expiry =
trim($_POST['expiry'] ?? '');

$cvv =
trim($_POST['cvv'] ?? '');


/* =========================================================
   VALIDATION
========================================================= */

$allowedTypes = [
    'advance',
    'rent',
    'utility'
];

if (
    !in_array(
        $type,
        $allowedTypes,
        true
    ) ||
    $id <= 0
) {

    die('Invalid payment request.');
}


if (
    strlen($card_number) < 16
) {

    die('Invalid card number.');
}


if (
    strlen($card_name) < 3
) {

    die('Invalid card holder name.');
}


if (
    !preg_match(
        '/^\d{2}\/\d{2}$/',
        $expiry
    )
) {

    die('Invalid expiry date.');
}


if (
    !preg_match(
        '/^\d{3,4}$/',
        $cvv
    )
) {

    die('Invalid CVV.');
}
/* =========================================================
   REDIRECT URL
========================================================= */

switch ($type) {

    case 'advance':

        $redirect =
        'process_advance_payment.php?card=1&booking_id='
        . $id;

        break;


    case 'rent':

        $redirect =
        'process_rent_payment.php?card=1&rent_id='
        . $id;

        break;


    case 'utility':

        $redirect =
        'process_utility_payment.php?card=1&bill_id='
        . $id;

        break;


    default:

        die('Invalid payment type.');
}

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
Processing Payment
</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
rel="stylesheet"
>

<style>

body{

background:#F5F5F5;

display:flex;

justify-content:center;

align-items:center;

height:100vh;

font-family:Arial,sans-serif;

}

.processing-card{

background:#fff;

padding:40px;

border-radius:16px;

text-align:center;

box-shadow:0 10px 30px rgba(0,0,0,.10);

width:420px;

}

.spinner{

width:70px;

height:70px;

margin:auto;

border:8px solid #E9ECEF;

border-top:8px solid #102F30;

border-radius:50%;

animation:spin 1s linear infinite;

}

@keyframes spin{

100%{

transform:rotate(360deg);

}

}

h3{

margin-top:25px;

color:#102F30;

font-weight:700;

}

p{

color:#666;

}

</style>

</head>

<body>

<div class="processing-card">

<div class="spinner"></div>

<h3>

Processing Payment...

</h3>

<p>

Please wait while we securely verify your card.

</p>

</div>



<form
id="redirectForm"
method="POST"

action="<?php

switch($type){

case 'advance':
echo 'process_advance_payment.php';
break;

case 'rent':
echo 'process_rent_payment.php';
break;

case 'utility':
echo 'process_utility_payment.php';
break;

}

?>"

style="display:none;"

>

<?php if($type=="advance"): ?>

<input
type="hidden"
name="booking_id"
value="<?php echo $id; ?>"
>

<?php endif; ?>


<?php if($type=="rent"): ?>

<input
type="hidden"
name="rent_id"
value="<?php echo $id; ?>"
>

<?php endif; ?>


<?php if($type=="utility"): ?>

<input
type="hidden"
name="bill_id"
value="<?php echo $id; ?>"
>

<?php endif; ?>


<input
type="hidden"
name="payment_method"
value="online"
>

</form>

<script>

setTimeout(function(){

document
.getElementById(
'redirectForm'
)
.submit();

},2000);

</script>

</body>

</html>