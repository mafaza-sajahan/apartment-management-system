<?php
session_start();
date_default_timezone_set('Asia/Colombo');
require '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET RESIDENT INFO WITH UNIT DETAILS
========================================================= */

$resident = $conn->query("
    SELECT
        users.*,
        units.unit_number,
        units.bedrooms,
        units.bathrooms,
        units.rent_amount
    FROM users
    LEFT JOIN units
        ON users.unit_id = units.id
    WHERE users.id = $user_id
")->fetch_assoc();


/* =========================================================
   GET PENDING RENT
========================================================= */

$pending_rent = $conn->query("
    SELECT *
    FROM rents
    WHERE resident_id = $user_id
      AND status = 'pending'
    ORDER BY due_date ASC
    LIMIT 1
")->fetch_assoc();


/* =========================================================
   GET PENDING BILLS COUNT
========================================================= */

$pending_bills = $conn->query("
    SELECT COUNT(*) AS t
    FROM utility_bills
    WHERE resident_id = $user_id
      AND status = 'pending'
")->fetch_assoc()['t'];


/* =========================================================
   GET LATEST ANNOUNCEMENT
========================================================= */

$latest_announcement = $conn->query("
    SELECT *
    FROM announcements
    ORDER BY created_at DESC
    LIMIT 1
")->fetch_assoc();


/* =========================================================
   GET UNREAD NOTIFICATIONS
========================================================= */

$notifications = $conn->query("
    SELECT *
    FROM notifications
    WHERE user_id = $user_id
      AND is_read = 0
    ORDER BY created_at DESC
");

$notif_count = $notifications->num_rows;


/* =========================================================
   GET RECENT COMPLAINTS
========================================================= */

$complaints = $conn->query("
    SELECT *
    FROM requests
    WHERE resident_id = $user_id
      AND type = 'complaint'
    ORDER BY created_at DESC
    LIMIT 3
");


/* =========================================================
   GET PARKING SLOT
========================================================= */

$parking = $conn->query("
    SELECT *
    FROM parking
    WHERE resident_id = $user_id
")->fetch_assoc();


/* =========================================================
   SAFE DISPLAY VALUES
========================================================= */

$resident_name = $resident['name'] ?? 'Resident';
$unit_number = $resident['unit_number'] ?? 'N/A';
$bedrooms = $resident['bedrooms'] ?? 0;
$bathrooms = $resident['bathrooms'] ?? 0;
$rent_amount = $resident['rent_amount'] ?? 0;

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
        My Dashboard - Apartment Hub
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >


<style>

/* =========================================================
   DASHBOARD PAGE VARIABLES
========================================================= */

:root {
    --peacock: #102F30;
    --peacock-soft: #183F40;
    --peacock-mid: #274746;

    --sage: #627460;
    --sage-dark: #4F6150;
    --sage-light: #DDE5DC;
    --sage-soft: #EEF3ED;

    --latte: #B3A692;
    --latte-dark: #887864;
    --latte-light: #EAE4DB;
    --latte-soft: #F3EFE9;

    --snow: #FAF9F7;
    --white: #FFFFFF;
    --page: #F5F3EF;

    --border: #DDD7CE;

    --text: #102F30;
    --text-medium: #596762;
    --text-light: #8A918C;

    --danger: #A8574F;
    --danger-dark: #8F4740;
    --danger-soft: #F5E4E1;

    --warning: #A27B43;
    --warning-soft: #F5ECDD;
}


/* =========================================================
   PAGE
========================================================= */

body {
    font-family:
        'Inter',
        'Segoe UI',
        sans-serif;
}


/* =========================================================
   WELCOME SECTION
========================================================= */

.welcome-section {
    margin-bottom: 24px;

    display: flex;
    align-items: flex-end;
    justify-content: space-between;

    gap: 20px;
}

.welcome-content h4 {
    margin: 0 0 6px;

    color: var(--peacock);

    font-size: 22px;
    font-weight: 800;

    letter-spacing: -0.5px;
}

.welcome-content p {
    margin: 0;

    color: var(--text-medium);

    font-size: 12px;
}

.welcome-date {
    display: inline-flex;
    align-items: center;

    gap: 7px;

    padding: 9px 13px;

    border:
        1px solid var(--border);

    border-radius: 10px;

    background:
        rgba(255, 255, 255, 0.72);

    color: var(--text-medium);

    font-size: 10px;
    font-weight: 600;
}

.welcome-date i {
    color: var(--sage-dark);
}


/* =========================================================
   SUMMARY CARDS
========================================================= */

.summary-grid {
    margin-bottom: 25px;

    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 14px;
}

.summary-card {
    min-height: 148px;

    padding: 19px;

    position: relative;

    overflow: hidden;

    border:
        1px solid #274746;

    border-radius: 16px;

    background:
        #102F30;

    box-shadow:
        0 8px 22px
        rgba(16, 47, 48, 0.16);

    transition:
        transform 0.25s ease,
        box-shadow 0.25s ease;
}

.summary-card:hover {
    transform:
        translateY(-3px);

    box-shadow:
        0 13px 28px
        rgba(16, 47, 48, 0.21);
}

.summary-card::after {
    content: '';

    position: absolute;

    width: 105px;
    height: 105px;

    right: -42px;
    bottom: -50px;

    border-radius: 50%;

    background:
        rgba(255, 255, 255, 0.035);
}

.summary-top {
    margin-bottom: 14px;

    display: flex;
    align-items: center;
    justify-content: space-between;
}

.summary-icon {
    width: 38px;
    height: 38px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 11px;

    background: #F7F7F3;

    font-size: 16px;
}

.summary-icon.unit {
    color: var(--latte-dark);
}

.summary-icon.rent {
    color: var(--sage-dark);
}

.summary-icon.bills {
    color: var(--warning);
}

.summary-icon.notifications {
    color: #587475;
}

.summary-label {
    margin-bottom: 6px;

    color: #D8DDD8;

    font-size: 9px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.8px;
}

.summary-value {
    position: relative;
    z-index: 1;

    color: #FFFFFF;

    font-size: 21px;
    font-weight: 800;

    line-height: 1.15;

    letter-spacing: -0.4px;
}

.summary-sub {
    position: relative;
    z-index: 1;

    margin-top: 5px;

    color:
        rgba(216, 221, 216, 0.65);

    font-size: 10px;
}


/* =========================================================
   CONTENT CARDS
========================================================= */

.content-card {
    overflow: hidden;

    border:
        1px solid var(--border);

    border-radius: 16px;

    background:
        rgba(255, 255, 255, 0.90);

    box-shadow:
        0 8px 24px
        rgba(16, 47, 48, 0.06);
}

.content-card-body {
    padding: 22px;
}

.card-heading {
    margin-bottom: 17px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;
}

.card-heading h6 {
    margin: 0;

    display: flex;
    align-items: center;

    gap: 8px;

    color: var(--peacock);

    font-size: 13px;
    font-weight: 800;
}

.card-heading h6 i {
    color: var(--sage-dark);
}

.section-link {
    display: inline-flex;
    align-items: center;

    gap: 5px;

    color: var(--sage-dark);

    font-size: 10px;
    font-weight: 700;

    text-decoration: none;
}

.section-link:hover {
    color: var(--peacock);
}


/* =========================================================
   LATEST ANNOUNCEMENT
========================================================= */

.announcement-card {
    margin-bottom: 16px;

    padding: 18px 19px;

    display: flex;
    align-items: flex-start;

    gap: 14px;

    border:
        1px solid #D8CCBC;

    border-radius: 15px;

    background:
        linear-gradient(
            135deg,
            #F3EFE9,
            #FAF7F2
        );

    box-shadow:
        0 6px 18px
        rgba(136, 120, 100, 0.06);
}

.announcement-icon {
    width: 42px;
    height: 42px;

    min-width: 42px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 12px;

    background: var(--latte);

    color: var(--peacock);

    font-size: 17px;
}

.announcement-content {
    min-width: 0;
}

.announcement-label {
    margin-bottom: 4px;

    color: var(--latte-dark);

    font-size: 9px;
    font-weight: 800;

    text-transform: uppercase;

    letter-spacing: 0.8px;
}

.announcement-title {
    margin-bottom: 4px;

    color: var(--peacock);

    font-size: 13px;
    font-weight: 750;
}

.announcement-message {
    color: var(--text-medium);

    font-size: 11px;

    line-height: 1.6;
}


/* =========================================================
   RENT ALERT
========================================================= */

.rent-alert {
    margin-bottom: 20px;

    padding: 18px 19px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 18px;

    border:
        1px solid #D5DED3;

    border-radius: 15px;

    background:
        linear-gradient(
            135deg,
            var(--sage-soft),
            #F7FAF6
        );
}

.rent-alert-left {
    display: flex;
    align-items: center;

    gap: 13px;
}

.rent-alert-icon {
    width: 43px;
    height: 43px;

    min-width: 43px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 12px;

    background: var(--sage-dark);

    color: #FFFFFF;

    font-size: 17px;
}

.rent-alert-title {
    color: var(--peacock);

    font-size: 13px;
    font-weight: 750;
}

.rent-alert-text {
    margin-top: 4px;

    color: var(--text-medium);

    font-size: 10px;
}

.rent-details-btn {
    padding: 8px 13px;

    flex-shrink: 0;

    border: none;

    border-radius: 9px;

    background: var(--peacock);

    color: #FFFFFF;

    font-size: 10px;
    font-weight: 700;

    text-decoration: none;

    transition:
        transform 0.2s ease,
        background 0.2s ease;
}

.rent-details-btn:hover {
    transform: translateY(-1px);

    background: var(--peacock-soft);

    color: #FFFFFF;
}


/* =========================================================
   NOTIFICATIONS
========================================================= */

.notification-item {
    margin-bottom: 9px;

    padding: 13px 14px;

    display: flex;
    align-items: flex-start;

    gap: 11px;

    border:
        1px solid #D5DED3;

    border-radius: 11px;

    background: var(--sage-soft);
}

.notification-item:last-of-type {
    margin-bottom: 13px;
}

.notification-dot {
    width: 29px;
    height: 29px;

    min-width: 29px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 9px;

    background: #FFFFFF;

    color: var(--sage-dark);

    font-size: 12px;
}

.notification-message {
    color: var(--peacock);

    font-size: 11px;

    line-height: 1.5;
}

.notification-date {
    margin-top: 4px;

    color: var(--text-light);

    font-size: 9px;
}


/* =========================================================
   COMPLAINT ITEMS
========================================================= */

.complaint-item {
    margin-bottom: 10px;

    padding: 14px 15px;

    border:
        1px solid #E3DED6;

    border-left:
        4px solid var(--latte);

    border-radius: 11px;

    background: #FAF9F7;
}

.complaint-item:last-child {
    margin-bottom: 0;
}

.complaint-title {
    color: var(--peacock);

    font-size: 11px;
    font-weight: 750;
}

.complaint-description {
    margin-top: 4px;

    color: var(--text-medium);

    font-size: 10px;

    line-height: 1.5;
}

.status-badge {
    margin-top: 8px;

    padding: 4px 9px;

    display: inline-flex;

    align-items: center;

    border-radius: 20px;

    font-size: 9px;
    font-weight: 700;
}

.status-pending {
    background: var(--warning-soft);

    color: var(--warning);
}

.status-progress {
    background: #E4ECEB;

    color: #587475;
}

.status-completed {
    background: var(--sage-soft);

    color: var(--sage-dark);
}


/* =========================================================
   EMPTY STATE
========================================================= */

.empty-state {
    padding: 25px 15px;

    text-align: center;

    color: var(--text-light);

    font-size: 10px;
}

.empty-state i {
    margin-bottom: 8px;

    display: block;

    color: var(--latte);

    font-size: 24px;
}


/* =========================================================
   EMERGENCY CARD
========================================================= */

.emergency-card {
    overflow: hidden;

    border:
        1px solid #7D4641;

    border-radius: 16px;

    background:
        linear-gradient(
            145deg,
            #713F3A,
            #8F4740
        );

    box-shadow:
        0 10px 28px
        rgba(143, 71, 64, 0.18);
}

.emergency-body {
    padding: 23px;

    text-align: center;
}

.emergency-icon {
    width: 54px;
    height: 54px;

    margin: 0 auto 13px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 15px;

    background:
        rgba(255, 255, 255, 0.12);

    border:
        1px solid
        rgba(255, 255, 255, 0.12);

    color: #FFFFFF;

    font-size: 22px;
}

.emergency-title {
    margin-bottom: 6px;

    color: #FFFFFF;

    font-size: 14px;
    font-weight: 800;
}

.emergency-text {
    margin-bottom: 15px;

    color:
        rgba(255, 255, 255, 0.65);

    font-size: 10px;
}

.emergency-btn {
    width: 100%;

    min-height: 42px;

    border: none;

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--danger-dark);

    font-size: 10px;
    font-weight: 800;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease;
}

.emergency-btn:hover {
    transform: translateY(-2px);

    box-shadow:
        0 8px 20px
        rgba(0, 0, 0, 0.15);
}


/* =========================================================
   PARKING
========================================================= */

.parking-display {
    padding: 21px;

    text-align: center;

    border-radius: 13px;

    background:
        linear-gradient(
            145deg,
            var(--peacock),
            var(--peacock-mid)
        );
}

.parking-icon {
    margin-bottom: 8px;

    color: var(--latte);

    font-size: 27px;
}

.parking-slot {
    color: #FFFFFF;

    font-size: 21px;
    font-weight: 800;
}

.parking-label {
    margin-top: 4px;

    color:
        rgba(221, 229, 220, 0.66);

    font-size: 9px;
}


/* =========================================================
   QUICK ACTIONS
========================================================= */

.quick-actions {
    display: grid;

    gap: 8px;
}

.quick-action {
    min-height: 42px;

    padding: 10px 12px;

    display: flex;
    align-items: center;

    gap: 10px;

    border:
        1px solid var(--border);

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--peacock);

    font-size: 10px;
    font-weight: 700;

    text-decoration: none;

    transition:
        transform 0.2s ease,
        border-color 0.2s ease,
        background 0.2s ease;
}

.quick-action:hover {
    transform: translateX(2px);

    border-color: #C8D2C6;

    background: var(--sage-soft);

    color: var(--peacock);
}

.quick-action-icon {
    width: 28px;
    height: 28px;

    min-width: 28px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 8px;

    background: var(--sage-soft);

    color: var(--sage-dark);

    font-size: 12px;
}

.quick-action:nth-child(2) .quick-action-icon {
    background: var(--latte-soft);

    color: var(--latte-dark);
}

.quick-action:nth-child(3) .quick-action-icon {
    background: var(--warning-soft);

    color: var(--warning);
}

.quick-action:nth-child(4) .quick-action-icon {
    background: #E4ECEB;

    color: #587475;
}

.quick-action:nth-child(5) .quick-action-icon {
    background: var(--sage-soft);

    color: var(--sage-dark);
}

.quick-action-arrow {
    margin-left: auto;

    color: var(--text-light);

    font-size: 10px;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1199px) {

    .summary-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}


@media (max-width: 767px) {

    .welcome-section {
        align-items: flex-start;

        flex-direction: column;
    }

    .summary-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .summary-card {
        min-height: 140px;
    }

    .rent-alert {
        align-items: flex-start;

        flex-direction: column;
    }

    .rent-details-btn {
        width: 100%;

        text-align: center;
    }
}


@media (max-width: 520px) {

    .summary-grid {
        grid-template-columns: 1fr;
    }

    .welcome-content h4 {
        font-size: 19px;
    }

    .content-card-body {
        padding: 17px;
    }

    .announcement-card {
        padding: 15px;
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
            My Dashboard
        </h5>


        <div class="user-info">

            <div class="user-details">

                <div class="user-name">
                    <?php
                    echo htmlspecialchars($resident_name);
                    ?>
                </div>

                <div class="user-role">
                    Unit
                    <?php
                    echo htmlspecialchars($unit_number);
                    ?>
                </div>

            </div>


            <div class="user-avatar">

                <?php
                echo strtoupper(
                    substr(
                        $resident_name,
                        0,
                        1
                    )
                );
                ?>

            </div>

        </div>

    </div>


    <!-- =====================================================
         PAGE BODY
    ====================================================== -->

    <div class="page-body">


        <!-- =================================================
             WELCOME
        ================================================== -->

        <div class="welcome-section">

            <div class="welcome-content">

                <h4>
                    Welcome,
                    <?php
                    echo htmlspecialchars($resident_name);
                    ?>
                </h4>

                <p>
                    Apartment Hub · Unit
                    <?php
                    echo htmlspecialchars($unit_number);
                    ?>
                </p>

            </div>


            <div class="welcome-date">

                <i class="bi bi-calendar3"></i>

                <?php
                echo date('l, d M Y');
                ?>

            </div>

        </div>


        <!-- =================================================
             SUMMARY CARDS
        ================================================== -->

        <div class="summary-grid">


            <!-- MY UNIT -->
            <div class="summary-card">

                <div class="summary-top">

                    <div class="summary-icon unit">
                        <i class="bi bi-house-door"></i>
                    </div>

                </div>

                <div class="summary-label">
                    My Unit
                </div>

                <div class="summary-value">
                    Unit
                    <?php
                    echo htmlspecialchars($unit_number);
                    ?>
                </div>

                <div class="summary-sub">

                    <?php echo (int)$bedrooms; ?>
                    bed ·
                    <?php echo (int)$bathrooms; ?>
                    bath

                </div>

            </div>


            <!-- MONTHLY RENT -->
            <div class="summary-card">

                <div class="summary-top">

                    <div class="summary-icon rent">
                        <i class="bi bi-cash-stack"></i>
                    </div>

                </div>

                <div class="summary-label">
                    Monthly Rent
                </div>

                <div class="summary-value">

                    Rs.
                    <?php
                    echo number_format(
                        (float)$rent_amount
                    );
                    ?>

                </div>

                <div class="summary-sub">
                    Due: 30th every month
                </div>

            </div>


            <!-- PENDING BILLS -->
            <div class="summary-card">

                <div class="summary-top">

                    <div class="summary-icon bills">
                        <i class="bi bi-receipt"></i>
                    </div>

                </div>

                <div class="summary-label">
                    Pending Bills
                </div>

                <div class="summary-value">

                    <?php
                    echo (int)$pending_bills;
                    ?>

                </div>

                <div class="summary-sub">
                    utility bills unpaid
                </div>

            </div>


            <!-- NOTIFICATIONS -->
            <div class="summary-card">

                <div class="summary-top">

                    <div class="summary-icon notifications">
                        <i class="bi bi-bell"></i>
                    </div>

                </div>

                <div class="summary-label">
                    Notifications
                </div>

                <div class="summary-value">

                    <?php
                    echo (int)$notif_count;
                    ?>

                </div>

                <div class="summary-sub">
                    unread messages
                </div>

            </div>


        </div>


        <!-- =================================================
             MAIN GRID
        ================================================== -->

        <div class="row g-4">


            <!-- =================================================
                 LEFT COLUMN
            ================================================== -->

            <div class="col-xl-8">


                <!-- =============================================
                     LATEST ANNOUNCEMENT
                ============================================== -->

                <?php if ($latest_announcement): ?>

                    <div class="announcement-card">

                        <div class="announcement-icon">
                            <i class="bi bi-megaphone"></i>
                        </div>


                        <div class="announcement-content">

                            <div class="announcement-label">
                                Latest Announcement
                            </div>

                            <div class="announcement-title">

                                <?php
                                echo htmlspecialchars(
                                    $latest_announcement['title']
                                );
                                ?>

                            </div>

                            <div class="announcement-message">

                                <?php
                                $announcement_message =
                                    $latest_announcement['message'];

                                echo htmlspecialchars(
                                    strlen($announcement_message) > 120
                                        ? substr(
                                            $announcement_message,
                                            0,
                                            120
                                        ) . '...'
                                        : $announcement_message
                                );
                                ?>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>


                <!-- =============================================
                     PENDING RENT
                ============================================== -->

                <?php if ($pending_rent): ?>

                    <div class="rent-alert">

                        <div class="rent-alert-left">

                            <div class="rent-alert-icon">
                                <i class="bi bi-calendar-check"></i>
                            </div>


                            <div>

                                <div class="rent-alert-title">
                                    Rent Payment Due
                                </div>

                                <div class="rent-alert-text">

                                    Rs.
                                    <?php
                                    echo number_format(
                                        (float)$pending_rent['amount']
                                    );
                                    ?>

                                    due on

                                    <?php
                                    echo date(
                                        'd M Y',
                                        strtotime(
                                            $pending_rent['due_date']
                                        )
                                    );
                                    ?>

                                </div>

                            </div>

                        </div>


                        <a
                            href="rent.php"
                            class="rent-details-btn"
                        >
                            View Details
                        </a>

                    </div>

                <?php endif; ?>


                <!-- =============================================
                     NOTIFICATIONS
                ============================================== -->

                <?php if ($notif_count > 0): ?>

                    <div class="content-card mb-4">

                        <div class="content-card-body">


                            <div class="card-heading">

                                <h6>

                                    <i class="bi bi-bell"></i>

                                    New Notifications

                                </h6>


                                <a
                                    href="notifications.php"
                                    class="section-link"
                                >

                                    View all

                                    <i class="bi bi-arrow-right"></i>

                                </a>

                            </div>


                            <?php

                            $notifications->data_seek(0);

                            while (
                                $n =
                                $notifications->fetch_assoc()
                            ):

                            ?>

                                <div class="notification-item">

                                    <div class="notification-dot">

                                        <i class="bi bi-bell-fill"></i>

                                    </div>


                                    <div>

                                        <div class="notification-message">

                                            <?php
                                            echo htmlspecialchars(
                                                $n['message']
                                            );
                                            ?>

                                        </div>

                                        <div class="notification-date">

                                            <?php
                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $n['created_at']
                                                )
                                            );
                                            ?>

                                        </div>

                                    </div>

                                </div>

                            <?php endwhile; ?>


                        </div>

                    </div>

                <?php endif; ?>


                <!-- =============================================
                     RECENT COMPLAINTS
                ============================================== -->

                <div class="content-card">

                    <div class="content-card-body">


                        <div class="card-heading">

                            <h6>

                                <i class="bi bi-chat-left-text"></i>

                                My Recent Complaints

                            </h6>


                            <a
                                href="complaints.php"
                                class="section-link"
                            >

                                View all

                                <i class="bi bi-arrow-right"></i>

                            </a>

                        </div>


                        <?php if ($complaints->num_rows > 0): ?>


                            <?php
                            while (
                                $c =
                                $complaints->fetch_assoc()
                            ):
                            ?>

                                <?php

                                $status =
                                    strtolower(
                                        trim(
                                            $c['status']
                                        )
                                    );

                                if ($status === 'completed') {

                                    $status_class =
                                        'status-completed';

                                } elseif (
                                    $status === 'in progress'
                                ) {

                                    $status_class =
                                        'status-progress';

                                } else {

                                    $status_class =
                                        'status-pending';
                                }

                                ?>


                                <div class="complaint-item">

                                    <div class="complaint-title">

                                        <?php
                                        echo htmlspecialchars(
                                            $c['title']
                                        );
                                        ?>

                                    </div>


                                    <div class="complaint-description">

                                        <?php

                                        $description =
                                            $c['description'];

                                        echo htmlspecialchars(
                                            strlen($description) > 90
                                                ? substr(
                                                    $description,
                                                    0,
                                                    90
                                                ) . '...'
                                                : $description
                                        );

                                        ?>

                                    </div>


                                    <span
                                        class="status-badge
                                        <?php
                                        echo $status_class;
                                        ?>"
                                    >

                                        <?php
                                        echo htmlspecialchars(
                                            ucfirst(
                                                $c['status']
                                            )
                                        );
                                        ?>

                                    </span>

                                </div>


                            <?php endwhile; ?>


                        <?php else: ?>


                            <div class="empty-state">

                                <i class="bi bi-chat-square-text"></i>

                                No complaints submitted yet.

                            </div>


                        <?php endif; ?>


                    </div>

                </div>


            </div>


            <!-- =================================================
                 RIGHT COLUMN
            ================================================== -->

            <div class="col-xl-4">


                <!-- =============================================
                     EMERGENCY
                ============================================== -->

                <div class="emergency-card mb-4">

                    <div class="emergency-body">


                        <div class="emergency-icon">

                            <i class="bi bi-exclamation-triangle-fill"></i>

                        </div>


                        <div class="emergency-title">
                            Emergency Alert
                        </div>


                        <div class="emergency-text">
                            Press only in case of a genuine emergency.
                        </div>


                        <button
                            type="button"
                            onclick="sendEmergency()"
                            class="emergency-btn"
                        >

                            <i class="bi bi-broadcast me-1"></i>

                            Send Emergency Alert

                        </button>


                    </div>

                </div>


                <!-- =============================================
                     PARKING
                ============================================== -->

                <div class="content-card mb-4">

                    <div class="content-card-body">


                        <div class="card-heading">

                            <h6>

                                <i class="bi bi-p-circle"></i>

                                My Parking

                            </h6>

                        </div>


                        <?php if ($parking): ?>


                            <div class="parking-display">

                                <div class="parking-icon">

                                    <i class="bi bi-car-front"></i>

                                </div>


                                <div class="parking-slot">

                                    <?php
                                    echo htmlspecialchars(
                                        $parking['slot_number']
                                    );
                                    ?>

                                </div>


                                <div class="parking-label">
                                    Your assigned slot
                                </div>

                            </div>


                        <?php else: ?>


                            <div class="empty-state">

                                <i class="bi bi-p-circle"></i>

                                No parking slot assigned yet.

                            </div>


                        <?php endif; ?>


                    </div>

                </div>


                <!-- =============================================
                     QUICK ACTIONS
                ============================================== -->

                <div class="content-card">

                    <div class="content-card-body">


                        <div class="card-heading">

                            <h6>

                                <i class="bi bi-lightning-charge"></i>

                                Quick Actions

                            </h6>

                        </div>


                        <div class="quick-actions">


                            <a
                                href="rent.php"
                                class="quick-action"
                            >

                                <span class="quick-action-icon">

                                    <i class="bi bi-cash-stack"></i>

                                </span>

                                View My Rent

                                <i class="bi bi-chevron-right quick-action-arrow"></i>

                            </a>


                            <a
                                href="bills.php"
                                class="quick-action"
                            >

                                <span class="quick-action-icon">

                                    <i class="bi bi-receipt"></i>

                                </span>

                                View My Bills

                                <i class="bi bi-chevron-right quick-action-arrow"></i>

                            </a>


                            <a
                                href="complaints.php"
                                class="quick-action"
                            >

                                <span class="quick-action-icon">

                                    <i class="bi bi-chat-left-text"></i>

                                </span>

                                Submit Complaint

                                <i class="bi bi-chevron-right quick-action-arrow"></i>

                            </a>


                            <a
                                href="maintenance.php"
                                class="quick-action"
                            >

                                <span class="quick-action-icon">

                                    <i class="bi bi-tools"></i>

                                </span>

                                Maintenance Request

                                <i class="bi bi-chevron-right quick-action-arrow"></i>

                            </a>


                            <a
                                href="notifications.php"
                                class="quick-action"
                            >

                                <span class="quick-action-icon">

                                    <i class="bi bi-bell"></i>

                                </span>

                                Notifications

                                <i class="bi bi-chevron-right quick-action-arrow"></i>

                            </a>


                        </div>


                    </div>

                </div>


            </div>


        </div>


    </div>

</div>


<script>

function sendEmergency() {

    if (
        confirm(
            'Are you sure you want to send an EMERGENCY ALERT to the admin?'
        )
    ) {

        fetch(
            'send_emergency.php',
            {
                method: 'POST',

                headers: {
                    'Content-Type':
                        'application/x-www-form-urlencoded'
                },

                body: 'send=1'
            }
        )

        .then(response => response.json())

        .then(data => {

            if (data.success) {

                alert(
                    'Emergency alert sent! Admin has been notified.'
                );

            } else {

                alert(
                    data.message ||
                    'Unable to send emergency alert.'
                );
            }
        })

        .catch(() => {

            alert(
                'Unable to send emergency alert. Please try again.'
            );
        });
    }
}

</script>


</body>

</html>