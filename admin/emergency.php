<?php
session_start();

require '../db.php';
require '../log_activity.php';

/* =========================================================
   ACCESS CONTROL
========================================================= */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}


/* =========================================================
   ACKNOWLEDGE ALERT
========================================================= */
if (isset($_GET['acknowledge'])) {

    $id = (int)($_GET['acknowledge'] ?? 0);

    if ($id > 0) {

        $stmt = $conn->prepare("
            UPDATE emergency_alerts
            SET status = 'acknowledged'
            WHERE id = ?
        ");

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {

            logActivity(
                $conn,
                $_SESSION['user_id'],
                $_SESSION['name'],
                'admin',
                "Acknowledged emergency alert ID: $id",
                'Emergency'
            );

            header("Location: emergency.php?ack=1");
            exit;
        }
    }

    header("Location: emergency.php?ack_error=1");
    exit;
}


/* =========================================================
   DELETE ALERT
========================================================= */
if (isset($_GET['delete'])) {

    $id = (int)($_GET['delete'] ?? 0);

    if ($id > 0) {

        $stmt = $conn->prepare("
            DELETE FROM emergency_alerts
            WHERE id = ?
        ");

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {

            logActivity(
                $conn,
                $_SESSION['user_id'],
                $_SESSION['name'],
                'admin',
                "Deleted emergency alert ID: $id",
                'Emergency'
            );

            header("Location: emergency.php?deleted=1");
            exit;
        }
    }

    header("Location: emergency.php?delete_error=1");
    exit;
}


/* =========================================================
   COUNTS
========================================================= */
$total = 0;
$new_alerts = 0;
$acknowledged = 0;

$countResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(
            CASE
                WHEN status = 'new'
                THEN 1 ELSE 0
            END
        ) AS new_count,
        SUM(
            CASE
                WHEN status = 'acknowledged'
                THEN 1 ELSE 0
            END
        ) AS acknowledged_count
    FROM emergency_alerts
");

if ($countResult) {

    $counts = $countResult->fetch_assoc();

    $total = (int)($counts['total'] ?? 0);
    $new_alerts = (int)($counts['new_count'] ?? 0);
    $acknowledged = (int)($counts['acknowledged_count'] ?? 0);
}


/* =========================================================
   GET ALL ALERTS
========================================================= */
$alerts = $conn->query("
    SELECT
        emergency_alerts.*,
        users.name AS resident_name,
        units.unit_number
    FROM emergency_alerts
    LEFT JOIN users
        ON emergency_alerts.resident_id = users.id
    LEFT JOIN units
        ON users.unit_id = units.id
    ORDER BY emergency_alerts.created_at DESC
");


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

    <title>
        Emergency Alerts - Apartment Hub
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

    /* =========================================================
       PROFESSIONAL THEME

       Peacock       #102F30
       Deep Sage     #627460
       Vanilla Latte #B3A692
       Snow White    #FAF9F7
    ========================================================= */

    :root {
        --em-peacock: #102F30;
        --em-peacock-soft: #183F40;

        --em-sage: #627460;
        --em-sage-dark: #4F6150;
        --em-sage-light: #DDE5DC;
        --em-sage-soft: #EEF3ED;

        --em-latte: #B3A692;
        --em-latte-light: #EAE4DB;
        --em-latte-soft: #F3EFE9;

        --em-snow: #FAF9F7;
        --em-page: #F5F3EF;

        --em-border: #DDD7CE;

        --em-text: #102F30;
        --em-text-medium: #596762;
        --em-text-light: #8A918C;

        --em-danger: #A8574F;
        --em-danger-dark: #914941;
        --em-danger-soft: #F5E4E1;

        --em-warning: #A27B43;
        --em-warning-soft: #F4EAD9;

        --em-shadow:
            0 5px 18px rgba(16, 47, 48, 0.055);

        --em-shadow-hover:
            0 14px 34px rgba(16, 47, 48, 0.11);
    }


    /* =========================================================
       BODY
    ========================================================= */

    body {
        background:
            linear-gradient(
                135deg,
                #F5F3EF 0%,
                #FAF9F7 55%,
                #F2EFEA 100%
            );

        color: var(--em-text);
    }


    /* =========================================================
       TOPBAR
    ========================================================= */

    .em-topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;

        min-width: 0;
    }

    .em-page-title {
        margin: 0;

        display: flex;
        align-items: center;
        gap: 9px;

        color: var(--em-peacock);

        font-size: 18px;
        font-weight: 750;
    }

    .em-page-title i {
        color: var(--em-danger);
    }

    .em-admin-name {
        color: var(--em-peacock);

        font-size: 13px;
        font-weight: 700;
    }

    .em-admin-role {
        margin-top: 1px;

        color: var(--em-text-light);

        font-size: 11px;
    }


    /* =========================================================
       PAGE
    ========================================================= */

    .em-page {
        padding: 28px;
    }

    .page-heading {
        margin-bottom: 24px;
    }

    .page-heading h1 {
        margin: 0 0 5px;

        color: var(--em-peacock);

        font-size: 25px;
        font-weight: 800;

        letter-spacing: -0.45px;
    }

    .page-heading p {
        margin: 0;

        color: var(--em-text-medium);

        font-size: 13px;
    }


    /* =========================================================
       ALERT MESSAGES
    ========================================================= */

    .em-alert-message {
        margin-bottom: 18px;

        padding: 13px 16px;

        display: flex;
        align-items: center;
        gap: 10px;

        border-radius: 12px;

        font-size: 13px;
        font-weight: 650;
    }

    .em-alert-message.success {
        background: var(--em-sage-soft);

        color: var(--em-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .em-alert-message.warning {
        background: var(--em-latte-soft);

        color: #746653;

        border: 1px solid #DDD1C1;
    }

    .em-alert-message.error {
        background: var(--em-danger-soft);

        color: var(--em-danger-dark);

        border: 1px solid #E7C5C0;
    }


    /* =========================================================
       SUMMARY CARDS
    ========================================================= */

    .summary-card {
        height: 100%;

        min-height: 108px;

        padding: 18px;

        display: flex;
        align-items: center;
        gap: 14px;

        background:
            linear-gradient(
                145deg,
                #FAF9F7 0%,
                #F8F6F2 100%
            );

        border: 1px solid var(--em-border);

        border-radius: 16px;

        box-shadow: var(--em-shadow);

        transition:
            transform 0.22s ease,
            box-shadow 0.22s ease;
    }

    .summary-card:hover {
        transform: translateY(-3px);

        box-shadow: var(--em-shadow-hover);
    }

    .summary-icon {
        width: 48px;
        height: 48px;

        min-width: 48px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 13px;

        font-size: 19px;
    }

    .summary-icon.total {
        background: var(--em-latte-soft);

        color: #887864;
    }

    .summary-icon.new {
        background: var(--em-danger-soft);

        color: var(--em-danger);
    }

    .summary-icon.acknowledged {
        background: var(--em-sage-light);

        color: var(--em-sage-dark);
    }

    .summary-label {
        color: var(--em-text-light);

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.65px;
    }

    .summary-value {
        margin-top: 2px;

        color: var(--em-peacock);

        font-size: 23px;
        font-weight: 850;
    }


    /* =========================================================
       MAIN PANEL
    ========================================================= */

    .em-panel {
        background:
            linear-gradient(
                145deg,
                #FAF9F7 0%,
                #F8F6F2 100%
            );

        border: 1px solid var(--em-border);

        border-radius: 18px;

        box-shadow: var(--em-shadow);

        overflow: hidden;
    }

    .em-panel-body {
        padding: 24px;
    }


    /* =========================================================
       LIST HEADER
    ========================================================= */

    .em-list-header {
        margin-bottom: 18px;

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 15px;
    }

    .em-list-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .em-list-icon {
        width: 38px;
        height: 38px;

        min-width: 38px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background: var(--em-danger-soft);

        color: var(--em-danger);

        font-size: 15px;
    }

    .em-list-title h2 {
        margin: 0;

        color: var(--em-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .em-list-title span {
        margin-top: 2px;

        display: block;

        color: var(--em-text-light);

        font-size: 10px;
    }


    /* =========================================================
       FILTERS
    ========================================================= */

    .em-filters {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .filter-select {
        width: 150px;
        min-height: 40px;

        border: 1px solid var(--em-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--em-peacock);

        font-size: 11px;

        box-shadow: none !important;
    }

    .filter-select:focus {
        border-color: var(--em-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.12)
            !important;
    }

    .search-box {
        position: relative;

        width: 200px;
    }

    .search-box i {
        position: absolute;

        top: 50%;
        left: 12px;

        transform: translateY(-50%);

        color: var(--em-text-light);

        font-size: 12px;

        pointer-events: none;
    }

    .search-box input {
        width: 100%;
        min-height: 40px;

        padding:
            8px 10px 8px 34px;

        border: 1px solid var(--em-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--em-peacock);

        font-size: 11px;

        outline: none;
    }

    .search-box input:focus {
        border-color: var(--em-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.12);
    }


    /* =========================================================
       TABLE
    ========================================================= */

    .em-table-wrap {
        overflow-x: auto;

        border: 1px solid var(--em-border);

        border-radius: 13px;
    }

    .em-table {
        width: 100%;

        min-width: 950px;

        margin: 0;

        border-collapse: separate;
        border-spacing: 0;
    }

    .em-table thead th {
        padding: 13px 14px;

        background: var(--em-peacock);

        color: var(--em-snow);

        border: none;

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.55px;

        white-space: nowrap;
    }

    .em-table tbody td {
        padding: 15px 14px;

        vertical-align: middle;

        background:
            rgba(250, 249, 247, 0.72);

        color: var(--em-text-medium);

        border-bottom: 1px solid #EAE5DD;

        font-size: 12px;
    }

    .em-table tbody tr:last-child td {
        border-bottom: none;
    }

    .em-table tbody tr:hover td {
        background: var(--em-sage-soft);
    }

    .em-table tbody tr.new-alert-row td {
        background:
            rgba(245, 228, 225, 0.38);
    }

    .em-table tbody tr.new-alert-row:hover td {
        background:
            rgba(245, 228, 225, 0.65);
    }


    /* =========================================================
       TABLE CONTENT
    ========================================================= */

    .resident-name {
        color: var(--em-peacock);

        font-weight: 800;
    }

    .unit-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;

        padding: 6px 10px;

        border-radius: 20px;

        background: var(--em-latte-soft);

        color: #746653;

        font-size: 10px;
        font-weight: 750;

        white-space: nowrap;
    }

    .alert-message-text {
        max-width: 300px;

        color: var(--em-text-medium);

        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .date-time {
        white-space: nowrap;

        color: var(--em-text-medium);
    }


    /* =========================================================
       STATUS BADGES
    ========================================================= */

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;

        padding: 6px 10px;

        border-radius: 20px;

        font-size: 10px;
        font-weight: 750;

        white-space: nowrap;
    }

    .status-badge.new {
        background: var(--em-danger-soft);

        color: var(--em-danger-dark);

        border: 1px solid #E7C5C0;
    }

    .status-badge.acknowledged {
        background: var(--em-sage-light);

        color: var(--em-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .status-dot {
        width: 6px;
        height: 6px;

        border-radius: 50%;

        background: currentColor;
    }


    /* =========================================================
       ACTION BUTTONS
    ========================================================= */

    .action-group {
        display: flex;
        align-items: center;
        gap: 6px;

        white-space: nowrap;
    }

    .action-btn {
        width: 34px;
        height: 34px;

        padding: 0;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border-radius: 9px;

        font-size: 12px;

        text-decoration: none;

        transition:
            transform 0.18s ease,
            background 0.18s ease,
            box-shadow 0.18s ease;
    }

    .action-btn:hover {
        transform: translateY(-1px);
    }

    .action-view {
        background: var(--em-latte-soft);

        color: #746653;

        border: 1px solid #DDD1C1;
    }

    .action-view:hover {
        background: var(--em-latte);

        color: #FFFFFF;
    }

    .action-ack {
        background: var(--em-sage-soft);

        color: var(--em-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .action-ack:hover {
        background: var(--em-sage);

        color: #FFFFFF;
    }

    .action-delete {
        background: var(--em-danger-soft);

        color: var(--em-danger);

        border: 1px solid #E7C5C0;
    }

    .action-delete:hover {
        background: var(--em-danger);

        color: #FFFFFF;
    }


    /* =========================================================
       EMPTY STATE
    ========================================================= */

    .empty-alerts {
        padding: 45px 20px !important;

        text-align: center;

        color: var(--em-text-light) !important;
    }

    .empty-alerts i {
        margin-bottom: 8px;

        display: block;

        color: var(--em-latte);

        font-size: 28px;
    }


    /* =========================================================
       MODAL
    ========================================================= */

    .em-modal .modal-content {
        border: none;

        border-radius: 18px;

        overflow: hidden;

        box-shadow:
            0 22px 55px rgba(16, 47, 48, 0.2);
    }

    .em-modal .modal-header {
        padding: 18px 20px;

        background: var(--em-peacock);

        color: #FFFFFF;

        border: none;
    }

    .em-modal .modal-title {
        font-size: 15px;
        font-weight: 800;
    }

    .em-modal .btn-close {
        filter: invert(1);

        opacity: 0.8;
    }

    .em-modal .modal-body {
        padding: 22px;

        background: var(--em-snow);
    }

    .modal-detail-label {
        margin-bottom: 4px;

        color: var(--em-text-light);

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.55px;
    }

    .modal-detail-value {
        margin-bottom: 17px;

        color: var(--em-peacock);

        font-size: 13px;
        font-weight: 650;

        line-height: 1.6;
    }

    .emergency-message-box {
        padding: 14px;

        background: var(--em-danger-soft);

        border: 1px solid #E7C5C0;

        border-radius: 11px;

        color: var(--em-danger-dark);

        font-size: 13px;

        line-height: 1.6;

        white-space: pre-wrap;
    }


    /* =========================================================
       RESPONSIVE
    ========================================================= */

    @media (max-width: 991.98px) {

        .em-page {
            padding: 22px 20px;
        }

        .em-list-header {
            align-items: stretch;

            flex-direction: column;
        }

        .em-filters {
            width: 100%;
        }

        .search-box {
            flex: 1;

            width: auto;
        }
    }


    @media (max-width: 767.98px) {

        .em-page {
            padding: 18px 14px;
        }

        .em-page-title {
            font-size: 15px;
        }

        .em-admin-text {
            display: none;
        }

        .page-heading h1 {
            font-size: 21px;
        }

        .em-panel-body {
            padding: 18px;
        }

        .em-filters {
            flex-direction: column;
        }

        .filter-select,
        .search-box {
            width: 100%;
        }
    }


    @media (max-width: 420px) {

        .em-page {
            padding-left: 11px;
            padding-right: 11px;
        }

        .em-page-title span {
            display: none;
        }

        .summary-card {
            padding: 15px;
        }

        .summary-value {
            font-size: 20px;
        }

        .em-panel-body {
            padding: 15px;
        }
    }
    /* =========================================================
   DARK EMERGENCY SUMMARY CARDS
========================================================= */

.summary-card.stat-dark {
    background: #102F30 !important;
    border: 1px solid #274746 !important;
    box-shadow: 0 8px 22px rgba(16, 47, 48, 0.18) !important;
}

/* Labels */
.summary-card.stat-dark .summary-label {
    color: #D8DDD8 !important;
}

/* Numbers */
.summary-card.stat-dark .summary-value {
    color: #FFFFFF !important;
}

/* Icon boxes */
.summary-card.stat-dark .summary-icon {
    background: #F7F7F3 !important;
}

/* Total Alerts icon */
.summary-card.stat-dark .summary-icon.total {
    color: #887864 !important;
}

/* New Alerts icon */
.summary-card.stat-dark .summary-icon.new {
    color: #A8574F !important;
}

/* Acknowledged icon */
.summary-card.stat-dark .summary-icon.acknowledged {
    color: #4F6150 !important;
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

        <div class="em-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="em-page-title">

                <i class="bi bi-exclamation-triangle"></i>

                <span>
                    Emergency Alerts
                </span>

            </h5>

        </div>


        <div class="admin-info">

            <div class="em-admin-text">

                <div class="em-admin-name">
                    <?php
                    echo htmlspecialchars($admin_name);
                    ?>
                </div>

                <div class="em-admin-role">
                    Administrator
                </div>

            </div>

            <div class="admin-avatar">
                <?php
                echo htmlspecialchars($admin_initial);
                ?>
            </div>

        </div>

    </div>


    <!-- =====================================================
         PAGE BODY
    ====================================================== -->
    <div class="em-page">


        <!-- PAGE HEADING -->
        <div class="page-heading">

            <h1>
                Manage Emergency Alerts
            </h1>

            <p>
                Review urgent resident alerts,
                acknowledge incidents and manage emergency records.
            </p>

        </div>


        <!-- =================================================
             ALERT MESSAGES
        ================================================== -->

        <?php if (isset($_GET['ack'])): ?>

            <div class="em-alert-message success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Emergency alert acknowledged successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['deleted'])): ?>

            <div class="em-alert-message warning">

                <i class="bi bi-trash3-fill"></i>

                <span>
                    Emergency alert deleted successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['ack_error'])): ?>

            <div class="em-alert-message error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    Unable to acknowledge emergency alert.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['delete_error'])): ?>

            <div class="em-alert-message error">

                <i class="bi bi-exclamation-triangle-fill"></i>

                <span>
                    Unable to delete emergency alert.
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY CARDS
        ================================================== -->
        <div class="row g-3 mb-4">


            <!-- TOTAL -->
            <div class="col-xl-4 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon total">
                        <i class="bi bi-bell"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Total Alerts
                        </div>

                        <div class="summary-value">
                            <?php echo $total; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- NEW -->
            <div class="col-xl-4 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon new">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            New Alerts
                        </div>

                        <div class="summary-value">
                            <?php echo $new_alerts; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- ACKNOWLEDGED -->
            <div class="col-xl-4 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon acknowledged">
                        <i class="bi bi-check2-circle"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Acknowledged
                        </div>

                        <div class="summary-value">
                            <?php echo $acknowledged; ?>
                        </div>

                    </div>

                </div>

            </div>


        </div>


        <!-- =================================================
             ALERTS LIST
        ================================================== -->
        <div class="em-panel">

            <div class="em-panel-body">


                <!-- LIST HEADER -->
                <div class="em-list-header">


                    <div class="em-list-title">

                        <div class="em-list-icon">
                            <i class="bi bi-bell-fill"></i>
                        </div>

                        <div>

                            <h2>
                                All Emergency Alerts
                            </h2>

                            <span>
                                Review and respond to resident emergency alerts
                            </span>

                        </div>

                    </div>


                    <!-- FILTERS -->
                    <div class="em-filters">


                        <select
                            id="filterStatus"
                            class="form-select filter-select"
                        >

                            <option value="">
                                All Status
                            </option>

                            <option value="new">
                                New
                            </option>

                            <option value="acknowledged">
                                Acknowledged
                            </option>

                        </select>


                        <div class="search-box">

                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                id="searchInput"
                                placeholder="Search alerts..."
                                autocomplete="off"
                            >

                        </div>


                    </div>

                </div>


                <!-- TABLE -->
                <div class="em-table-wrap">

                    <table
                        class="em-table"
                        id="emergencyTable"
                    >

                        <thead>

                            <tr>
                                <th>Resident</th>
                                <th>Unit</th>
                                <th>Message</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>


                        <tbody>


                        <?php
                        if (
                            $alerts &&
                            $alerts->num_rows > 0
                        ):
                        ?>


                            <?php
                            while (
                                $alert = $alerts->fetch_assoc()
                            ):
                            ?>


                                <?php
                                $statusValue =
                                    strtolower(
                                        trim(
                                            $alert['status']
                                            ?? 'new'
                                        )
                                    );

                                $residentName =
                                    $alert['resident_name']
                                    ?? 'Unknown Resident';

                                $unitNumber =
                                    $alert['unit_number']
                                    ?? 'N/A';

                                $message =
                                    $alert['message']
                                    ?? '';
                                ?>


                                <tr
                                    class="<?php
                                    echo $statusValue === 'new'
                                        ? 'new-alert-row'
                                        : '';
                                    ?>"
                                    data-status="<?php
                                    echo htmlspecialchars(
                                        $statusValue
                                    );
                                    ?>"
                                >


                                    <!-- RESIDENT -->
                                    <td>

                                        <span class="resident-name">

                                            <?php
                                            echo htmlspecialchars(
                                                $residentName
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <!-- UNIT -->
                                    <td>

                                        <span class="unit-badge">

                                            <i class="bi bi-door-closed"></i>

                                            Unit
                                            <?php
                                            echo htmlspecialchars(
                                                $unitNumber
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <!-- MESSAGE -->
                                    <td>

                                        <div
                                            class="alert-message-text"
                                            title="<?php
                                            echo htmlspecialchars(
                                                $message
                                            );
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $message
                                            );
                                            ?>

                                        </div>

                                    </td>


                                    <!-- DATE TIME -->
                                    <td>

                                        <span class="date-time">

                                            <?php
                                            if (
                                                !empty(
                                                    $alert['created_at']
                                                )
                                            ) {

                                                echo date(
                                                    'd M Y H:i',
                                                    strtotime(
                                                        $alert['created_at']
                                                    )
                                                );

                                            } else {

                                                echo '-';
                                            }
                                            ?>

                                        </span>

                                    </td>


                                    <!-- STATUS -->
                                    <td>

                                        <?php
                                        if (
                                            $statusValue === 'new'
                                        ):
                                        ?>

                                            <span
                                                class="status-badge new"
                                            >

                                                <span class="status-dot"></span>

                                                New

                                            </span>

                                        <?php else: ?>

                                            <span
                                                class="status-badge acknowledged"
                                            >

                                                <i class="bi bi-check2"></i>

                                                Acknowledged

                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- ACTIONS -->
                                    <td>

                                        <div class="action-group">


                                            <!-- VIEW -->
                                            <button
                                                type="button"
                                                class="action-btn action-view"
                                                title="View alert"
                                                aria-label="View alert"
                                                data-bs-toggle="modal"
                                                data-bs-target="#emergencyModal"

                                                data-resident="<?php
                                                echo htmlspecialchars(
                                                    $residentName
                                                );
                                                ?>"

                                                data-unit="<?php
                                                echo htmlspecialchars(
                                                    $unitNumber
                                                );
                                                ?>"

                                                data-message="<?php
                                                echo htmlspecialchars(
                                                    $message
                                                );
                                                ?>"

                                                data-date="<?php
                                                echo !empty(
                                                    $alert['created_at']
                                                )
                                                    ? htmlspecialchars(
                                                        date(
                                                            'd M Y H:i',
                                                            strtotime(
                                                                $alert['created_at']
                                                            )
                                                        )
                                                    )
                                                    : '-';
                                                ?>"

                                                data-status="<?php
                                                echo htmlspecialchars(
                                                    ucfirst(
                                                        $statusValue
                                                    )
                                                );
                                                ?>"
                                            >
                                                <i class="bi bi-eye-fill"></i>
                                            </button>


                                            <!-- ACKNOWLEDGE -->
                                            <?php
                                            if (
                                                $statusValue === 'new'
                                            ):
                                            ?>

                                                <a
                                                    href="emergency.php?acknowledge=<?php
                                                    echo (int)$alert['id'];
                                                    ?>"
                                                    class="action-btn action-ack"
                                                    title="Acknowledge alert"
                                                    aria-label="Acknowledge alert"
                                                    onclick="return confirm('Acknowledge this emergency alert?');"
                                                >
                                                    <i class="bi bi-check2-circle"></i>
                                                </a>

                                            <?php endif; ?>


                                            <!-- DELETE -->
                                            <a
                                                href="emergency.php?delete=<?php
                                                echo (int)$alert['id'];
                                                ?>"
                                                class="action-btn action-delete"
                                                title="Delete alert"
                                                aria-label="Delete alert"
                                                onclick="return confirm('Delete this emergency alert?');"
                                            >
                                                <i class="bi bi-trash3-fill"></i>
                                            </a>


                                        </div>

                                    </td>


                                </tr>


                            <?php endwhile; ?>


                        <?php else: ?>


                            <tr>

                                <td
                                    colspan="6"
                                    class="empty-alerts"
                                >

                                    <i class="bi bi-bell-slash"></i>

                                    No emergency alerts found.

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


<!-- =========================================================
     VIEW ALERT MODAL
========================================================= -->
<div
    class="modal fade em-modal"
    id="emergencyModal"
    tabindex="-1"
    aria-labelledby="emergencyModalLabel"
    aria-hidden="true"
>

    <div
        class="modal-dialog modal-dialog-centered"
    >

        <div class="modal-content">


            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="emergencyModalLabel"
                >
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Emergency Alert Details
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>


            <div class="modal-body">


                <div class="row">


                    <div class="col-sm-6">

                        <div class="modal-detail-label">
                            Resident
                        </div>

                        <div
                            class="modal-detail-value"
                            id="modalResident"
                        >
                            -
                        </div>

                    </div>


                    <div class="col-sm-6">

                        <div class="modal-detail-label">
                            Unit
                        </div>

                        <div
                            class="modal-detail-value"
                            id="modalUnit"
                        >
                            -
                        </div>

                    </div>


                </div>


                <div class="modal-detail-label">
                    Emergency Message
                </div>

                <div
                    class="emergency-message-box"
                    id="modalMessage"
                >
                    -
                </div>


                <div class="row mt-4">


                    <div class="col-sm-6">

                        <div class="modal-detail-label">
                            Date & Time
                        </div>

                        <div
                            class="modal-detail-value"
                            id="modalDate"
                        >
                            -
                        </div>

                    </div>


                    <div class="col-sm-6">

                        <div class="modal-detail-label">
                            Status
                        </div>

                        <div
                            class="modal-detail-value"
                            id="modalStatus"
                        >
                            -
                        </div>

                    </div>


                </div>


            </div>

        </div>

    </div>

</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>


<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const searchInput =
            document.getElementById('searchInput');

        const filterStatus =
            document.getElementById('filterStatus');

        const emergencyModal =
            document.getElementById('emergencyModal');


        /* =====================================================
           SEARCH + FILTER
        ====================================================== */
        function filterTable() {

            const search =
                searchInput
                    ? searchInput.value
                        .toLowerCase()
                        .trim()
                    : '';

            const selectedStatus =
                filterStatus
                    ? filterStatus.value
                        .toLowerCase()
                        .trim()
                    : '';

            const rows =
                document.querySelectorAll(
                    '#emergencyTable tbody tr'
                );

            rows.forEach(
                function (row) {

                    if (
                        row.querySelector(
                            '.empty-alerts'
                        )
                    ) {
                        return;
                    }

                    const rowText =
                        row.innerText.toLowerCase();

                    const rowStatus =
                        (
                            row.dataset.status || ''
                        ).toLowerCase();

                    const matchSearch =
                        rowText.includes(search);

                    const matchStatus =
                        selectedStatus === '' ||
                        rowStatus === selectedStatus;

                    row.style.display =
                        (
                            matchSearch &&
                            matchStatus
                        )
                            ? ''
                            : 'none';
                }
            );
        }


        if (searchInput) {

            searchInput.addEventListener(
                'keyup',
                filterTable
            );
        }


        if (filterStatus) {

            filterStatus.addEventListener(
                'change',
                filterTable
            );
        }


        /* =====================================================
           VIEW MODAL
        ====================================================== */
        if (emergencyModal) {

            emergencyModal.addEventListener(
                'show.bs.modal',
                function (event) {

                    const button =
                        event.relatedTarget;

                    if (!button) {
                        return;
                    }

                    document.getElementById(
                        'modalResident'
                    ).textContent =
                        button.getAttribute(
                            'data-resident'
                        ) || '-';

                    document.getElementById(
                        'modalUnit'
                    ).textContent =
                        button.getAttribute(
                            'data-unit'
                        ) || '-';

                    document.getElementById(
                        'modalMessage'
                    ).textContent =
                        button.getAttribute(
                            'data-message'
                        ) || '-';

                    document.getElementById(
                        'modalDate'
                    ).textContent =
                        button.getAttribute(
                            'data-date'
                        ) || '-';

                    document.getElementById(
                        'modalStatus'
                    ).textContent =
                        button.getAttribute(
                            'data-status'
                        ) || '-';
                }
            );
        }

    }
);

</script>


</body>
</html>