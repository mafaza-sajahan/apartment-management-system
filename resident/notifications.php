<?php
session_start();
require '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET COUNTS BEFORE MARKING AS READ
========================================================= */

$total_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE user_id = $user_id
");

$total_notifications = $total_result
    ? (int) $total_result->fetch_assoc()['total']
    : 0;


$unread_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE user_id = $user_id
    AND is_read = 0
");

$unread_notifications = $unread_result
    ? (int) $unread_result->fetch_assoc()['total']
    : 0;


$system_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE user_id = $user_id
    AND type = 'system'
");

$system_notifications = $system_result
    ? (int) $system_result->fetch_assoc()['total']
    : 0;


/* =========================================================
   MARK ALL NOTIFICATIONS AS READ
========================================================= */

$conn->query("
    UPDATE notifications
    SET is_read = 1
    WHERE user_id = $user_id
");


/* =========================================================
   GET NOTIFICATIONS
========================================================= */

$notifications = $conn->query("
    SELECT *
    FROM notifications
    WHERE user_id = $user_id
    ORDER BY created_at DESC
");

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
        Notifications - Apartment Hub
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

        .notifications-page {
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

        .notification-stat-card {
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

        .notification-stat-card:hover {
            transform: translateY(-4px);

            box-shadow:
                0 14px 28px rgba(14, 27, 72, 0.16);
        }

        .notification-stat-icon {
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

        .notification-stat-label {
            color: #D9E0DA;

            font-size: 11px;
            font-weight: 700;

            text-transform: uppercase;
            letter-spacing: 0.8px;

            margin-bottom: 6px;
        }

        .notification-stat-value {
            color: #ffffff;

            font-size: 25px;
            font-weight: 750;

            line-height: 1.2;
        }


        /* =====================================================
           MAIN CONTENT CARD
        ===================================================== */

        .notifications-card {
            background: #ffffff;

            border: none;
            border-radius: 18px;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.08);

            overflow: hidden;
        }

        .notifications-card-body {
            padding: 25px;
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
           NOTIFICATION ITEM
        ===================================================== */

        .notification-item {
            background: #F7F5F0;

            border-radius: 15px;

            padding: 17px 18px;

            margin-bottom: 13px;

            display: flex;
            align-items: flex-start;
            gap: 14px;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .notification-item:hover {
            transform: translateX(3px);

            box-shadow:
                0 7px 18px rgba(14, 27, 72, 0.08);
        }


        /* =====================================================
           TYPE LEFT BORDERS
        ===================================================== */

        .notification-rent {
            border-left: 4px solid #4F6259;
        }

        .notification-bill {
            border-left: 4px solid #B89F7A;
        }

        .notification-system {
            border-left: 4px solid #7D9186;
        }

        .notification-default {
            border-left: 4px solid #4F6259;
        }


        /* =====================================================
           TYPE ICON
        ===================================================== */

        .notification-icon {
            width: 46px;
            height: 46px;

            border-radius: 13px;

            display: flex;
            align-items: center;
            justify-content: center;

            flex-shrink: 0;

            font-size: 19px;
        }

        .icon-rent {
            background: #DCE6DE;
            color: #3F594A;
        }

        .icon-bill {
            background: #E6DED3;
            color: #75604D;
        }

        .icon-system {
            background: #DDE5E1;
            color: #4F6259;
        }

        .icon-default {
            background: #E6DED3;
            color: #4F6259;
        }


        /* =====================================================
           NOTIFICATION CONTENT
        ===================================================== */

        .notification-content {
            flex: 1;
            min-width: 0;
        }

        .notification-message {
            color: #0E1B48;

            font-size: 13px;
            font-weight: 650;

            line-height: 1.6;

            margin-bottom: 8px;
        }


        /* =====================================================
           META ROW
        ===================================================== */

        .notification-meta {
            display: flex;
            align-items: center;
            gap: 9px;

            flex-wrap: wrap;
        }

        .notification-type {
            display: inline-flex;
            align-items: center;
            gap: 5px;

            padding: 5px 10px;

            border-radius: 20px;

            font-size: 10px;
            font-weight: 700;
        }

        .type-rent {
            background: #DCE6DE;
            color: #3F594A;
        }

        .type-bill {
            background: #E6DED3;
            color: #75604D;
        }

        .type-system {
            background: #DDE5E1;
            color: #4F6259;
        }

        .type-default {
            background: #E6DED3;
            color: #4F6259;
        }

        .notification-date {
            display: inline-flex;
            align-items: center;
            gap: 5px;

            color: #8A9891;

            font-size: 11px;
        }


        /* =====================================================
           READ STATUS
        ===================================================== */

        .read-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;

            background: #DCE6DE;
            color: #3F594A;

            border-radius: 20px;

            padding: 5px 9px;

            font-size: 10px;
            font-weight: 700;

            white-space: nowrap;
        }


        /* =====================================================
           EMPTY STATE
        ===================================================== */

        .empty-state {
            text-align: center;
            padding: 55px 20px;
        }

        .empty-state-icon {
            width: 75px;
            height: 75px;

            margin: 0 auto 15px;

            background: #E6DED3;

            border-radius: 20px;

            display: flex;
            align-items: center;
            justify-content: center;

            color: #4F6259;
            font-size: 30px;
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

            .notifications-page {
                padding: 18px;
            }

            .page-heading h2 {
                font-size: 23px;
            }

            .notification-stat-card {
                min-height: 115px;
            }

            .notification-item {
                padding: 15px;
            }

            .notification-icon {
                width: 42px;
                height: 42px;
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

            <i class="bi bi-bell me-2"></i>

            My Notifications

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

    <div class="notifications-page">


        <!-- PAGE HEADING -->

        <div class="page-heading">

            <h2>Notification Center</h2>

            <p>
                View rent reminders, utility bill updates,
                and apartment system messages.
            </p>

        </div>



        <!-- =================================================
             STAT CARDS
        ================================================== -->

        <div class="row g-3 mb-4">


            <!-- TOTAL -->

            <div class="col-lg-4 col-md-6">

                <div class="notification-stat-card">

                    <div class="notification-stat-icon">

                        <i class="bi bi-bell"></i>

                    </div>

                    <div>

                        <div class="notification-stat-label">

                            Total Notifications

                        </div>

                        <div class="notification-stat-value">

                            <?php
                            echo $total_notifications;
                            ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- NEW / UNREAD -->

            <div class="col-lg-4 col-md-6">

                <div class="notification-stat-card">

                    <div class="notification-stat-icon">

                        <i class="bi bi-bell-fill"></i>

                    </div>

                    <div>

                        <div class="notification-stat-label">

                            New Notifications

                        </div>

                        <div class="notification-stat-value">

                            <?php
                            echo $unread_notifications;
                            ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- SYSTEM -->

            <div class="col-lg-4 col-md-6">

                <div class="notification-stat-card">

                    <div class="notification-stat-icon">

                        <i class="bi bi-megaphone"></i>

                    </div>

                    <div>

                        <div class="notification-stat-label">

                            System Messages

                        </div>

                        <div class="notification-stat-value">

                            <?php
                            echo $system_notifications;
                            ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>



        <!-- =================================================
             NOTIFICATION LIST
        ================================================== -->

        <div class="notifications-card">

            <div class="notifications-card-body">


                <!-- HEADER -->

                <div class="section-header">

                    <div class="section-header-icon">

                        <i class="bi bi-inbox"></i>

                    </div>

                    <div>

                        <h6>All Notifications</h6>

                        <small>
                            Latest updates for your resident account
                        </small>

                    </div>

                </div>



                <?php
                if (
                    $notifications &&
                    $notifications->num_rows > 0
                ):
                ?>


                    <?php
                    while (
                        $n = $notifications->fetch_assoc()
                    ):
                    ?>


                        <?php

                        $type = strtolower(
                            trim($n['type'] ?? '')
                        );


                        /* DEFAULT */

                        $item_class = 'notification-default';
                        $icon_class = 'icon-default';
                        $type_class = 'type-default';
                        $icon = 'bi-bell';


                        /* RENT */

                        if ($type == 'rent') {

                            $item_class = 'notification-rent';
                            $icon_class = 'icon-rent';
                            $type_class = 'type-rent';
                            $icon = 'bi-cash-coin';
                        }


                        /* BILL */

                        elseif ($type == 'bill') {

                            $item_class = 'notification-bill';
                            $icon_class = 'icon-bill';
                            $type_class = 'type-bill';
                            $icon = 'bi-lightning-charge';
                        }


                        /* SYSTEM */

                        elseif ($type == 'system') {

                            $item_class = 'notification-system';
                            $icon_class = 'icon-system';
                            $type_class = 'type-system';
                            $icon = 'bi-megaphone';
                        }

                        ?>


                        <div class="
                            notification-item
                            <?php echo $item_class; ?>
                        ">


                            <!-- ICON -->

                            <div class="
                                notification-icon
                                <?php echo $icon_class; ?>
                            ">

                                <i class="
                                    bi
                                    <?php echo $icon; ?>
                                "></i>

                            </div>



                            <!-- CONTENT -->

                            <div class="notification-content">


                                <!-- MESSAGE -->

                                <div class="notification-message">

                                    <?php
                                    echo nl2br(
                                        htmlspecialchars(
                                            $n['message']
                                        )
                                    );
                                    ?>

                                </div>



                                <!-- META -->

                                <div class="notification-meta">


                                    <!-- TYPE -->

                                    <span class="
                                        notification-type
                                        <?php echo $type_class; ?>
                                    ">

                                        <i class="
                                            bi
                                            <?php echo $icon; ?>
                                        "></i>

                                        <?php
                                        echo ucfirst(
                                            $type ?: 'notification'
                                        );
                                        ?>

                                    </span>



                                    <!-- DATE -->

                                    <span class="notification-date">

                                        <i class="bi bi-calendar3"></i>

                                        <?php
                                        echo date(
                                            'd M Y',
                                            strtotime(
                                                $n['created_at']
                                            )
                                        );
                                        ?>

                                    </span>


                                </div>

                            </div>



                            <!-- READ STATUS -->

                            <div class="read-status">

                                <i class="bi bi-check2-all"></i>

                                Read

                            </div>


                        </div>


                    <?php endwhile; ?>


                <?php else: ?>


                    <!-- EMPTY STATE -->

                    <div class="empty-state">

                        <div class="empty-state-icon">

                            <i class="bi bi-bell-slash"></i>

                        </div>

                        <h6>
                            No Notifications Yet
                        </h6>

                        <p>
                            New rent reminders, bill updates,
                            and system messages will appear here.
                        </p>

                    </div>


                <?php endif; ?>


            </div>

        </div>

    </div>

</div>


</body>
</html>