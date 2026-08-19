<?php
session_start();
require '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET ACTIVITY LOGS
========================================================= */

$logs = $conn->query("
    SELECT *
    FROM activity_log
    WHERE user_id = $user_id
    ORDER BY created_at DESC
");


/* =========================================================
   STATISTICS
========================================================= */

/* TOTAL ACTIVITIES */

$total_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM activity_log
    WHERE user_id = $user_id
");

$total_activities = $total_result
    ? (int) $total_result->fetch_assoc()['total']
    : 0;


/* TODAY'S ACTIVITIES */

$today_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM activity_log
    WHERE user_id = $user_id
    AND DATE(created_at) = CURDATE()
");

$today_activities = $today_result
    ? (int) $today_result->fetch_assoc()['total']
    : 0;


/* ACTIVE MODULES */

$modules_result = $conn->query("
    SELECT COUNT(DISTINCT module) AS total
    FROM activity_log
    WHERE user_id = $user_id
");

$active_modules = $modules_result
    ? (int) $modules_result->fetch_assoc()['total']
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
        My Activity - Apartment Hub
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

        .activity-page {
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

        .activity-stat-card {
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

        .activity-stat-card:hover {
            transform: translateY(-4px);

            box-shadow:
                0 14px 28px rgba(14, 27, 72, 0.16);
        }


        /* STAT ICON */

        .activity-stat-icon {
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


        /* STAT TEXT */

        .activity-stat-label {
            color: #D9E0DA;

            font-size: 11px;

            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: 0.8px;

            margin-bottom: 6px;
        }

        .activity-stat-value {
            color: #ffffff;

            font-size: 25px;

            font-weight: 750;

            line-height: 1.2;
        }


        /* =====================================================
           MAIN CONTENT CARD
        ===================================================== */

        .activity-card {
            background: #ffffff;

            border: none;

            border-radius: 18px;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.08);

            overflow: hidden;
        }

        .activity-card-body {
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
           ACTIVITY TIMELINE
        ===================================================== */

        .activity-timeline {
            position: relative;
        }


        /* =====================================================
           ACTIVITY ITEM
        ===================================================== */

        .activity-item {
            position: relative;

            display: flex;

            align-items: flex-start;

            gap: 14px;

            background: #F7F5F0;

            border-radius: 15px;

            padding: 17px 18px;

            margin-bottom: 13px;

            border-left: 4px solid #4F6259;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .activity-item:hover {
            transform: translateX(3px);

            box-shadow:
                0 7px 18px rgba(14, 27, 72, 0.08);
        }


        /* =====================================================
           ACTIVITY ICON
        ===================================================== */

        .activity-icon {
            width: 46px;
            height: 46px;

            background: #DCE6DE;

            color: #4F6259;

            border-radius: 13px;

            display: flex;

            align-items: center;

            justify-content: center;

            flex-shrink: 0;

            font-size: 18px;
        }


        /* =====================================================
           ACTIVITY CONTENT
        ===================================================== */

        .activity-content {
            flex: 1;

            min-width: 0;
        }

        .activity-action {
            color: #0E1B48;

            font-size: 13px;

            font-weight: 650;

            line-height: 1.6;

            margin-bottom: 8px;
        }


        /* =====================================================
           META INFORMATION
        ===================================================== */

        .activity-meta {
            display: flex;

            align-items: center;

            gap: 9px;

            flex-wrap: wrap;
        }


        /* MODULE BADGE */

        .module-badge {
            display: inline-flex;

            align-items: center;

            gap: 5px;

            background: #E6DED3;

            color: #75604D;

            border-radius: 20px;

            padding: 5px 10px;

            font-size: 10px;

            font-weight: 700;
        }


        /* DATE */

        .activity-date {
            display: inline-flex;

            align-items: center;

            gap: 5px;

            color: #8A9891;

            font-size: 11px;
        }


        /* =====================================================
           MODULE-SPECIFIC ICON COLORS
        ===================================================== */

        .module-complaints {
            background: #E6DED3;
            color: #75604D;
        }

        .module-maintenance {
            background: #DCE6DE;
            color: #3F594A;
        }

        .module-emergency {
            background: #E8D5D5;
            color: #7A4545;
        }

        .module-profile {
            background: #DDE5E1;
            color: #4F6259;
        }

        .module-rent {
            background: #DCE6DE;
            color: #3F594A;
        }

        .module-bills {
            background: #E6DED3;
            color: #75604D;
        }

        .module-default {
            background: #DCE6DE;
            color: #4F6259;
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

            .activity-page {
                padding: 18px;
            }

            .page-heading h2 {
                font-size: 23px;
            }

            .activity-stat-card {
                min-height: 115px;
            }

            .activity-item {
                padding: 15px;
            }

            .activity-icon {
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

            <i class="bi bi-clock-history me-2"></i>

            My Activity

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

    <div class="activity-page">


        <!-- PAGE HEADING -->

        <div class="page-heading">

            <h2>My Activity History</h2>

            <p>
                Review your recent actions and activities
                within the Apartment Hub resident portal.
            </p>

        </div>



        <!-- =================================================
             STAT CARDS
        ================================================== -->

        <div class="row g-3 mb-4">


            <!-- TOTAL ACTIVITIES -->

            <div class="col-lg-4 col-md-6">

                <div class="activity-stat-card">

                    <div class="activity-stat-icon">

                        <i class="bi bi-clock-history"></i>

                    </div>


                    <div>

                        <div class="activity-stat-label">

                            Total Activities

                        </div>


                        <div class="activity-stat-value">

                            <?php
                            echo $total_activities;
                            ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- TODAY -->

            <div class="col-lg-4 col-md-6">

                <div class="activity-stat-card">

                    <div class="activity-stat-icon">

                        <i class="bi bi-calendar-check"></i>

                    </div>


                    <div>

                        <div class="activity-stat-label">

                            Today's Activities

                        </div>


                        <div class="activity-stat-value">

                            <?php
                            echo $today_activities;
                            ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- ACTIVE MODULES -->

            <div class="col-lg-4 col-md-6">

                <div class="activity-stat-card">

                    <div class="activity-stat-icon">

                        <i class="bi bi-grid"></i>

                    </div>


                    <div>

                        <div class="activity-stat-label">

                            Active Modules

                        </div>


                        <div class="activity-stat-value">

                            <?php
                            echo $active_modules;
                            ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>



        <!-- =================================================
             ACTIVITY HISTORY
        ================================================== -->

        <div class="activity-card">


            <div class="activity-card-body">


                <!-- SECTION HEADER -->

                <div class="section-header">


                    <div class="section-header-icon">

                        <i class="bi bi-list-check"></i>

                    </div>


                    <div>

                        <h6>Recent Activity</h6>

                        <small>
                            Your latest actions across the resident portal
                        </small>

                    </div>

                </div>



                <?php
                if (
                    $logs &&
                    $logs->num_rows > 0
                ):
                ?>


                    <div class="activity-timeline">


                        <?php
                        while (
                            $log = $logs->fetch_assoc()
                        ):
                        ?>


                            <?php

                            $module = strtolower(
                                trim($log['module'] ?? '')
                            );


                            /* DEFAULT */

                            $icon = 'bi-activity';

                            $icon_class =
                                'module-default';


                            /* COMPLAINTS */

                            if (
                                $module == 'complaints'
                                ||
                                $module == 'complaint'
                            ) {

                                $icon =
                                    'bi-chat-left-text';

                                $icon_class =
                                    'module-complaints';
                            }


                            /* MAINTENANCE */

                            elseif (
                                $module == 'maintenance'
                            ) {

                                $icon =
                                    'bi-tools';

                                $icon_class =
                                    'module-maintenance';
                            }


                            /* EMERGENCY */

                            elseif (
                                $module == 'emergency'
                            ) {

                                $icon =
                                    'bi-exclamation-triangle';

                                $icon_class =
                                    'module-emergency';
                            }


                            /* PROFILE */

                            elseif (
                                $module == 'profile'
                            ) {

                                $icon =
                                    'bi-person';

                                $icon_class =
                                    'module-profile';
                            }


                            /* RENT */

                            elseif (
                                $module == 'rent'
                            ) {

                                $icon =
                                    'bi-cash-coin';

                                $icon_class =
                                    'module-rent';
                            }


                            /* BILLS */

                            elseif (
                                $module == 'bills'
                                ||
                                $module == 'bill'
                            ) {

                                $icon =
                                    'bi-lightning-charge';

                                $icon_class =
                                    'module-bills';
                            }

                            ?>


                            <div class="activity-item">


                                <!-- ICON -->

                                <div class="
                                    activity-icon
                                    <?php
                                    echo $icon_class;
                                    ?>
                                ">

                                    <i class="
                                        bi
                                        <?php
                                        echo $icon;
                                        ?>
                                    "></i>

                                </div>



                                <!-- CONTENT -->

                                <div class="activity-content">


                                    <!-- ACTION -->

                                    <div class="activity-action">

                                        <?php
                                        echo htmlspecialchars(
                                            $log['action']
                                        );
                                        ?>

                                    </div>



                                    <!-- META -->

                                    <div class="activity-meta">


                                        <!-- MODULE -->

                                        <span class="module-badge">

                                            <i class="bi bi-tag"></i>

                                            <?php
                                            echo htmlspecialchars(
                                                $log['module']
                                            );
                                            ?>

                                        </span>



                                        <!-- DATE -->

                                        <span class="activity-date">

                                            <i class="bi bi-clock"></i>

                                            <?php
                                            echo date(
                                                'd M Y H:i',
                                                strtotime(
                                                    $log['created_at']
                                                )
                                            );
                                            ?>

                                        </span>


                                    </div>

                                </div>

                            </div>


                        <?php endwhile; ?>


                    </div>


                <?php else: ?>


                    <!-- EMPTY STATE -->

                    <div class="empty-state">


                        <div class="empty-state-icon">

                            <i class="bi bi-inbox"></i>

                        </div>


                        <h6>
                            No Activity Recorded
                        </h6>


                        <p>
                            Your future actions in the resident
                            portal will appear here.
                        </p>


                    </div>


                <?php endif; ?>


            </div>

        </div>

    </div>

</div>


</body>
</html>