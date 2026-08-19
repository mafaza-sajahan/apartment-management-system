<?php
session_start();
require '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET RENT HISTORY
========================================================= */
$stmt = $conn->prepare("
    SELECT
        rents.*,
        units.unit_number,
        payments.id AS payment_id

    FROM rents

    LEFT JOIN units
        ON rents.unit_id = units.id

    LEFT JOIN payments
        ON payments.rent_id = rents.id
        AND payments.payment_type = 'rent'
        AND payments.status = 'confirmed'

    WHERE rents.resident_id = ?

    ORDER BY rents.due_date DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$rents = $stmt->get_result();


$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM rents
    WHERE resident_id = ?
    AND status = 'awaiting_cash_confirmation'
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$total_waiting = $stmt->get_result()->fetch_assoc()['total'];


/* =========================================================
   GET TOTAL PAID
========================================================= */

$total_paid_result = $conn->query("
    SELECT COALESCE(SUM(amount), 0) AS total
    FROM rents
    WHERE resident_id = $user_id
    AND status = 'paid'
");

$total_paid = $total_paid_result->fetch_assoc()['total'];


/* =========================================================
   GET PENDING PAYMENTS
========================================================= */

$total_pending_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM rents
    WHERE resident_id = $user_id
    AND status = 'pending'
");

$total_pending = $total_pending_result->fetch_assoc()['total'];


/* =========================================================
   GET OVERDUE PAYMENTS
========================================================= */

$total_overdue_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM rents
    WHERE resident_id = $user_id
    AND status = 'overdue'
");

$total_overdue = $total_overdue_result->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Rent - Apartment Hub</title>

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

        .rent-page {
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

        .rent-stat-card {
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

        .rent-stat-card:hover {
            transform: translateY(-4px);

            box-shadow:
                0 14px 28px rgba(14, 27, 72, 0.16);
        }


        /* ICON */

        .rent-stat-icon {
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

        .rent-stat-label {
            color: #D9E0DA;

            font-size: 11px;

            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: 0.8px;

            margin-bottom: 6px;
        }


        /* VALUE */

        .rent-stat-value {
            color: #ffffff;

            font-size: 24px;

            font-weight: 750;

            line-height: 1.2;
        }


        /* =====================================================
           RENT HISTORY CARD
        ===================================================== */

        .history-card {
            background: #ffffff;

            border: none;

            border-radius: 18px;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.08);

            overflow: hidden;
        }

        .history-card-body {
            padding: 25px;
        }


        /* CARD HEADER */

        .history-header {
            display: flex;

            align-items: center;

            gap: 12px;

            margin-bottom: 22px;
        }

        .history-header-icon {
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

        .history-header h6 {
            color: #0E1B48;

            font-weight: 750;

            margin: 0;

            font-size: 16px;
        }

        .history-header small {
            color: #839098;

            font-size: 11px;
        }


        /* =====================================================
           TABLE
        ===================================================== */

        .rent-table {
            margin: 0;

            font-size: 13px;

            vertical-align: middle;
        }

        .rent-table thead th {
            background: #4F6259 !important;

            color: #ffffff !important;

            border: none;

            padding: 14px 15px;

            font-size: 11px;

            text-transform: uppercase;

            letter-spacing: 0.5px;
        }

        .rent-table thead th:first-child {
            border-radius: 10px 0 0 10px;
        }

        .rent-table thead th:last-child {
            border-radius: 0 10px 10px 0;
        }

        .rent-table tbody td {
            padding: 16px 15px;

            color: #394850;

            border-bottom:
                1px solid #edf0ee;
        }

        .rent-table tbody tr:hover td {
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

        .status-paid {
            background: #DCE6DE;

            color: #3F594A;
        }

        .status-pending {
            background: #E6DED3;

            color: #75604D;
        }

        .status-overdue {
            background: #E8D5D5;

            color: #7A4545;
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

            .rent-page {
                padding: 18px;
            }

            .page-heading h2 {
                font-size: 23px;
            }

            .rent-stat-card {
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
            <i class="bi bi-wallet2 me-2"></i>
            My Rent
        </h5>


        <div class="admin-info">

            <div style="text-align:right;">

                <div style="
                    font-size:13px;
                    font-weight:650;
                    color:#0E1B48;
                ">
                    <?php echo htmlspecialchars($_SESSION['name']); ?>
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
                    substr($_SESSION['name'], 0, 1)
                );
                ?>

            </div>

        </div>

    </div>



    <!-- =====================================================
         PAGE CONTENT
    ====================================================== -->

    <div class="rent-page">


    <?php if(isset($_GET['cash_request'])): ?>

<div class="alert alert-success alert-dismissible fade show">

    <i class="bi bi-check-circle-fill"></i>

    Your cash payment request has been submitted successfully.
    Please wait for admin approval.

    <button type="button"
            class="btn-close"
            data-bs-dismiss="alert"></button>

</div>

<?php endif; ?>


        <!-- PAGE TITLE -->

        <div class="page-heading">

            <h2>My Rent Payments</h2>

            <p>
                View your apartment rent payment history
                and current payment status.
            </p>

        </div>



        <!-- =================================================
             STAT CARDS
        ================================================== -->

        <div class="row g-3 mb-4">


            <!-- TOTAL PAID -->

            <div class="col-lg-4 col-md-6">

                <div class="rent-stat-card">

                    <div class="rent-stat-icon">
                        <i class="bi bi-wallet2"></i>
                    </div>

                    <div>

                        <div class="rent-stat-label">
                            Total Paid
                        </div>

                        <div class="rent-stat-value">

                            Rs.
                            <?php
                            echo number_format($total_paid ?? 0, 2);
                            ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- PENDING -->

            <div class="col-lg-4 col-md-6">

                <div class="rent-stat-card">

                    <div class="rent-stat-icon">
                        <i class="bi bi-hourglass-split"></i>
                    </div>

                    <div>

                        <div class="rent-stat-label">
                            Pending Payments
                        </div>

                        <div class="rent-stat-value">

                            <?php echo $total_pending; ?>
                            records

                        </div>

                    </div>

                </div>

            </div>



            <!-- OVERDUE -->

            <div class="col-lg-4 col-md-6">

                <div class="rent-stat-card">

                    <div class="rent-stat-icon">
                        <i class="bi bi-exclamation-circle"></i>
                    </div>

                    <div>

                        <div class="rent-stat-label">
                            Overdue Payments
                        </div>

                        <div class="rent-stat-value">

                            <?php echo $total_overdue; ?>
                            records

                        </div>

                    </div>

                </div>

            </div>

        </div>



        <!-- =================================================
             RENT HISTORY
        ================================================== -->

        <div class="history-card">

            <div class="history-card-body">


                <!-- HEADER -->

                <div class="history-header">

                    <div class="history-header-icon">
                        <i class="bi bi-receipt"></i>
                    </div>

                    <div>

                        <h6>My Rent History</h6>

                        <small>
                            Complete apartment rent
                            payment records
                        </small>

                    </div>

                </div>



                <!-- TABLE -->

                <div class="table-responsive">

                    <table class="table rent-table">

                        <thead>

                        <th>Unit</th>
                        <th>Amount</th>
                        <th>Due Date</th>
                        <th>Paid Date</th>
                        <th>Status</th>
                        <th>Action</th>


                        </thead>


                        <tbody>

                        <?php if ($rents && $rents->num_rows > 0): ?>


                            <?php while ($rent = $rents->fetch_assoc()): ?>

                                <tr>


                                    <!-- UNIT -->

                                    <td>

                                        <span class="unit-badge">

                                            <i class="bi bi-door-open"></i>

                                            Unit
                                            <?php
                                            echo htmlspecialchars(
                                                $rent['unit_number'] ?? '-'
                                            );
                                            ?>

                                        </span>

                                    </td>



                                    <!-- AMOUNT -->

                                    <td>

                                        <strong style="color:#0E1B48;">

                                        
                                            Rs.
<?= number_format($rent['amount'], 2); ?>

                                        </strong>

                                    </td>



                                    <!-- DUE DATE -->

                                    <td>

                                        <?php
                                        echo date(
                                            'd M Y',
                                            strtotime($rent['due_date'])
                                        );
                                        ?>

                                    </td>



                                    <!-- PAID DATE -->

                                    <td>

                                        <?php

                                        if (!empty($rent['paid_date'])) {

                                            echo date(
                                                'd M Y',
                                                strtotime($rent['paid_date'])
                                            );

                                        } else {

                                            echo '-';

                                        }

                                        ?>

                                    </td>



                            
<!-- STATUS -->

<td>



<?php if($rent['status']=='paid'){ ?>

    <span class="status-badge status-paid">
        <i class="bi bi-check-circle"></i>
        Paid
    </span>

<?php } elseif($rent['status']=='awaiting_cash_confirmation'){ ?>

    <span class="status-badge bg-warning text-dark">
        <i class="bi bi-hourglass-split"></i>
        Waiting for Cash Approval
    </span>

<?php } elseif($rent['status']=='overdue'){ ?>

    <span class="status-badge status-overdue">
        <i class="bi bi-exclamation-circle"></i>
        Overdue
    </span>

<?php } else { ?>

    <span class="status-badge status-pending">
        <i class="bi bi-hourglass-split"></i>
        Pending
    </span>

<?php } ?>



</td>

<!-- ACTION -->

<td>

<?php if($rent['status']=='pending'){ ?>

    <a href="pay_rent.php?rent_id=<?= $rent['id']; ?>"
       class="btn btn-success btn-sm">

        <i class="bi bi-credit-card"></i>
        Pay

    </a>

<?php } elseif($rent['status']=='awaiting_cash_confirmation'){ ?>

    <span class="badge bg-warning text-dark">

        <i class="bi bi-hourglass-split"></i>

        Waiting

    </span>

<?php } elseif($rent['status']=='paid'){ ?>

<a href="download_rent_receipt.php?payment_id=<?= $rent['payment_id']; ?>"
   class="btn btn-outline-primary btn-sm">

        Receipt

    </a>

<?php } elseif($rent['status']=='overdue'){ ?>

    <span class="text-danger fw-bold">
        Overdue
    </span>

<?php } else { ?>

    -

<?php } ?>

</td>



                                  

                            <?php endwhile; ?>


                        <?php else: ?>


                            <tr>

                                <td colspan="6">

                                    <div class="empty-state">

                                        <i class="bi bi-receipt"></i>

                                        No rent records found.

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