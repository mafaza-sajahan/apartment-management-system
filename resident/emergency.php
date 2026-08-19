<?php
session_start();
require '../db.php';
require '../log_activity.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET MY ALERTS
========================================================= */

$my_alerts = $conn->query("
    SELECT *
    FROM emergency_alerts
    WHERE resident_id = $user_id
    ORDER BY created_at DESC
");


/* =========================================================
   STATISTICS
========================================================= */

$total_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM emergency_alerts
    WHERE resident_id = $user_id
");

$total_alerts = $total_result
    ? (int) $total_result->fetch_assoc()['total']
    : 0;


$new_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM emergency_alerts
    WHERE resident_id = $user_id
    AND status = 'new'
");

$new_alerts = $new_result
    ? (int) $new_result->fetch_assoc()['total']
    : 0;


$ack_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM emergency_alerts
    WHERE resident_id = $user_id
    AND status = 'acknowledged'
");

$acknowledged_alerts = $ack_result
    ? (int) $ack_result->fetch_assoc()['total']
    : 0;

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
        Emergency - Apartment Hub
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

        .emergency-page {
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
           STAT CARDS
        ===================================================== */

        .emergency-stat-card {
            background: #4F6259;
            border-radius: 18px;
            padding: 22px;
            min-height: 135px;

            display: flex;
            align-items: center;
            gap: 17px;

            box-shadow:
                0 8px 20px rgba(14, 27, 72, 0.10);

            transition:
                transform 0.25s ease,
                box-shadow 0.25s ease;
        }

        .emergency-stat-card:hover {
            transform: translateY(-4px);

            box-shadow:
                0 14px 28px rgba(14, 27, 72, 0.16);
        }

        .emergency-stat-icon {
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

        .emergency-stat-label {
            color: #D9E0DA;

            font-size: 11px;
            font-weight: 700;

            text-transform: uppercase;
            letter-spacing: 0.8px;

            margin-bottom: 6px;
        }

        .emergency-stat-value {
            color: #ffffff;

            font-size: 25px;
            font-weight: 750;

            line-height: 1.2;
        }


        /* =====================================================
           CONTENT CARDS
        ===================================================== */

        .content-card {
            background: #ffffff;

            border: none;
            border-radius: 18px;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.08);

            height: 100%;
        }

        .content-card-body {
            padding: 25px;
        }


        /* =====================================================
           EMERGENCY ACTION CARD
        ===================================================== */

        .emergency-action-card {
            background: #4F6259;

            border-radius: 18px;

            padding: 30px 25px;

            text-align: center;

            height: 100%;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.12);
        }


        /* =====================================================
           EMERGENCY ICON
        ===================================================== */

        .emergency-main-icon {
            width: 82px;
            height: 82px;

            background: #F7F5F0;

            border-radius: 22px;

            display: flex;
            align-items: center;
            justify-content: center;

            margin: 0 auto 20px;

            color: #4F6259;

            font-size: 36px;
        }


        /* =====================================================
           ACTION TEXT
        ===================================================== */

        .emergency-action-title {
            color: #ffffff;

            font-size: 20px;
            font-weight: 750;

            margin-bottom: 8px;
        }

        .emergency-action-text {
            color: #D9E0DA;

            font-size: 12px;

            line-height: 1.7;

            margin-bottom: 23px;
        }


        /* =====================================================
           EMERGENCY BUTTON
        ===================================================== */

        .send-emergency-btn {
            width: 100%;

            background: #E6DED3;

            color: #4F6259;

            border: none;

            border-radius: 12px;

            padding: 14px 18px;

            font-size: 13px;

            font-weight: 800;

            letter-spacing: 0.3px;

            transition: all 0.25s ease;
        }

        .send-emergency-btn:hover {
            background: #F7F5F0;

            color: #3F5148;

            transform: translateY(-2px);

            box-shadow:
                0 8px 18px rgba(0, 0, 0, 0.15);
        }

        .send-emergency-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }


        /* =====================================================
           WARNING BOX
        ===================================================== */

        .emergency-warning {
            margin-top: 18px;

            background:
                rgba(255, 255, 255, 0.10);

            border-radius: 12px;

            padding: 12px;

            display: flex;

            align-items: flex-start;

            gap: 9px;

            text-align: left;
        }

        .emergency-warning i {
            color: #E6DED3;

            font-size: 15px;

            margin-top: 1px;
        }

        .emergency-warning span {
            color: #D9E0DA;

            font-size: 10px;

            line-height: 1.5;
        }


        /* =====================================================
           SECTION HEADER
        ===================================================== */

        .section-header {
            display: flex;

            align-items: center;

            gap: 12px;

            margin-bottom: 22px;
        }

        .section-header-icon {
            width: 43px;
            height: 43px;

            background: #E6DED3;

            border-radius: 12px;

            display: flex;
            align-items: center;
            justify-content: center;

            color: #4F6259;

            font-size: 18px;

            flex-shrink: 0;
        }

        .section-header h6 {
            color: #0E1B48;

            font-size: 16px;
            font-weight: 750;

            margin: 0;
        }

        .section-header small {
            color: #839098;

            font-size: 11px;
        }


        /* =====================================================
           ALERT ITEM
        ===================================================== */

        .alert-history-item {
            background: #F7F5F0;

            border-radius: 14px;

            border-left: 4px solid #4F6259;

            padding: 16px;

            margin-bottom: 13px;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .alert-history-item:hover {
            transform: translateX(3px);

            box-shadow:
                0 6px 16px rgba(14, 27, 72, 0.07);
        }


        /* =====================================================
           ALERT MESSAGE
        ===================================================== */

        .alert-message {
            color: #0E1B48;

            font-size: 13px;

            font-weight: 650;

            line-height: 1.6;

            margin-bottom: 10px;
        }


        /* =====================================================
           ALERT META
        ===================================================== */

        .alert-meta {
            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 10px;

            flex-wrap: wrap;
        }

        .alert-date {
            display: inline-flex;

            align-items: center;

            gap: 6px;

            color: #8A9891;

            font-size: 11px;
        }


        /* =====================================================
           STATUS BADGES
        ===================================================== */

        .alert-status {
            display: inline-flex;

            align-items: center;

            gap: 5px;

            border-radius: 20px;

            padding: 6px 11px;

            font-size: 10px;

            font-weight: 700;

            white-space: nowrap;
        }

        .status-new {
            background: #E6DED3;

            color: #75604D;
        }

        .status-acknowledged {
            background: #DCE6DE;

            color: #3F594A;
        }


        /* =====================================================
           EMPTY STATE
        ===================================================== */

        .empty-state {
            text-align: center;

            padding: 45px 20px;
        }

        .empty-state-icon {
            width: 70px;
            height: 70px;

            margin: 0 auto 14px;

            background: #E6DED3;

            border-radius: 20px;

            display: flex;
            align-items: center;
            justify-content: center;

            color: #4F6259;

            font-size: 28px;
        }

        .empty-state h6 {
            color: #0E1B48;

            font-size: 15px;

            font-weight: 700;

            margin-bottom: 5px;
        }

        .empty-state p {
            color: #87939A;

            font-size: 12px;

            margin: 0;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 768px) {

            .emergency-page {
                padding: 18px;
            }

            .page-heading h2 {
                font-size: 23px;
            }

            .emergency-stat-card {
                min-height: 115px;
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

            <i class="bi bi-exclamation-triangle me-2"></i>

            Emergency Alert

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

    <div class="emergency-page">


        <!-- PAGE HEADING -->

        <div class="page-heading">

            <h2>Emergency Assistance</h2>

            <p>
                Send an immediate emergency alert to
                apartment management when urgent help is required.
            </p>

        </div>



        <!-- =================================================
             STAT CARDS
        ================================================== -->

        <div class="row g-3 mb-4">


            <!-- TOTAL -->

            <div class="col-lg-4 col-md-6">

                <div class="emergency-stat-card">

                    <div class="emergency-stat-icon">

                        <i class="bi bi-exclamation-triangle"></i>

                    </div>

                    <div>

                        <div class="emergency-stat-label">

                            Total Alerts

                        </div>

                        <div class="emergency-stat-value">

                            <?php echo $total_alerts; ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- NEW -->

            <div class="col-lg-4 col-md-6">

                <div class="emergency-stat-card">

                    <div class="emergency-stat-icon">

                        <i class="bi bi-bell"></i>

                    </div>

                    <div>

                        <div class="emergency-stat-label">

                            New Alerts

                        </div>

                        <div class="emergency-stat-value">

                            <?php echo $new_alerts; ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- ACKNOWLEDGED -->

            <div class="col-lg-4 col-md-6">

                <div class="emergency-stat-card">

                    <div class="emergency-stat-icon">

                        <i class="bi bi-check-circle"></i>

                    </div>

                    <div>

                        <div class="emergency-stat-label">

                            Acknowledged

                        </div>

                        <div class="emergency-stat-value">

                            <?php echo $acknowledged_alerts; ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>



        <!-- =================================================
             EMERGENCY ACTION + HISTORY
        ================================================== -->

        <div class="row g-4">


            <!-- EMERGENCY ACTION -->

            <div class="col-lg-5">


                <div class="emergency-action-card">


                    <div class="emergency-main-icon">

                        <i class="bi bi-exclamation-triangle-fill"></i>

                    </div>


                    <div class="emergency-action-title">

                        Emergency Alert

                    </div>


                    <div class="emergency-action-text">

                        Press the button below only in a real
                        emergency. Apartment management will be
                        notified immediately.

                    </div>


                    <button
                        type="button"
                        id="emergencyButton"
                        onclick="sendEmergency()"
                        class="send-emergency-btn"
                    >

                        <i class="bi bi-bell-fill me-2"></i>

                        SEND EMERGENCY ALERT

                    </button>


                    <div class="emergency-warning">

                        <i class="bi bi-info-circle-fill"></i>

                        <span>
                            Please use this feature only for genuine
                            emergencies that require immediate
                            management attention.
                        </span>

                    </div>


                </div>

            </div>



            <!-- ALERT HISTORY -->

            <div class="col-lg-7">


                <div class="content-card">


                    <div class="content-card-body">


                        <div class="section-header">


                            <div class="section-header-icon">

                                <i class="bi bi-clock-history"></i>

                            </div>


                            <div>

                                <h6>My Alert History</h6>

                                <small>
                                    Track your previous emergency alerts
                                </small>

                            </div>

                        </div>



                        <?php
                        if (
                            $my_alerts &&
                            $my_alerts->num_rows > 0
                        ):
                        ?>


                            <?php
                            while (
                                $alert =
                                $my_alerts->fetch_assoc()
                            ):
                            ?>


                                <div class="alert-history-item">


                                    <div class="alert-message">

                                        <?php
                                        echo htmlspecialchars(
                                            $alert['message']
                                        );
                                        ?>

                                    </div>


                                    <div class="alert-meta">


                                        <!-- DATE -->

                                        <span class="alert-date">

                                            <i class="bi bi-calendar3"></i>

                                            <?php
                                            echo date(
                                                'd M Y H:i',
                                                strtotime(
                                                    $alert['created_at']
                                                )
                                            );
                                            ?>

                                        </span>



                                        <!-- STATUS -->

                                        <?php
                                        if (
                                            $alert['status']
                                            == 'acknowledged'
                                        ):
                                        ?>

                                            <span class="
                                                alert-status
                                                status-acknowledged
                                            ">

                                                <i class="
                                                    bi
                                                    bi-check-circle-fill
                                                "></i>

                                                Acknowledged

                                            </span>

                                        <?php else: ?>

                                            <span class="
                                                alert-status
                                                status-new
                                            ">

                                                <i class="
                                                    bi
                                                    bi-bell-fill
                                                "></i>

                                                New

                                            </span>

                                        <?php endif; ?>


                                    </div>

                                </div>


                            <?php endwhile; ?>


                        <?php else: ?>


                            <div class="empty-state">


                                <div class="empty-state-icon">

                                    <i class="
                                        bi
                                        bi-shield-check
                                    "></i>

                                </div>


                                <h6>
                                    No Emergency Alerts
                                </h6>


                                <p>
                                    You have not sent any
                                    emergency alerts yet.
                                </p>


                            </div>


                        <?php endif; ?>


                    </div>

                </div>

            </div>

        </div>

    </div>

</div>



<!-- =========================================================
     EMERGENCY SCRIPT
========================================================= -->

<script>

function sendEmergency() {

    const confirmed = confirm(
        'Are you sure you want to send an EMERGENCY ALERT?'
    );

    if (!confirmed) {
        return;
    }


    const button =
        document.getElementById('emergencyButton');


    /* PREVENT DOUBLE CLICK */

    button.disabled = true;

    button.innerHTML =
        '<i class="bi bi-hourglass-split me-2"></i> SENDING ALERT...';


    fetch('send_emergency.php', {

        method: 'POST',

        headers: {
            'Content-Type':
                'application/x-www-form-urlencoded'
        },

        body: 'send=1'

    })

    .then(response => {

        if (!response.ok) {
            throw new Error(
                'Server returned an error'
            );
        }

        return response.json();

    })

    .then(data => {

        if (data.success) {

            alert(
                'Emergency alert sent! Admin has been notified.'
            );

            location.reload();

        } else {

            alert(
                data.message
                || 'Unable to send emergency alert.'
            );

            button.disabled = false;

            button.innerHTML =
                '<i class="bi bi-bell-fill me-2"></i> SEND EMERGENCY ALERT';

        }

    })

    .catch(error => {

        console.error(
            'Emergency Error:',
            error
        );

        alert(
            'Something went wrong while sending the emergency alert.'
        );

        button.disabled = false;

        button.innerHTML =
            '<i class="bi bi-bell-fill me-2"></i> SEND EMERGENCY ALERT';

    });

}

</script>


</body>
</html>