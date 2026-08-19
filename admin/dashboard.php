<?php
session_start();
require '../db.php';


$admin_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
SELECT COUNT(*) AS total
FROM notifications
WHERE user_id=?
AND is_read=0
");

$stmt->bind_param("i",$admin_id);
$stmt->execute();

$count = $stmt->get_result()->fetch_assoc();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

/* =========================================================
   SAFE HELPER
========================================================= */
function getCount($conn, $sql) {
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        return (int)($row['t'] ?? 0);
    }

    return 0;
}

function getAmount($conn, $sql) {
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        return (float)($row['t'] ?? 0);
    }

    return 0;
}

/* =========================================================
   RESIDENTS & UNITS
========================================================= */
$current_residents = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM users
     WHERE role='resident'
     AND unit_id IS NOT NULL
     AND status='active'"
);

$total_units = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM units"
);

$occupied_units = getCount(
    $conn,
    "SELECT COUNT(DISTINCT unit_id) AS t
     FROM users
     WHERE role='resident'
     AND unit_id IS NOT NULL"
);

$vacant_units = max(0, $total_units - $occupied_units);

/* =========================================================
   BOOKINGS
========================================================= */

$total_bookings = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM bookings"
);

$pending_bookings = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM bookings
     WHERE status='pending'"
);

$awaiting_advance = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM bookings
     WHERE status='awaiting_advance'"
);

$confirmed_bookings = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM bookings
     WHERE status='confirmed'"
);

/* =========================================================
   LEASES
========================================================= */

$total_leases = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM leases"
);

$active_leases = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM leases
     WHERE status='active'"
);

$completed_leases = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM leases
     WHERE status='completed'"
);

$upcoming_leases = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM leases
     WHERE status='upcoming'"
);


/* =========================================================
   RENT
========================================================= */
$rent_collected = getAmount(
    $conn,
    "SELECT SUM(amount) AS t
     FROM rents
     WHERE status='paid'"
);

$pending_rent = getAmount(
    $conn,
    "SELECT SUM(amount) AS t
     FROM rents
     WHERE status='pending'"
);

$overdue_rent = getAmount(
    $conn,
    "SELECT SUM(amount) AS t
     FROM rents
     WHERE status='overdue'"
);

$paid_count = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM rents
     WHERE status='paid'"
);

$pending_count = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM rents
     WHERE status='pending'"
);

$overdue_count = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM rents
     WHERE status='overdue'"
);


/* =========================================================
   UTILITY BILLS
========================================================= */
$total_utility_bills = getAmount(
    $conn,
    "SELECT SUM(amount) AS t
     FROM utility_bills"
);

$pending_bills = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM utility_bills
     WHERE status='pending'"
);


/* =========================================================
   COMPLAINTS
========================================================= */
$pending_complaints = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM requests
     WHERE type='complaint'
     AND status='pending'"
);

$total_complaints = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM requests
     WHERE type='complaint'"
);


/* =========================================================
   MAINTENANCE
========================================================= */
$pending_maintenance = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM requests
     WHERE type='maintenance'
     AND status='pending'"
);


/* =========================================================
   EMERGENCY ALERTS
========================================================= */
$new_emergency = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM emergency_alerts
     WHERE status='new'"
);

$total_emergency = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM emergency_alerts"
);


/* =========================================================
   PARKING
========================================================= */
$assigned_parking = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM parking
     WHERE status='assigned'"
);

$total_parking = getCount(
    $conn,
    "SELECT COUNT(*) AS t
     FROM parking"
);


/* =========================================================
   RECENT ACTIVITY
========================================================= */
$recent_logs = $conn->query(
    "SELECT *
     FROM activity_log
     ORDER BY created_at DESC
     LIMIT 5"
);


/* =========================================================
   RECENT EMERGENCY ALERTS
========================================================= */
$recent_emergency = $conn->query(
    "SELECT
        emergency_alerts.*,
        users.name AS resident_name,
        units.unit_number
     FROM emergency_alerts
     LEFT JOIN users
        ON emergency_alerts.resident_id = users.id
     LEFT JOIN units
        ON users.unit_id = units.id
     WHERE emergency_alerts.status='new'
     ORDER BY emergency_alerts.created_at DESC
     LIMIT 3"
);


/* =========================================================
   ADMIN DETAILS
========================================================= */
$admin_name = $_SESSION['name'] ?? 'Admin';
$admin_initial = strtoupper(substr($admin_name, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Admin Dashboard - Apartment Hub</title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <!-- Chart JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
/* =====================================================
   PROFESSIONAL APARTMENT HUB PALETTE
   Snow White   : #FAF9F7
   Vanilla Latte: #B3A692
   Deep Sage    : #627460
   Peacock      : #102F30
===================================================== */

:root {
    --snow: #FAF9F7;
    --snow-soft: #F5F3EF;

    --latte: #B3A692;
    --latte-light: #EAE4DB;
    --latte-soft: #F3EFE9;

    --sage: #627460;
    --sage-dark: #4F6150;
    --sage-light: #DDE5DC;
    --sage-soft: #EEF3ED;

    --peacock: #102F30;
    --peacock-soft: #183F40;
    --peacock-light: #285556;

    /* Compatibility with your existing classes */
    --navy: #102F30;
    --navy-soft: #183F40;
    --slate: #627460;

    --blue: #627460;
    --blue-light: #82927F;

    --cyan: #527B78;
    --purple: #9A8977;

    --green: #627460;
    --orange: #B08B61;
    --red: #A8574F;

    --page-bg: #F5F3EF;
    --card-bg: #FAF9F7;
    --border: #DDD7CE;

    --text-dark: #102F30;
    --text-medium: #596762;
    --text-light: #8A918C;

    --shadow-sm:
        0 1px 2px rgba(16, 47, 48, 0.03),
        0 5px 18px rgba(16, 47, 48, 0.055);

    --shadow-md:
        0 14px 35px rgba(16, 47, 48, 0.11);
}


/* =====================================================
   GLOBAL
===================================================== */

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;

    background:
        linear-gradient(
            135deg,
            #F5F3EF 0%,
            #FAF9F7 55%,
            #F1EEE8 100%
        );

    color: var(--text-dark);

    font-family:
        Inter,
        "Segoe UI",
        Arial,
        sans-serif;

    overflow-x: hidden;
}

a {
    text-decoration: none;
}


/* =====================================================
   MAIN CONTENT
===================================================== */

.main-content {
    margin-left: 260px;
    min-height: 100vh;

    background:
        linear-gradient(
            135deg,
            #F5F3EF 0%,
            #FAF9F7 55%,
            #F2EFEA 100%
        );

    transition: margin-left 0.3s ease;
}


/* =====================================================
   TOPBAR
===================================================== */

.topbar {
    min-height: 76px;
    padding: 0 30px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    background: rgba(250, 249, 247, 0.96);

    border-bottom: 1px solid var(--border);

    position: sticky;
    top: 0;

    z-index: 900;

    backdrop-filter: blur(14px);

    box-shadow:
        0 4px 18px rgba(16, 47, 48, 0.035);
}

.topbar-left {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
}

.topbar-title {
    margin: 0;

    color: var(--peacock);

    font-size: 18px;
    font-weight: 750;

    display: flex;
    align-items: center;
    gap: 9px;
}

.topbar-title i {
    color: var(--sage);
}


/* =====================================================
   MOBILE MENU BUTTON
===================================================== */

.mobile-menu-btn {
    width: 42px;
    height: 42px;

    border: 1px solid var(--border);
    border-radius: 11px;

    background: var(--snow);
    color: var(--peacock);

    display: none;
    align-items: center;
    justify-content: center;

    font-size: 22px;

    cursor: pointer;

    transition: 0.2s ease;

    flex-shrink: 0;
}

.mobile-menu-btn:hover {
    background: var(--sage-soft);
    color: var(--sage-dark);
    border-color: #C9D4C8;
}


/* =====================================================
   ADMIN INFO
===================================================== */

.admin-info {
    display: flex;
    align-items: center;
    gap: 11px;
}

.admin-text {
    text-align: right;
}

.admin-name {
    color: var(--peacock);
    font-size: 13px;
    font-weight: 700;
}

.admin-role {
    margin-top: 1px;
    color: var(--text-light);
    font-size: 11px;
}

.admin-avatar {
    width: 42px;
    height: 42px;

    border-radius: 12px;

    display: flex;
    align-items: center;
    justify-content: center;

    background:
        linear-gradient(
            135deg,
            var(--sage),
            var(--peacock)
        );

    color: #ffffff;

    font-size: 14px;
    font-weight: 800;

    box-shadow:
        0 7px 18px rgba(16, 47, 48, 0.20);
}


/* =====================================================
   PAGE BODY
===================================================== */

.page-body {
    padding: 30px;
}


/* =====================================================
   WELCOME SECTION
===================================================== */

.welcome-section {
    margin-bottom: 26px;
}

.welcome-title {
    margin: 0 0 6px;

    color: var(--peacock);

    font-size: 27px;
    font-weight: 800;

    letter-spacing: -0.5px;
}

.welcome-subtitle {
    margin: 0;

    color: var(--text-medium);

    font-size: 14px;
}


/* =====================================================
   STAT CARDS
===================================================== */

.stat-card {
    height: 100%;
    min-height: 178px;

    padding: 22px;

    border: 1px solid var(--border);
    border-radius: 18px;

    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #F8F6F2 100%
        );

    position: relative;
    overflow: hidden;

    box-shadow: var(--shadow-sm);

    transition:
        transform 0.25s ease,
        box-shadow 0.25s ease,
        border-color 0.25s ease;
}

.stat-card:hover {
    transform: translateY(-4px);

    box-shadow: var(--shadow-md);

    border-color: #C9C0B4;
}

.stat-card::after {
    content: "";

    width: 95px;
    height: 95px;

    border-radius: 50%;

    position: absolute;

    right: -35px;
    top: -35px;

    background: rgba(98, 116, 96, 0.075);
}

.stat-card-content {
    position: relative;
    z-index: 2;
}

.stat-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}

.stat-icon {
    width: 44px;
    height: 44px;

    border-radius: 12px;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 19px;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease;
}

.stat-card:hover .stat-icon {
    transform: scale(1.04);
}


/* =====================================================
   ICON COLORS
===================================================== */

.icon-blue {
    background: var(--sage-soft);
    color: var(--sage-dark);
}

.icon-purple {
    background: var(--latte-soft);
    color: #897864;
}

.icon-green {
    background: var(--sage-light);
    color: var(--sage-dark);
}

.icon-orange {
    background: #F2E8DC;
    color: #9A744D;
}

.icon-red {
    background: #F5E4E1;
    color: #A8574F;
}

.icon-cyan {
    background: #E2EEEB;
    color: #527B78;
}

.icon-slate {
    background: #E8E4DD;
    color: var(--peacock);
}


/* =====================================================
   STAT TEXT
===================================================== */

.stat-label {
    margin-top: 17px;

    color: var(--text-medium);

    font-size: 11px;
    font-weight: 750;

    text-transform: uppercase;
    letter-spacing: 0.7px;
}

.stat-value {
    margin-top: 5px;

    color: var(--peacock);

    font-size: 27px;
    font-weight: 850;

    line-height: 1.15;

    letter-spacing: -0.5px;

    word-break: break-word;
}

.stat-sub {
    margin-top: 7px;

    color: var(--text-light);

    font-size: 11px;
}


/* =====================================================
   DARK PEACOCK FEATURE CARD
===================================================== */

.stat-card-dark {
    background:
        linear-gradient(
            135deg,
            #102F30 0%,
            #183F40 100%
        );

    border-color: #234A4B;

    box-shadow:
        0 10px 25px rgba(16, 47, 48, 0.16);
}

.stat-card-dark .stat-label {
    color: #C5D0CB;
}

.stat-card-dark .stat-value {
    color: #FAF9F7;
}

.stat-card-dark .stat-sub {
    color: #AEBDB7;
}

.stat-card-dark::after {
    background: rgba(179, 166, 146, 0.11);
}

.stat-card-dark:hover {
    border-color: #52706D;

    box-shadow:
        0 16px 34px rgba(16, 47, 48, 0.24);
}


/* =====================================================
   CONTENT PANELS
===================================================== */

.dashboard-panel {
    height: 100%;

    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #F8F6F2 100%
        );

    border: 1px solid var(--border);
    border-radius: 18px;

    box-shadow: var(--shadow-sm);

    overflow: hidden;

    transition:
        transform 0.25s ease,
        box-shadow 0.25s ease;
}

.dashboard-panel:hover {
    box-shadow: var(--shadow-md);
}

.panel-body {
    padding: 24px;
}

.panel-title {
    margin: 0 0 20px;

    color: var(--peacock);

    font-size: 15px;
    font-weight: 800;

    display: flex;
    align-items: center;
    gap: 9px;
}

.panel-title i {
    color: var(--sage);
}


/* =====================================================
   CHART
===================================================== */

.chart-wrapper {
    position: relative;
    width: 100%;
    min-height: 270px;
}


/* =====================================================
   ACTIVITY
===================================================== */

.activity-item {
    padding: 13px 0;

    border-bottom: 1px solid #EAE5DD;
}

.activity-item:first-of-type {
    padding-top: 0;
}

.activity-item:last-of-type {
    border-bottom: none;
}

.activity-action {
    color: var(--peacock);

    font-size: 12px;
    font-weight: 700;

    line-height: 1.45;
}

.activity-meta {
    margin-top: 4px;

    color: var(--text-light);

    font-size: 11px;
}

.view-all-link {
    margin-top: 10px;

    display: inline-flex;
    align-items: center;
    gap: 5px;

    color: var(--sage-dark);

    font-size: 12px;
    font-weight: 700;
}

.view-all-link:hover {
    color: var(--peacock);
}


/* =====================================================
   QUICK LINKS
===================================================== */

.quick-link {
    min-height: 44px;

    padding: 10px 13px;

    border: 1px solid var(--border);
    border-radius: 11px;

    display: flex;
    align-items: center;
    gap: 10px;

    background: var(--snow);

    color: var(--peacock);

    font-size: 12px;
    font-weight: 700;

    transition: 0.2s ease;
}

.quick-link:hover {
    background: var(--sage-soft);

    border-color: #BFCBBB;

    color: var(--sage-dark);

    transform: translateX(3px);
}

.quick-link i {
    width: 28px;
    height: 28px;

    border-radius: 8px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--sage-light);

    color: var(--sage-dark);

    font-size: 13px;
}


/* =====================================================
   EMERGENCY SECTION
===================================================== */

.emergency-panel {
    margin-top: 24px;

    padding: 24px;

    border-radius: 18px;

    background:
        linear-gradient(
            135deg,
            #102F30 0%,
            #183F40 100%
        );

    box-shadow:
        0 15px 35px rgba(16, 47, 48, 0.20);
}

.emergency-title {
    margin: 0 0 16px;

    color: #FAF9F7;

    font-size: 15px;
    font-weight: 800;

    display: flex;
    align-items: center;
    gap: 9px;
}

.emergency-title i {
    color: #D78B82;
}

.emergency-item {
    padding: 12px 14px;

    margin-bottom: 9px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 12px;

    border:
        1px solid rgba(250, 249, 247, 0.10);

    border-radius: 12px;

    background:
        rgba(250, 249, 247, 0.055);
}

.emergency-item:last-child {
    margin-bottom: 0;
}

.emergency-name {
    color: #FAF9F7;

    font-size: 12px;
    font-weight: 700;
}

.emergency-date {
    margin-top: 3px;

    color: #B8C5BF;

    font-size: 10px;
}

.emergency-view-btn {
    padding: 7px 12px;

    border-radius: 8px;

    background: #A8574F;

    color: #ffffff;

    font-size: 11px;
    font-weight: 700;

    white-space: nowrap;

    transition: 0.2s ease;
}

.emergency-view-btn:hover {
    background: #914941;
    color: #ffffff;

    transform: translateY(-1px);
}


/* =====================================================
   EMPTY STATE
===================================================== */

.empty-state {
    padding: 28px 10px;

    text-align: center;

    color: var(--text-light);

    font-size: 12px;
}


/* =====================================================
   TABLET
===================================================== */

@media (max-width: 991.98px) {

    .main-content {
        margin-left: 0;
    }

    .mobile-menu-btn {
        display: flex;
    }

    .topbar {
        padding: 0 20px;
    }

    .page-body {
        padding: 22px;
    }

    .welcome-title {
        font-size: 24px;
    }
}


/* =====================================================
   MOBILE
===================================================== */

@media (max-width: 767.98px) {

    .topbar {
        min-height: 68px;
        padding: 0 14px;
    }

    .topbar-title {
        font-size: 15px;
    }

    .admin-text {
        display: none;
    }

    .admin-avatar {
        width: 38px;
        height: 38px;
        border-radius: 10px;
    }

    .page-body {
        padding: 18px 14px;
    }

    .welcome-section {
        margin-bottom: 20px;
    }

    .welcome-title {
        font-size: 22px;
    }

    .welcome-subtitle {
        font-size: 13px;
    }

    .stat-card {
        min-height: 160px;
        padding: 18px;
    }

    .stat-value {
        font-size: 23px;
    }

    .panel-body {
        padding: 18px;
    }

    .chart-wrapper {
        min-height: 230px;
    }
}


/* =====================================================
   SMALL MOBILE
===================================================== */

@media (max-width: 420px) {

    .topbar-title span {
        display: none;
    }

    .page-body {
        padding-left: 11px;
        padding-right: 11px;
    }

    .welcome-title {
        font-size: 20px;
    }

    .stat-value {
        font-size: 21px;
    }

    .emergency-item {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>


<!-- =========================================================
     SIDEBAR
========================================================= -->
<?php include 'sidebar.php'; ?>


<!-- =========================================================
     MAIN CONTENT
========================================================= -->
<div class="main-content">


    <!-- =====================================================
         TOPBAR
    ====================================================== -->
    <div class="topbar">

        <div class="topbar-left">

            <!-- Mobile Menu Button -->
            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="topbar-title">
                <i class="bi bi-grid-1x2"></i>
                <span>Dashboard Overview</span>
            </h5>

        </div>



        <!-- Admin Info -->
      <div class="admin-info">

    <a
        href="notifications.php"
        class="btn btn-light position-relative me-3"
        title="Notifications"
    >

        <i class="bi bi-bell fs-5"></i>

        <?php if($count['total']>0): ?>

        <span
            class="position-absolute
            top-0
            start-100
            translate-middle
            badge
            rounded-pill
            bg-danger">

            <?= $count['total'] ?>

        </span>

        <?php endif; ?>

    </a>

    <div class="admin-text">

        <div class="admin-name">
            <?= htmlspecialchars($admin_name); ?>
        </div>

        <div class="admin-role">
            Administrator
        </div>

    </div>

    <div class="admin-avatar">
        <?= htmlspecialchars($admin_initial); ?>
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

            <h1 class="welcome-title">
                Welcome back,
                <?php echo htmlspecialchars($admin_name); ?>
            </h1>

            <p class="welcome-subtitle">
                Here’s what’s happening at Apartment Hub today.
            </p>

        </div>


        <!-- =================================================
             ROW 1 - PROPERTY OVERVIEW
        ================================================== -->
        <div class="row g-3 mb-3">


            <!-- Total Residents -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark ">

                    <div class="stat-card-content">

                        <div class="stat-top">

                            <div class="stat-icon icon-blue">
                                <i class="bi bi-people"></i>
                            </div>

                        </div>

                        <div class="stat-label">
    Current Residents
</div>

<div class="stat-value">
    <?php echo $current_residents; ?>
</div>

<div class="stat-sub">
    currently living
</div>

                    </div>

                </div>

            </div>

            <!-- Total Units -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-purple">
                            <i class="bi bi-buildings"></i>
                        </div>

                        <div class="stat-label">
                            Total Units
                        </div>

                        <div class="stat-value">
                            <?php echo $total_units; ?>
                        </div>

                        <div class="stat-sub">
                            Apartment Hub property
                        </div>

                    </div>

                </div>

            </div>


            <!-- Occupied -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-green">
                            <i class="bi bi-house-check"></i>
                        </div>

                        <div class="stat-label">
                            Occupied Units
                        </div>

                        <div class="stat-value">
                            <?php echo $occupied_units; ?>
                        </div>

                        <div class="stat-sub">
                            currently rented
                        </div>

                    </div>

                </div>

            </div>


            <!-- Vacant -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-orange">
                            <i class="bi bi-house-door"></i>
                        </div>

                        <div class="stat-label">
                            Vacant Units
                        </div>

                        <div class="stat-value">
                            <?php echo $vacant_units; ?>
                        </div>

                        <div class="stat-sub">
                            available now
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- =================================================
     BOOKING OVERVIEW
================================================== -->
<div class="row g-3 mb-3">

    <!-- Total Bookings -->
    <div class="col-xl-3 col-md-6">

        <div class="stat-card stat-card-dark">

            <div class="stat-card-content">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-journal-check"></i>
                </div>

                <div class="stat-label">
                    Total Bookings
                </div>

                <div class="stat-value">
                    <?php echo $total_bookings; ?>
                </div>

                <div class="stat-sub">
                    booking requests
                </div>

            </div>

        </div>

    </div>

    <!-- Pending -->
    <div class="col-xl-3 col-md-6">

        <div class="stat-card stat-card-dark">

            <div class="stat-card-content">

                <div class="stat-icon icon-orange">
                    <i class="bi bi-hourglass-split"></i>
                </div>

                <div class="stat-label">
                    Pending Review
                </div>

                <div class="stat-value">
                    <?php echo $pending_bookings; ?>
                </div>

                <div class="stat-sub">
                    waiting approval
                </div>

            </div>

        </div>

    </div>

    <!-- Awaiting Advance -->
    <div class="col-xl-3 col-md-6">

        <div class="stat-card stat-card-dark">

            <div class="stat-card-content">

                <div class="stat-icon icon-cyan">
                    <i class="bi bi-credit-card"></i>
                </div>

                <div class="stat-label">
                    Awaiting Advance
                </div>

                <div class="stat-value">
                    <?php echo $awaiting_advance; ?>
                </div>

                <div class="stat-sub">
                    payment pending
                </div>

            </div>

        </div>

    </div>

    <!-- Confirmed -->
    <div class="col-xl-3 col-md-6">

        <div class="stat-card stat-card-dark">

            <div class="stat-card-content">

                <div class="stat-icon icon-green">
                    <i class="bi bi-check-circle"></i>
                </div>

                <div class="stat-label">
                    Confirmed
                </div>

                <div class="stat-value">
                    <?php echo $confirmed_bookings; ?>
                </div>

                <div class="stat-sub">
                    bookings confirmed
                </div>

            </div>

        </div>

    </div>

</div>

        


        <!-- =================================================
             ROW 2 - FINANCE
        ================================================== -->
        <div class="row g-3 mb-3">


            <!-- Rent Collected -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-green">
                            <i class="bi bi-cash-stack"></i>
                        </div>

                        <div class="stat-label">
                            Rent Collected
                        </div>

                        <div class="stat-value">
                            Rs. <?php echo number_format($rent_collected); ?>
                        </div>

                        <div class="stat-sub">
                            <?php echo $paid_count; ?>
                            payments received
                        </div>

                    </div>

                </div>

            </div>


            <!-- Pending Rent -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-orange">
                            <i class="bi bi-hourglass-split"></i>
                        </div>

                        <div class="stat-label">
                            Pending Rent
                        </div>

                        <div class="stat-value">
                            Rs. <?php echo number_format($pending_rent); ?>
                        </div>

                        <div class="stat-sub">
                            <?php echo $pending_count; ?>
                            awaiting payment
                        </div>

                    </div>

                </div>

            </div>


            <!-- Utility Bills -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-cyan">
                            <i class="bi bi-lightning-charge"></i>
                        </div>

                        <div class="stat-label">
                            Utility Bills
                        </div>

                        <div class="stat-value">
                            Rs. <?php echo number_format($total_utility_bills); ?>
                        </div>

                        <div class="stat-sub">
                            <?php echo $pending_bills; ?>
                            bills pending
                        </div>

                    </div>

                </div>

            </div>


            <!-- Overdue -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-red">
                            <i class="bi bi-exclamation-octagon"></i>
                        </div>

                        <div class="stat-label">
                            Overdue Rent
                        </div>

                        <div class="stat-value">
                            Rs. <?php echo number_format($overdue_rent); ?>
                        </div>

                        <div class="stat-sub">
                            <?php echo $overdue_count; ?>
                            overdue records
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             ROW 3 - SERVICES
        ================================================== -->
        <div class="row g-3 mb-4">


            <!-- Complaints -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-purple">
                            <i class="bi bi-chat-left-text"></i>
                        </div>

                        <div class="stat-label">
                            Pending Complaints
                        </div>

                        <div class="stat-value">
                            <?php echo $pending_complaints; ?>
                        </div>

                        <div class="stat-sub">
                            of <?php echo $total_complaints; ?> total
                        </div>

                    </div>

                </div>

            </div>


            <!-- Maintenance -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-blue">
                            <i class="bi bi-tools"></i>
                        </div>

                        <div class="stat-label">
                            Pending Maintenance
                        </div>

                        <div class="stat-value">
                            <?php echo $pending_maintenance; ?>
                        </div>

                        <div class="stat-sub">
                            requests awaiting action
                        </div>

                    </div>

                </div>

            </div>


            <!-- Emergency -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-red">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>

                        <div class="stat-label">
                            Emergency Alerts
                        </div>

                        <div class="stat-value">
                            <?php echo $new_emergency; ?>
                        </div>

                        <div class="stat-sub">
                            new · <?php echo $total_emergency; ?> total
                        </div>

                    </div>

                </div>

            </div>


            <!-- Parking -->
            <div class="col-xl-3 col-md-6">

                <div class="stat-card stat-card-dark">

                    <div class="stat-card-content">

                        <div class="stat-icon icon-slate">
                            <i class="bi bi-p-circle"></i>
                        </div>

                        <div class="stat-label">
                            Parking Slots
                        </div>

                        <div class="stat-value">
                            <?php echo $assigned_parking; ?>
                            /
                            <?php echo $total_parking; ?>
                        </div>

                        <div class="stat-sub">
                            slots assigned
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             CHART / ACTIVITY / QUICK LINKS
        ================================================== -->
        <div class="row g-4">


            <!-- Chart -->
            <div class="col-xl-5 col-lg-6">

                <div class="dashboard-panel">

                    <div class="panel-body">

                        <h2 class="panel-title">
                            <i class="bi bi-pie-chart"></i>
                            Rent Status Overview
                        </h2>

                        <div class="chart-wrapper">

                            <canvas id="rentChart"></canvas>

                        </div>

                    </div>

                </div>

            </div>


            <!-- Recent Activity -->
            <div class="col-xl-4 col-lg-6">

                <div class="dashboard-panel">

                    <div class="panel-body">

                        <h2 class="panel-title">
                            <i class="bi bi-clock-history"></i>
                            Recent Activity
                        </h2>


                        <?php if ($recent_logs && $recent_logs->num_rows > 0): ?>

                            <?php while ($log = $recent_logs->fetch_assoc()): ?>

                                <div class="activity-item">

                                    <div class="activity-action">

                                        <?php
                                        echo htmlspecialchars(
                                            $log['action'] ?? ''
                                        );
                                        ?>

                                    </div>

                                    <div class="activity-meta">

                                        <?php
                                        echo htmlspecialchars(
                                            $log['user_name'] ?? 'System'
                                        );
                                        ?>

                                        ·

                                        <?php
                                        echo !empty($log['created_at'])
                                            ? date(
                                                'd M, H:i',
                                                strtotime($log['created_at'])
                                            )
                                            : '';
                                        ?>

                                    </div>

                                </div>

                            <?php endwhile; ?>


                            <a
                                href="activity.php"
                                class="view-all-link"
                            >
                                View all activity
                                <i class="bi bi-arrow-right"></i>
                            </a>


                        <?php else: ?>

                            <div class="empty-state">
                                <i class="bi bi-clock-history fs-4 d-block mb-2"></i>
                                No activity yet.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </div>


            <!-- Quick Links -->
            <div class="col-xl-3 col-lg-12">

                <div class="dashboard-panel">

                    <div class="panel-body">

                        <h2 class="panel-title">
                            <i class="bi bi-lightning-charge"></i>
                            Quick Links
                        </h2>

                        <div class="d-grid gap-2">

                            <a
                                href="residents.php"
                                class="quick-link"
                            >

                            
                                <i class="bi bi-people"></i>
                                Residents
                            </a>

                            <a
                                href="rents.php"
                                class="quick-link"
                            >
                                <i class="bi bi-cash-coin"></i>
                                Rent Management
                            </a>

                            <a
                                href="utilities.php"
                                class="quick-link"
                            >
                                <i class="bi bi-lightning-charge"></i>
                                Utility Bills
                            </a>

                            <a
                                href="emergency.php"
                                class="quick-link"
                            >
                                <i class="bi bi-exclamation-triangle"></i>
                                Emergencies
                            </a>

                            <a
                                href="reports.php"
                                class="quick-link"
                            >
                                <i class="bi bi-bar-chart"></i>
                                Monthly Reports
                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             ACTIVE EMERGENCY ALERTS
        ================================================== -->
        <?php if ($new_emergency > 0): ?>

            <div class="emergency-panel">

                <h2 class="emergency-title">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    Active Emergency Alerts
                </h2>


                <?php
                if (
                    $recent_emergency &&
                    $recent_emergency->num_rows > 0
                ):
                ?>

                    <?php
                    while (
                        $e = $recent_emergency->fetch_assoc()
                    ):
                    ?>

                        <div class="emergency-item">

                            <div>

                                <div class="emergency-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $e['resident_name']
                                        ?? 'Unknown Resident'
                                    );
                                    ?>

                                    · Unit

                                    <?php
                                    echo htmlspecialchars(
                                        $e['unit_number']
                                        ?? 'N/A'
                                    );
                                    ?>

                                </div>

                                <div class="emergency-date">

                                    <?php
                                    echo !empty($e['created_at'])
                                        ? date(
                                            'd M Y H:i',
                                            strtotime($e['created_at'])
                                        )
                                        : '';
                                    ?>

                                </div>

                            </div>

                            <a
                                href="emergency.php"
                                class="emergency-view-btn"
                            >
                                View Alert
                            </a>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div style="color:#94a3b8; font-size:12px;">
                        No emergency alert details available.
                    </div>

                <?php endif; ?>

            </div>

        <?php endif; ?>


    </div>
    <!-- END PAGE BODY -->


</div>
<!-- END MAIN CONTENT -->


<!-- =========================================================
     RENT CHART
========================================================= -->
<script>

document.addEventListener('DOMContentLoaded', function () {

    const chartElement =
        document.getElementById('rentChart');

    if (!chartElement) {
        return;
    }

    const ctx =
        chartElement.getContext('2d');

    new Chart(ctx, {

        type: 'doughnut',

        data: {

            labels: [
                'Paid',
                'Pending',
                'Overdue'
            ],

            datasets: [{

                data: [
                    <?php echo (int)$paid_count; ?>,
                    <?php echo (int)$pending_count; ?>,
                    <?php echo (int)$overdue_count; ?>
                ],

                backgroundColor: [
    '#627460',
    '#B3A692',
    '#A8574F'
],

hoverBackgroundColor: [
    '#4F6150',
    '#9E907D',
    '#914941'
],

                borderWidth: 0,

                spacing: 3

            }]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            cutout: '70%',

            plugins: {

                legend: {

                    position: 'bottom',

                    labels: {

                        usePointStyle: true,

                        pointStyle: 'circle',

                        padding: 18,

                        color: '#596762',

                        font: {
                            size: 11,
                            weight: '600'
                        }

                    }

                },

                tooltip: {

                    backgroundColor: '#102F30',

                    titleColor: '#ffffff',

                    bodyColor: '#e2e8f0',

                    padding: 12,

                    cornerRadius: 8

                }

            }

        }

    });

});

</script>


<!-- =========================================================
     SIDEBAR FALLBACK SCRIPT
     Works if your new sidebar.php contains:
     #adminSidebar
     #sidebarOverlay
========================================================= -->
<script>

function toggleAdminSidebar() {

    const sidebar =
        document.getElementById('adminSidebar');

    const overlay =
        document.getElementById('sidebarOverlay');

    /*
       First try the new professional sidebar IDs
    */
    if (sidebar) {

        sidebar.classList.toggle('show');

        if (overlay) {
            overlay.classList.toggle('show');
        }

        return;
    }

    /*
       Fallback for your old sidebar class
    */
    const oldSidebar =
        document.querySelector('.sidebar');

    if (oldSidebar) {
        oldSidebar.classList.toggle('mobile-open');
    }

}


/* Close sidebar when overlay is clicked */
document.addEventListener('DOMContentLoaded', function () {

    const overlay =
        document.getElementById('sidebarOverlay');

    if (overlay) {

        overlay.addEventListener('click', function () {

            const sidebar =
                document.getElementById('adminSidebar');

            if (sidebar) {
                sidebar.classList.remove('show');
            }

            overlay.classList.remove('show');

        });

    }

});


/* Close mobile sidebar after clicking menu link */
document.addEventListener('click', function (event) {

    const clickedLink =
        event.target.closest(
            '#adminSidebar a, .sidebar a'
        );

    if (
        clickedLink &&
        window.innerWidth < 992
    ) {

        const sidebar =
            document.getElementById('adminSidebar');

        const overlay =
            document.getElementById('sidebarOverlay');

        if (sidebar) {
            sidebar.classList.remove('show');
        }

        if (overlay) {
            overlay.classList.remove('show');
        }

    }

});

</script>
<script>

setInterval(function(){

    location.reload();

},30000);

</script>

</body>
</html>