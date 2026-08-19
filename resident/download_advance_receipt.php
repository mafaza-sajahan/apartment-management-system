<?php
session_start();
require '../db.php';

require '../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

date_default_timezone_set('Asia/Colombo');

/* ==========================================
   RESIDENT AUTHENTICATION
========================================== */

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'resident'
) {
    header("Location: ../login.php");
    exit;
}

$resident_id = (int)$_SESSION['user_id'];

/* ==========================================
   GET PAYMENT ID
========================================== */

$receipt_id = filter_input(
    INPUT_GET,
    'receipt_id',
    FILTER_VALIDATE_INT
);

if (!$receipt_id) {
    header("Location: my_bookings.php");
    exit;

}

/* ==========================================
   GET RECEIPT DETAILS
========================================== */

$stmt = $conn->prepare("
SELECT

    p.id AS payment_id,
    p.amount,
    p.payment_method,
    p.transaction_reference,
    p.paid_at,

    r.receipt_number,
    r.issued_at,

    b.preferred_start_date,
    b.duration_months,
    b.advance_amount,

    u.unit_number,

    usr.name,
    usr.email,
    usr.phone

FROM receipts r

INNER JOIN payments p
ON p.id = r.payment_id

INNER JOIN bookings b
ON b.id = p.booking_id

INNER JOIN units u
ON u.id = b.unit_id

INNER JOIN users usr
ON usr.id = p.resident_id

WHERE

r.id = ?
AND p.resident_id = ?
AND p.payment_type='advance'
AND p.status='confirmed'

LIMIT 1
");

$stmt->bind_param(
    "ii",
    $receipt_id,
    $resident_id
);

$stmt->execute();

$result = $stmt->get_result();

if($result->num_rows!=1){

    header("Location:rents.php");
    exit;

}

$data=$result->fetch_assoc();

$stmt->close();

/* ==========================================
   SAFE OUTPUT
========================================== */

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$paymentMethod =
ucfirst(
    str_replace(
        "_",
        " ",
        $data['payment_method']
    )
);
?>


<?php

if (isset($_GET['download'])) {

    ob_start();


}
?>


<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>

Advance Receipt
-
<?=e($data['receipt_number'])?>

</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
rel="stylesheet">

<link
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
rel="stylesheet">

<link
href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
rel="stylesheet">

<style>

:root{

--peacock:#102F30;
--peacock-soft:#183F40;

--sage:#627460;
--sage-soft:#EEF3ED;

--latte-soft:#F3EFE9;
--latte-light:#EAE4DB;

--border:#DDD7CE;

--text:#253532;
--text-light:#8A918C;

}

*{
box-sizing:border-box;
}

body{

margin:0;
padding:30px 15px;

background:#F5F3EF;

font-family:'Inter',sans-serif;

color:var(--text);

}

.page-actions{

max-width:850px;

margin:auto auto 20px;

display:flex;

justify-content:space-between;

flex-wrap:wrap;

gap:10px;

}

.action-btn{

padding:11px 18px;

border:none;

border-radius:10px;

font-weight:700;

text-decoration:none;

display:flex;

align-items:center;

gap:8px;

cursor:pointer;

}

.back-btn{

background:white;

border:1px solid var(--border);

color:#555;

}

.print-btn{

background:var(--peacock);

color:white;

}

.receipt{

max-width:850px;

margin:auto;

background:white;

border-radius:18px;

overflow:hidden;

border:1px solid var(--border);

box-shadow:

0 12px 35px rgba(0,0,0,.08);

}

.receipt-header{

padding:28px;

display:flex;

justify-content:space-between;

background:

linear-gradient(
135deg,
var(--peacock),
var(--peacock-soft)
);

color:white;

}

.brand h1{

margin:0;

font-size:28px;

font-weight:800;

}

.brand p{

margin-top:6px;

font-size:13px;

opacity:.8;

}

.receipt-title{

text-align:right;

}

.receipt-title span{

font-size:12px;

opacity:.8;

display:block;

}

.receipt-title strong{

font-size:18px;

display:block;

margin-top:5px;

}

.receipt-body{

padding:28px;

}

.status-box{

display:flex;

justify-content:space-between;

align-items:center;

background:var(--sage-soft);

padding:18px;

border-radius:12px;

margin-bottom:25px;

}

.status-left{

display:flex;

align-items:center;

gap:12px;

}

.status-icon{

width:48px;
height:48px;

background:var(--sage);

border-radius:50%;

display:flex;

align-items:center;

justify-content:center;

color:white;

font-size:20px;

}

.amount{

font-size:30px;

font-weight:800;

color:var(--peacock);

}

.section{

margin-top:25px;

}

.section-title{

font-size:12px;

font-weight:700;

color:var(--text-light);

margin-bottom:12px;

text-transform:uppercase;

}

.info-grid{

display:grid;

grid-template-columns:repeat(2,1fr);

gap:12px;

}

.info-item{

background:var(--latte-soft);

padding:14px;

border-radius:10px;

border:1px solid var(--latte-light);

}

.info-item span{

display:block;

font-size:12px;

color:var(--text-light);

}

.info-item strong{

display:block;

margin-top:5px;

font-size:15px;

color:var(--peacock);

}

.receipt-footer{

margin-top:30px;

padding-top:20px;

border-top:1px dashed var(--border);

text-align:center;

color:var(--text-light);

font-size:13px;

}

@media(max-width:700px){

.info-grid{

grid-template-columns:1fr;

}

.receipt-header{

flex-direction:column;

gap:20px;

}

.receipt-title{

text-align:left;

}

.page-actions{

flex-direction:column;

}

.action-btn{

width:100%;
justify-content:center;

}

}

@page{
    size:A4;
    margin:10mm;
}

@media print{

/* Hide buttons */
.page-actions{
    display:none;
}

/* Keep page background */
body{
    background:#F5F3EF !important;
    padding:20px;
    margin:0;
}

/* Keep receipt design */
.receipt{
    max-width:850px;
    margin:auto;
    border:1px solid #DDD7CE;
    border-radius:18px;
    box-shadow:0 12px 35px rgba(0,0,0,.08);
    overflow:hidden;
}

/* Keep colours when printing */
.receipt-header,
.status-box,
.info-item{
    -webkit-print-color-adjust:exact;
    print-color-adjust:exact;
}

/* Prevent sections from splitting */
.section{
    page-break-inside:avoid;
}

.info-grid{
    page-break-inside:avoid;
}

}

</style>

</head>

<body>

<div class="page-actions">

<a
href="bookings.php"
class="action-btn back-btn">

<i class="bi bi-arrow-left"></i>

Back to booking

</a>



<a
href="download_advance_receipt.php?receipt_id=<?= $receipt_id ?>&download=1"
class="action-btn print-btn">

<i class="bi bi-download"></i>

Download PDF

</a>

</div>

<div class="receipt">

<!-- RECEIPT HEADER -->

<div class="receipt-header">

    <div class="brand">

        <h1>Apartment Hub</h1>

        <p>Official Monthly Rent Receipt</p>

    </div>

    <div class="receipt-title">

        <span>Receipt Number</span>

        <strong><?=e($data['receipt_number'])?></strong>

    </div>

</div>


<div class="receipt-body">


    <!-- PAYMENT STATUS -->

    <div class="status-box">

        <div class="status-left">

            <div class="status-icon">

                <i class="bi bi-check-lg"></i>

            </div>

            <div>

                <h5 class="mb-1">

                    Payment Confirmed

                </h5>

                <small>

                    Paid on

                    <?=date(
                        "d M Y h:i A",
                        strtotime($data['paid_at'])
                    )?>

                </small>

            </div>

        </div>

        <div class="amount">

            Rs.

            <?=number_format($data['amount'],2)?>

        </div>

    </div>


    <!-- RESIDENT DETAILS -->

    <div class="section">

        <div class="section-title">

            Resident Details

        </div>

        <div class="info-grid">

            <div class="info-item">

                <span>Name</span>

                <strong><?=e($data['name'])?></strong>

            </div>

            <div class="info-item">

                <span>Email</span>

                <strong><?=e($data['email'])?></strong>

            </div>

            <div class="info-item">

                <span>Phone</span>

                <strong>

                    <?=!empty($data['phone'])
                        ? e($data['phone'])
                        : 'Not Available';?>

                </strong>

            </div>

            <div class="info-item">

                <span>Unit Number</span>

                <strong>

                    Unit <?=e($data['unit_number'])?>

                </strong>

            </div>

        </div>

    </div>


    <!-- RENT DETAILS -->

    <div class="section">

        <div class="section-title">

Advance Payment Details
        </div>

        <div class="info-grid">

            <div class="info-item">

                <span>Preferred Start Date</span>

                <strong>

                   <?= date("d M Y", strtotime($data['preferred_start_date'])) ?>

                </strong>

            </div>

            <div class="info-item">

                <span>Lease Duration</span>

                <strong>

                   <?= $data['duration_months'] ?> Months
                </strong>

            </div>

            <div class="info-item">

                <span>Amount Paid</span>

                <strong>

                    Rs.

                    <?=number_format(
                        $data['amount'],
                        2
                    )?>

                </strong>

            </div>

            <div class="info-item">

                <span>Receipt Issued</span>

                <strong>

                    <?=date(
                        "d M Y h:i A",
                        strtotime($data['issued_at'])
                    )?>

                </strong>

            </div>

        </div>

    </div>


    <!-- PAYMENT DETAILS -->

    <div class="section">

        <div class="section-title">

            Payment Details

        </div>

        <div class="info-grid">

            <div class="info-item">

                <span>Payment Method</span>

                <strong>

                    <?=e($paymentMethod)?>

                </strong>

            </div>

            <div class="info-item">

                <span>Transaction Reference</span>

                <strong>

                    <?=e($data['transaction_reference'])?>

                </strong>

            </div>

            <div class="info-item">

                <span>Payment ID</span>

                <strong>

                    #<?=$data['payment_id']?>

                </strong>

            </div>

            <div class="info-item">

                <span>Status</span>

                <strong class="text-success">

                    Confirmed

                </strong>

            </div>

        </div>

    </div>


    <!-- FOOTER -->

    <div class="receipt-footer">

        <p>

            This receipt was generated electronically by

            <strong>Apartment Hub</strong>.

            <br>

            Thank you for paying your monthly rent on time.

        </p>

    </div>

</div>

</div>

</body>

</html>


<?php

$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);

$dompdf->loadHtml($html);

$dompdf->setPaper('A4', 'portrait');

$dompdf->render();

$dompdf->stream(
    "Advance_Receipt_" . $data['receipt_number'] . ".pdf",
    [
        "Attachment" => true
    ]
);

exit;


?>