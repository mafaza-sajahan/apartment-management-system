<?php
session_start();
require '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];




/* =========================================================
   GET UTILITY BILLS
========================================================= */$bills = $conn->query("

SELECT

utility_bills.*,

units.unit_number,

p.status AS payment_status,

p.payment_method,

p.id AS payment_id

FROM utility_bills

LEFT JOIN units
ON utility_bills.unit_id = units.id

LEFT JOIN (

SELECT *

FROM payments

WHERE id IN (

SELECT MAX(id)

FROM payments

GROUP BY utility_bill_id

)

) p

ON p.utility_bill_id = utility_bills.id

WHERE utility_bills.resident_id = $user_id

ORDER BY utility_bills.created_at DESC

");


/* =========================================================
   GET PAID BILLS COUNT
========================================================= */

$paid_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM utility_bills
    WHERE resident_id = $user_id
    AND status = 'paid'
");

$paid = $paid_result->fetch_assoc()['total'];


/* =========================================================
   GET PENDING BILLS COUNT
========================================================= */

$pending_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM utility_bills
    WHERE resident_id = $user_id
    AND status = 'pending'
");

$pending = $pending_result->fetch_assoc()['total'];


/* =========================================================
   GET TOTAL BILL AMOUNT
========================================================= */

$total_amount_result = $conn->query("
    SELECT COALESCE(SUM(amount), 0) AS total
    FROM utility_bills
    WHERE resident_id = $user_id
");

$total_amount = $total_amount_result->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Bills - Apartment Hub</title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
        rel="stylesheet">


    <style>

        /* =====================================================
           PAGE
        ===================================================== */

        .bills-page {
            padding: 30px;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h2 {
            color: #0E1B48;
            font-size: 28px;
            font-weight: 750;
            margin-bottom: 5px;
        }

        .page-heading p {
            color: #5f6f78;
            font-size: 13px;
            margin: 0;
        }


        /* =====================================================
           STAT CARDS
        ===================================================== */

        .bill-stat-card {
            background: #4F6259;

            border-radius: 18px;

            padding: 22px;

            min-height: 145px;

            display: flex;

            align-items: center;

            gap: 17px;

            box-shadow:
                0 8px 20px rgba(14, 27, 72, 0.10);

            transition:
                transform 0.25s ease,
                box-shadow 0.25s ease;
        }

        .bill-stat-card:hover {
            transform: translateY(-4px);

            box-shadow:
                0 14px 28px rgba(14, 27, 72, 0.16);
        }


        /* ICON */

        .bill-stat-icon {
            width: 55px;

            height: 55px;

            background: #F7F5F0;

            border-radius: 15px;

            display: flex;

            align-items: center;

            justify-content: center;

            flex-shrink: 0;

            font-size: 23px;

            color: #4F6259;
        }


        /* LABEL */

        .bill-stat-label {
            color: #D9E0DA;

            font-size: 11px;

            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: 0.8px;

            margin-bottom: 6px;
        }


        /* VALUE */

        .bill-stat-value {
            color: #ffffff;

            font-size: 24px;

            font-weight: 750;

            line-height: 1.2;
        }


        /* =====================================================
           BILLS HISTORY CARD
        ===================================================== */

        .bills-history-card {
            background: #ffffff;

            border: none;

            border-radius: 18px;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.08);

            overflow: hidden;
        }

        .bills-history-body {
            padding: 25px;
        }


        /* =====================================================
           CARD HEADER
        ===================================================== */

        .bills-header {
            display: flex;

            align-items: center;

            gap: 12px;

            margin-bottom: 22px;
        }

        .bills-header-icon {
            width: 42px;

            height: 42px;

            border-radius: 12px;

            background: #E6DED3;

            display: flex;

            align-items: center;

            justify-content: center;

            color: #4F6259;

            font-size: 18px;
        }

        .bills-header h6 {
            color: #0E1B48;

            font-weight: 750;

            margin: 0;

            font-size: 16px;
        }

        .bills-header small {
            color: #839098;

            font-size: 11px;
        }


        /* =====================================================
           TABLE
        ===================================================== */

        .bills-table {
            margin: 0;

            font-size: 13px;

            vertical-align: middle;
        }

        .bills-table thead th {
            background: #4F6259 !important;

            color: #ffffff !important;

            border: none;

            padding: 14px 15px;

            font-size: 11px;

            text-transform: uppercase;

            letter-spacing: 0.5px;
        }

        .bills-table thead th:first-child {
            border-radius: 10px 0 0 10px;
        }

        .bills-table thead th:last-child {
            border-radius: 0 10px 10px 0;
        }

        .bills-table tbody td {
            padding: 16px 15px;

            color: #394850;

            border-bottom:
                1px solid #edf0ee;
        }

        .bills-table tbody tr:hover td {
            background: #F7F5F0;
        }


        /* =====================================================
           UNIT BADGE
        ===================================================== */

        .unit-badge {
            display: inline-flex;

            align-items: center;

            gap: 5px;

            background: #E6DED3;

            color: #4F6259;

            border-radius: 20px;

            padding: 6px 11px;

            font-size: 11px;

            font-weight: 650;
        }


        /* =====================================================
           BILL TYPE BADGES
        ===================================================== */

        .type-badge {
            display: inline-flex;

            align-items: center;

            gap: 6px;

            padding: 6px 11px;

            border-radius: 20px;

            font-size: 11px;

            font-weight: 650;
        }


        /* WATER */

        .type-water {
            background: #DCE6DE;

            color: #3F594A;
        }


        /* ELECTRICITY */

        .type-electricity {
            background: #E6DED3;

            color: #75604D;
        }


        /* =====================================================
           STATUS BADGES
        ===================================================== */

        .status-badge {
            display: inline-flex;

            align-items: center;

            gap: 5px;

            padding: 6px 11px;

            border-radius: 20px;

            font-size: 11px;

            font-weight: 650;
        }


        /* PAID */

        .status-paid {
            background: #DCE6DE;

            color: #3F594A;
        }


        /* PENDING */

        .status-pending {
            background: #E6DED3;

            color: #75604D;
        }


        /* =====================================================
           EMPTY STATE
        ===================================================== */

        .empty-state {
            text-align: center;

            padding: 50px 20px;

            color: #87939A;
        }

        .empty-state i {
            display: block;

            font-size: 35px;

            color: #B7C2BA;

            margin-bottom: 10px;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 768px) {

            .bills-page {
                padding: 18px;
            }

            .page-heading h2 {
                font-size: 23px;
            }

            .bill-stat-card {
                min-height: 120px;
            }

        }

    </style>

</head>


<body>


<?php include 'sidebar.php'; ?>


<div class="main-content">


    <!-- =====================================================
         TOPBAR
    ====================================================== -->

    <div class="topbar">

        <h5>

            <i class="bi bi-lightning-charge me-2"></i>

            My Utility Bills

        </h5>


        <div class="admin-info">


            <div style="text-align:right;">

                <div style="
                    font-size:13px;
                    font-weight:650;
                    color:#0E1B48;
                ">

                    <?php
                    echo htmlspecialchars(
                        $_SESSION['name']
                    );
                    ?>

                </div>


                <div style="
                    font-size:11px;
                    color:#87A7D0;
                ">

                    Resident

                </div>

            </div>


            <div class="admin-avatar">

                <?php

                echo strtoupper(
                    substr(
                        $_SESSION['name'],
                        0,
                        1
                    )
                );

                ?>

            </div>

        </div>

    </div>



    <!-- =====================================================
         PAGE CONTENT
    ====================================================== -->

    <div class="bills-page">


        <!-- PAGE TITLE -->

        <div class="page-heading">

            <h2>My Utility Bills</h2>

            <p>
                View and track your apartment water
                and electricity billing records.
            </p>

        </div>



        <!-- =================================================
             STAT CARDS
        ================================================== -->

        <div class="row g-3 mb-4">


            <!-- PAID BILLS -->

            <div class="col-lg-4 col-md-6">

                <div class="bill-stat-card">

                    <div class="bill-stat-icon">

                        <i class="bi bi-check-circle"></i>

                    </div>


                    <div>

                        <div class="bill-stat-label">

                            Paid Bills

                        </div>


                        <div class="bill-stat-value">

                            <?php echo $paid; ?>

                            bills

                        </div>

                    </div>

                </div>

            </div>



            <!-- PENDING BILLS -->

            <div class="col-lg-4 col-md-6">

                <div class="bill-stat-card">

                    <div class="bill-stat-icon">

                        <i class="bi bi-hourglass-split"></i>

                    </div>


                    <div>

                        <div class="bill-stat-label">

                            Pending Bills

                        </div>


                        <div class="bill-stat-value">

                            <?php echo $pending; ?>

                            bills

                        </div>

                    </div>

                </div>

            </div>



            <!-- TOTAL AMOUNT -->

            <div class="col-lg-4 col-md-6">

                <div class="bill-stat-card">

                    <div class="bill-stat-icon">

                        <i class="bi bi-receipt"></i>

                    </div>


                    <div>

                        <div class="bill-stat-label">

                            Total Bill Amount

                        </div>


                        <div class="bill-stat-value">

                            Rs.

                            <?php
                            echo number_format(
                                $total_amount ?? 0
                            );
                            ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>



        <!-- =================================================
             BILLS HISTORY
        ================================================== -->

        <div class="bills-history-card">

            <div class="bills-history-body">


                <!-- HEADER -->

                <div class="bills-header">


                    <div class="bills-header-icon">

                        <i class="bi bi-lightning-charge"></i>

                    </div>


                    <div>

                        <h6>My Utility Bills</h6>

                        <small>
                            Water and electricity
                            billing history
                        </small>

                    </div>

                </div>



                <!-- TABLE -->

                <div class="table-responsive">


                    <table class="table bills-table">


                        <thead>

<tr>

<th>Unit</th>

<th>Type</th>

<th>Amount</th>

<th>Month</th>

<th>Status</th>

<th>Action</th>

</tr>

</thead>


                    
<tbody>

<?php if($bills && $bills->num_rows>0): ?>

<?php while($bill=$bills->fetch_assoc()): ?>

<tr>

<!-- UNIT -->

<td>

<span class="unit-badge">

<i class="bi bi-door-open"></i>

Unit <?= htmlspecialchars($bill['unit_number']); ?>

</span>

</td>

<!-- TYPE -->

<td>

<?php if(strtolower($bill['type'])=="water"): ?>

<span class="type-badge type-water">

<i class="bi bi-droplet-fill"></i>

Water

</span>

<?php else: ?>

<span class="type-badge type-electricity">

<i class="bi bi-lightning-charge-fill"></i>

Electricity

</span>

<?php endif; ?>

</td>

<!-- AMOUNT -->

<td>

<strong style="color:#0E1B48;">

Rs. <?= number_format($bill['amount'],2); ?>

</strong>

</td>

<!-- MONTH -->

<td>

<?= htmlspecialchars($bill['month']); ?>

</td>

<!-- STATUS -->

<td>

<?php

if($bill['status']=="paid"){

?>

<span class="status-badge status-paid">

<i class="bi bi-check-circle"></i>

Paid

</span>

<?php

}elseif(
isset($bill['payment_status']) &&
$bill['payment_status']=="awaiting_cash_confirmation"
){

?>

<span class="badge bg-warning text-dark">

<i class="bi bi-hourglass-split"></i>

Waiting for Admin

</span>

<?php

}else{

?>

<span class="status-badge status-pending">

<i class="bi bi-clock-history"></i>

Pending

</span>

<?php

}

?>

</td>


<!-- ACTION -->

<td>

<?php

if($bill['status']=="paid"){

?>

<a
href="utility_receipt.php?bill_id=<?= $bill['id']; ?>"
class="btn btn-sm btn-outline-success"
>

<i class="bi bi-receipt"></i>

Receipt

</a>

<?php

}elseif(
isset($bill['payment_status']) &&
$bill['payment_status']=="awaiting_cash_confirmation"
){

?>

<button
class="btn btn-sm btn-warning"
disabled
>

<i class="bi bi-hourglass-split"></i>

Waiting

</button>

<?php

}else{

?>

<a
href="pay_utility_bill.php?id=<?= $bill['id']; ?>"
class="btn btn-sm btn-success"
>

<i class="bi bi-credit-card"></i>

Pay Bill

</a>

<?php

}

?>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>

<td colspan="6">

<div class="empty-state">

<i class="bi bi-lightning-charge"></i>

No utility bills found.

</div>

</td>

</tr>

<?php endif; ?>

</tbody>


                        

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>




</body>

</html>