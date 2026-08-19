<?php
session_start();
require '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}


/* =========================================================
   GET ANNOUNCEMENTS
========================================================= */

$announcements = $conn->query("
    SELECT *
    FROM announcements
    ORDER BY created_at DESC
");


/* =========================================================
   STATISTICS
========================================================= */

$total_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM announcements
");

$total_announcements =
    $total_result->fetch_assoc()['total'];


$important_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM announcements
    WHERE priority = 'important'
");

$important_announcements =
    $important_result->fetch_assoc()['total'];


$urgent_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM announcements
    WHERE priority = 'urgent'
");

$urgent_announcements =
    $urgent_result->fetch_assoc()['total'];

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
        Announcements - Apartment Hub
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

        .announcements-page {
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

        .announcement-stat-card {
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

        .announcement-stat-card:hover {
            transform: translateY(-4px);

            box-shadow:
                0 14px 28px rgba(14, 27, 72, 0.16);
        }

        .announcement-stat-icon {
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

        .announcement-stat-label {
            color: #D9E0DA;

            font-size: 11px;
            font-weight: 700;

            text-transform: uppercase;
            letter-spacing: 0.8px;

            margin-bottom: 6px;
        }

        .announcement-stat-value {
            color: #ffffff;

            font-size: 25px;
            font-weight: 750;

            line-height: 1.2;
        }


        /* =====================================================
           MAIN CONTENT CARD
        ===================================================== */

        .announcements-card {
            background: #ffffff;

            border: none;

            border-radius: 18px;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.08);

            overflow: hidden;
        }

        .announcements-card-body {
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
           ANNOUNCEMENT ITEM
        ===================================================== */

        .announcement-item {
            background: #F7F5F0;

            border-radius: 15px;

            padding: 18px;

            margin-bottom: 15px;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .announcement-item:hover {
            transform: translateX(3px);

            box-shadow:
                0 7px 18px rgba(14, 27, 72, 0.08);
        }


        /* PRIORITY BORDERS */

        .announcement-normal {
            border-left: 4px solid #4F6259;
        }

        .announcement-important {
            border-left: 4px solid #B89F7A;
        }

        .announcement-urgent {
            border-left: 4px solid #8A5A5A;
        }


        /* =====================================================
           ANNOUNCEMENT TOP
        ===================================================== */

        .announcement-top {
            display: flex;

            justify-content: space-between;

            align-items: flex-start;

            gap: 15px;
        }

        .announcement-main {
            flex: 1;
        }

        .announcement-title-row {
            display: flex;

            align-items: center;

            gap: 9px;

            flex-wrap: wrap;

            margin-bottom: 7px;
        }

        .announcement-title {
            color: #0E1B48;

            font-size: 15px;

            font-weight: 750;
        }


        /* =====================================================
           PRIORITY BADGES
        ===================================================== */

        .priority-badge {
            display: inline-flex;

            align-items: center;

            gap: 5px;

            padding: 5px 10px;

            border-radius: 20px;

            font-size: 10px;

            font-weight: 700;

            white-space: nowrap;
        }


        /* NORMAL */

        .priority-normal {
            background: #DCE6DE;
            color: #3F594A;
        }


        /* IMPORTANT */

        .priority-important {
            background: #E6DED3;
            color: #75604D;
        }


        /* URGENT */

        .priority-urgent {
            background: #E8D5D5;
            color: #7A4545;
        }


        /* =====================================================
           MESSAGE
        ===================================================== */

        .announcement-message {
            color: #5F6F78;

            font-size: 13px;

            line-height: 1.7;

            margin-bottom: 10px;
        }


        /* =====================================================
           DATE
        ===================================================== */

        .announcement-date {
            display: flex;

            align-items: center;

            gap: 6px;

            color: #8A9891;

            font-size: 11px;
        }


        /* =====================================================
           PRIORITY ICON BOX
        ===================================================== */

        .priority-icon-box {
            width: 45px;
            height: 45px;

            border-radius: 13px;

            display: flex;

            align-items: center;

            justify-content: center;

            flex-shrink: 0;

            font-size: 19px;
        }


        .priority-icon-normal {
            background: #DCE6DE;
            color: #3F594A;
        }


        .priority-icon-important {
            background: #E6DED3;
            color: #75604D;
        }


        .priority-icon-urgent {
            background: #E8D5D5;
            color: #7A4545;
        }


        /* =====================================================
           EMPTY STATE
        ===================================================== */

        .empty-state {
            text-align: center;

            padding: 55px 20px;

            color: #87939A;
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

            .announcements-page {
                padding: 18px;
            }

            .page-heading h2 {
                font-size: 23px;
            }

            .announcement-stat-card {
                min-height: 115px;
            }

            .announcement-top {
                gap: 10px;
            }

            .priority-icon-box {
                width: 40px;
                height: 40px;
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

            <i class="bi bi-megaphone me-2"></i>

            Announcements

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

    <div class="announcements-page">


        <!-- PAGE HEADING -->

        <div class="page-heading">

            <h2> Announcements</h2>

            <p>
                Stay updated with important apartment
                notices and building information.
            </p>

        </div>



        <!-- =================================================
             STAT CARDS
        ================================================== -->

        <div class="row g-3 mb-4">


            <!-- TOTAL -->

            <div class="col-lg-4 col-md-6">

                <div class="announcement-stat-card">

                    <div class="announcement-stat-icon">

                        <i class="bi bi-megaphone"></i>

                    </div>


                    <div>

                        <div class="announcement-stat-label">

                            Total Announcements

                        </div>


                        <div class="announcement-stat-value">

                            <?php
                            echo $total_announcements;
                            ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- IMPORTANT -->

            <div class="col-lg-4 col-md-6">

                <div class="announcement-stat-card">

                    <div class="announcement-stat-icon">

                        <i class="bi bi-exclamation-circle"></i>

                    </div>


                    <div>

                        <div class="announcement-stat-label">

                            Important Notices

                        </div>


                        <div class="announcement-stat-value">

                            <?php
                            echo $important_announcements;
                            ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- URGENT -->

            <div class="col-lg-4 col-md-6">

                <div class="announcement-stat-card">

                    <div class="announcement-stat-icon">

                        <i class="bi bi-exclamation-triangle"></i>

                    </div>


                    <div>

                        <div class="announcement-stat-label">

                            Urgent Notices

                        </div>


                        <div class="announcement-stat-value">

                            <?php
                            echo $urgent_announcements;
                            ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>



        <!-- =================================================
             ANNOUNCEMENTS LIST
        ================================================== -->

        <div class="announcements-card">


            <div class="announcements-card-body">


                <!-- HEADER -->

                <div class="section-header">


                    <div class="section-header-icon">

                        <i class="bi bi-building"></i>

                    </div>


                    <div>

                        <h6>Latest Announcements</h6>

                        <small>
                            Notices posted by apartment management
                        </small>

                    </div>

                </div>



                <?php
                if (
                    $announcements &&
                    $announcements->num_rows > 0
                ):
                ?>


                    <?php
                    while (
                        $a =
                        $announcements->fetch_assoc()
                    ):
                    ?>


                        <?php

                        $priority =
                            strtolower(
                                trim($a['priority'])
                            );


                        /* DEFAULT NORMAL */

                        $item_class =
                            'announcement-normal';

                        $badge_class =
                            'priority-normal';

                        $icon_class =
                            'priority-icon-normal';

                        $icon =
                            'bi-info-circle';


                        /* IMPORTANT */

                        if ($priority == 'important') {

                            $item_class =
                                'announcement-important';

                            $badge_class =
                                'priority-important';

                            $icon_class =
                                'priority-icon-important';

                            $icon =
                                'bi-exclamation-circle';
                        }


                        /* URGENT */

                        elseif ($priority == 'urgent') {

                            $item_class =
                                'announcement-urgent';

                            $badge_class =
                                'priority-urgent';

                            $icon_class =
                                'priority-icon-urgent';

                            $icon =
                                'bi-exclamation-triangle';
                        }

                        ?>


                        <div class="
                            announcement-item
                            <?php echo $item_class; ?>
                        ">


                            <div class="announcement-top">


                                <!-- MAIN CONTENT -->

                                <div class="announcement-main">


                                    <!-- TITLE + BADGE -->

                                    <div class="
                                        announcement-title-row
                                    ">


                                        <span class="
                                            announcement-title
                                        ">

                                            <?php
                                            echo htmlspecialchars(
                                                $a['title']
                                            );
                                            ?>

                                        </span>



                                        <span class="
                                            priority-badge
                                            <?php
                                            echo $badge_class;
                                            ?>
                                        ">

                                            <i class="
                                                bi
                                                <?php
                                                echo $icon;
                                                ?>
                                            "></i>


                                            <?php
                                            echo ucfirst(
                                                $priority
                                            );
                                            ?>

                                        </span>


                                    </div>



                                    <!-- MESSAGE -->

                                    <div class="
                                        announcement-message
                                    ">

                                        <?php
                                        echo nl2br(
                                            htmlspecialchars(
                                                $a['message']
                                            )
                                        );
                                        ?>

                                    </div>



                                    <!-- DATE -->

                                    <div class="
                                        announcement-date
                                    ">

                                        <i class="
                                            bi
                                            bi-calendar3
                                        "></i>

                                        Posted

                                        <?php
                                        echo date(
                                            'd M Y · H:i',
                                            strtotime(
                                                $a['created_at']
                                            )
                                        );
                                        ?>

                                    </div>


                                </div>



                                <!-- PRIORITY ICON -->

                                <div class="
                                    priority-icon-box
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


                            </div>

                        </div>


                    <?php endwhile; ?>


                <?php else: ?>


                    <!-- EMPTY STATE -->

                    <div class="empty-state">


                        <div class="empty-state-icon">

                            <i class="bi bi-megaphone"></i>

                        </div>


                        <h6>
                            No Announcements Yet
                        </h6>


                        <p>
                            New building announcements
                            will appear here.
                        </p>


                    </div>


                <?php endif; ?>


            </div>

        </div>

    </div>

</div>


</body>

</html>