<?php
session_start();
require '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET RESIDENT PARKING
========================================================= */

$stmt = $conn->prepare("SELECT * FROM parking WHERE resident_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$parking = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* =========================================================
   GET PENDING PARKING REQUEST (IF ANY)
========================================================= */

$pending_request = null;

if (!$parking) {
    $stmt = $conn->prepare("
        SELECT * FROM parking_requests
        WHERE resident_id = ? AND status = 'pending'
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $pending_request = $stmt->get_result()->fetch_assoc();
    $stmt->close();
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
        My Parking - Apartment Hub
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

        /* =====================================================
           PAGE
        ===================================================== */

        .parking-page {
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
            color: #5F6F78;
            font-size: 13px;
            margin: 0;
        }


        /* =====================================================
           MAIN PARKING CARD
        ===================================================== */

        .parking-card {
            max-width: 680px;

            margin: 0 auto;

            background: #ffffff;

            border-radius: 22px;

            box-shadow:
                0 10px 30px rgba(14, 27, 72, 0.10);

            overflow: hidden;

            border: none;
        }


        /* =====================================================
           CARD TOP AREA
        ===================================================== */

        .parking-card-header {
            background: #4F6259;

            padding: 28px;

            text-align: center;
        }

        .parking-card-header h5 {
            color: #ffffff;

            font-size: 18px;

            font-weight: 700;

            margin: 0;
        }

        .parking-card-header p {
            color: #D9E0DA;

            font-size: 12px;

            margin-top: 5px;

            margin-bottom: 0;
        }


        /* =====================================================
           PARKING BODY
        ===================================================== */

        .parking-card-body {
            padding: 38px 35px;

            text-align: center;
        }


        /* =====================================================
           ICON
        ===================================================== */

        .parking-icon-box {
            width: 90px;
            height: 90px;

            background: #E6DED3;

            border-radius: 22px;

            display: flex;

            align-items: center;

            justify-content: center;

            margin:
                0 auto
                22px;

            color: #4F6259;

            font-size: 40px;
        }


        /* =====================================================
           LABEL
        ===================================================== */

        .parking-label {
            color: #68776F;

            font-size: 12px;

            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: 0.8px;

            margin-bottom: 8px;
        }


        /* =====================================================
           SLOT NUMBER
        ===================================================== */

        .parking-slot {
            color: #0E1B48;

            font-size: 55px;

            font-weight: 800;

            line-height: 1.1;

            margin-bottom: 20px;
        }


        /* =====================================================
           STATUS BADGE
        ===================================================== */

        .parking-status {
            display: inline-flex;

            align-items: center;

            gap: 7px;

            background: #DCE6DE;

            color: #3F594A;

            border-radius: 25px;

            padding: 9px 18px;

            font-size: 12px;

            font-weight: 700;
        }


        /* =====================================================
           INFORMATION BOX
        ===================================================== */

        .parking-info-box {
            margin-top: 28px;

            background: #F7F5F0;

            border-radius: 14px;

            padding: 16px;

            display: flex;

            align-items: center;

            gap: 12px;

            text-align: left;

            border-left:
                4px solid #4F6259;
        }

        .parking-info-icon {
            width: 40px;
            height: 40px;

            background: #E6DED3;

            border-radius: 11px;

            display: flex;

            align-items: center;

            justify-content: center;

            color: #4F6259;

            font-size: 17px;

            flex-shrink: 0;
        }

        .parking-info-text strong {
            display: block;

            color: #0E1B48;

            font-size: 12px;

            margin-bottom: 2px;
        }

        .parking-info-text span {
            color: #748179;

            font-size: 11px;
        }


        /* =====================================================
           NO PARKING STATE
        ===================================================== */

        .no-parking-title {
            color: #0E1B48;

            font-size: 20px;

            font-weight: 750;

            margin-bottom: 8px;
        }

        .no-parking-text {
            color: #718078;

            font-size: 13px;

            line-height: 1.6;

            max-width: 380px;

            margin:
                0 auto
                22px;
        }


        /* =====================================================
           CONTACT ADMIN BOX
        ===================================================== */

        .contact-admin-box {
            background: #F7F5F0;

            border-radius: 14px;

            padding: 16px;

            display: flex;

            align-items: center;

            gap: 12px;

            text-align: left;

            max-width: 420px;

            margin: 0 auto;

            border-left:
                4px solid #E6DED3;
        }

        .contact-admin-icon {
            width: 42px;
            height: 42px;

            background: #E6DED3;

            border-radius: 12px;

            display: flex;

            align-items: center;

            justify-content: center;

            color: #4F6259;

            font-size: 18px;

            flex-shrink: 0;
        }

        .contact-admin-box strong {
            display: block;

            color: #0E1B48;

            font-size: 12px;

            margin-bottom: 2px;
        }

        .contact-admin-box span {
            color: #748179;

            font-size: 11px;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 768px) {

            .parking-page {
                padding: 18px;
            }

            .page-heading h2 {
                font-size: 23px;
            }

            .parking-card-body {
                padding: 30px 20px;
            }

            .parking-slot {
                font-size: 45px;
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

            <i class="bi bi-p-circle me-2"></i>

            My Parking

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

    <div class="parking-page">


        <!-- PAGE HEADING -->

        <div class="page-heading">

            <h2>My Parking Space</h2>

            <p>
                View your assigned apartment parking slot.
            </p>

        </div>



        <!-- =================================================
             PARKING CARD
        ================================================== -->

        <div class="parking-card">


            <!-- CARD HEADER -->

            <div class="parking-card-header">

                <h5>

                    <i class="bi bi-car-front me-2"></i>

                    Parking Information

                </h5>

                <p>
                    Your apartment parking assignment
                </p>

            </div>



            <!-- CARD BODY -->

            <div class="parking-card-body">


                <?php if ($parking): ?>


                    <!-- ICON -->

                    <div class="parking-icon-box">

                        <i class="bi bi-car-front-fill"></i>

                    </div>



                    <!-- LABEL -->

                    <div class="parking-label">

                        Your Assigned Parking Slot

                    </div>



                    <!-- SLOT NUMBER -->

                    <div class="parking-slot">

                        <?php
                        echo htmlspecialchars(
                            $parking['slot_number']
                        );
                        ?>

                    </div>



                    <!-- STATUS -->

                    <div class="parking-status">

                        <i class="bi bi-check-circle-fill"></i>

                        Assigned

                    </div>



                    <!-- INFORMATION -->

                    <div class="parking-info-box">

                        <div class="parking-info-icon">

                            <i class="bi bi-info-circle"></i>

                        </div>


                        <div class="parking-info-text">

                            <strong>
                                Parking Slot Active
                            </strong>

                            <span>
                                This parking space is currently
                                assigned to your resident account.
                            </span>

                        </div>

                    </div>


                <?php else: ?>


                    <!-- NO PARKING ICON -->

                    <div class="parking-icon-box">

                        <i class="bi bi-p-circle"></i>

                    </div>



                    <?php if ($pending_request): ?>

                        <!-- PENDING REQUEST STATE -->

                        <div class="no-parking-title">
                            Request Pending
                        </div>

                        <div class="no-parking-text">
                            Your parking slot request is awaiting
                            admin review. You'll be notified once
                            a slot is assigned.
                        </div>

                        <form method="POST" action="request_parking.php" style="max-width:420px; margin:0 auto;">
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit" class="btn btn-outline-secondary btn-sm">
                                Cancel Request
                            </button>
                        </form>

                    <?php else: ?>

                        <!-- TITLE -->

                        <div class="no-parking-title">

                            No Parking Assigned

                        </div>



                        <!-- DESCRIPTION -->

                        <div class="no-parking-text">

                            You currently do not have a parking
                            slot assigned to your resident account.
                            You can request one below.

                        </div>

                        <form method="POST" action="request_parking.php" style="max-width:420px; margin:0 auto 20px;">
                            <input type="hidden" name="action" value="request">
                            <input
                                type="text"
                                name="note"
                                class="form-control mb-2"
                                placeholder="Optional note for the admin (e.g. vehicle type)"
                                maxlength="255"
                            >
                            <button type="submit" class="btn w-100" style="background:#4F6259; color:white;">
                                Request Parking Slot
                            </button>
                        </form>

                    <?php endif; ?>



                    <!-- CONTACT ADMIN -->

                    <div class="contact-admin-box">

                        <div class="contact-admin-icon">

                            <i class="bi bi-person-gear"></i>

                        </div>


                        <div>

                            <strong>
                                Contact Administrator
                            </strong>

                            <span>
                                For urgent parking needs, you can
                                also contact the apartment
                                administrator directly.
                            </span>

                        </div>

                    </div>


                <?php endif; ?>


            </div>

        </div>

    </div>

</div>


</body>
</html>