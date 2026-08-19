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

$success = "";
$error = "";


/* =========================================================
   UPDATE COMPLAINT STATUS
========================================================= */
if (isset($_POST['update_status'])) {

    $id = (int)($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $admin_reply = trim($_POST['admin_reply'] ?? '');

    $allowed_statuses = [
        'pending',
        'in progress',
        'completed'
    ];

    if ($id <= 0 || !in_array($status, $allowed_statuses, true)) {

        $error = "Invalid complaint status.";

    } else {

        $stmt = $conn->prepare("
    UPDATE requests
    SET
        status = ?,
        admin_reply = ?
    WHERE id = ?
      AND type = 'complaint'
");
        $stmt->bind_param(
    "ssi",
    $status,
    $admin_reply,
    $id
);

        if ($stmt->execute()) {

            logActivity(
                $conn,
                $_SESSION['user_id'],
                $_SESSION['name'],
                'admin',
                "Updated complaint status to: $status",
                'Complaints'
            );

            header("Location: complaints.php?updated=1");
            exit;

        } else {

            $error = "Unable to update complaint status.";
        }
    }
}


/* =========================================================
   DELETE COMPLAINT
========================================================= */
if (isset($_GET['delete'])) {

    $id = (int)($_GET['delete'] ?? 0);

    if ($id <= 0) {
        header("Location: complaints.php?delete_error=1");
        exit;
    }

    /* Get complaint title before deleting */
    $getStmt = $conn->prepare("
        SELECT title
        FROM requests
        WHERE id = ?
          AND type = 'complaint'
        LIMIT 1
    ");

    $getStmt->bind_param("i", $id);
    $getStmt->execute();

    $getResult = $getStmt->get_result();
    $complaintData = $getResult->fetch_assoc();

    if (!$complaintData) {
        header("Location: complaints.php?delete_error=1");
        exit;
    }

    $deleteStmt = $conn->prepare("
        DELETE FROM requests
        WHERE id = ?
          AND type = 'complaint'
    ");

    $deleteStmt->bind_param("i", $id);

    if ($deleteStmt->execute()) {

        $deletedTitle = $complaintData['title'];

        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['name'],
            'admin',
            "Deleted complaint: $deletedTitle",
            'Complaints'
        );

        header("Location: complaints.php?deleted=1");
        exit;

    } else {

        header("Location: complaints.php?delete_error=1");
        exit;
    }
}


/* =========================================================
   COMPLAINT COUNTS
========================================================= */
$total = 0;
$pending = 0;
$inprogress = 0;
$completed = 0;

$countResult = $conn->query("
    SELECT
        COUNT(*) AS total,

        SUM(
            CASE
                WHEN status = 'pending'
                THEN 1 ELSE 0
            END
        ) AS pending_count,

        SUM(
            CASE
                WHEN status = 'in progress'
                THEN 1 ELSE 0
            END
        ) AS progress_count,

        SUM(
            CASE
                WHEN status = 'completed'
                THEN 1 ELSE 0
            END
        ) AS completed_count

    FROM requests

    WHERE type = 'complaint'
");

if ($countResult) {

    $counts = $countResult->fetch_assoc();

    $total = (int)($counts['total'] ?? 0);

    $pending =
        (int)($counts['pending_count'] ?? 0);

    $inprogress =
        (int)($counts['progress_count'] ?? 0);

    $completed =
        (int)($counts['completed_count'] ?? 0);
}


/* =========================================================
   GET ALL COMPLAINTS
========================================================= */
$complaints = $conn->query("
    SELECT
        requests.*,
        users.name AS resident_name,
        units.unit_number

    FROM requests

    LEFT JOIN users
        ON requests.resident_id = users.id

    LEFT JOIN units
        ON requests.unit_id = units.id

    WHERE requests.type = 'complaint'

    ORDER BY requests.created_at DESC
");


/* =========================================================
   ADMIN DETAILS
========================================================= */
$admin_name =
    $_SESSION['name'] ?? 'Admin';

$admin_initial =
    strtoupper(substr($admin_name, 0, 1));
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
        Complaints - Apartment Hub

    

<span
class="unit-badge"
>

<?php
echo htmlspecialchars(
$c['category']
);
?>

</span>

</td>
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
       PROFESSIONAL COMPLAINT MANAGEMENT THEME

       Peacock       #102F30
       Deep Sage     #627460
       Vanilla Latte #B3A692
       Snow White    #FAF9F7
    ========================================================= */

    :root {
        --cmp-peacock: #102F30;
        --cmp-peacock-soft: #183F40;

        --cmp-sage: #627460;
        --cmp-sage-dark: #4F6150;
        --cmp-sage-light: #DDE5DC;
        --cmp-sage-soft: #EEF3ED;

        --cmp-latte: #B3A692;
        --cmp-latte-light: #EAE4DB;
        --cmp-latte-soft: #F3EFE9;

        --cmp-snow: #FAF9F7;
        --cmp-page: #F5F3EF;

        --cmp-border: #DDD7CE;

        --cmp-text: #102F30;
        --cmp-text-medium: #596762;
        --cmp-text-light: #8A918C;

        --cmp-warning: #A27B43;
        --cmp-danger: #A8574F;
        --cmp-danger-dark: #914941;

        --cmp-progress: #587475;

        --cmp-shadow:
            0 5px 18px rgba(16, 47, 48, 0.055);

        --cmp-shadow-hover:
            0 14px 34px rgba(16, 47, 48, 0.11);
    }


    body {
        background:
            linear-gradient(
                135deg,
                #F5F3EF 0%,
                #FAF9F7 55%,
                #F2EFEA 100%
            );

        color: var(--cmp-text);
    }


    /* =========================================================
       TOPBAR
    ========================================================= */

    .cmp-topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;

        min-width: 0;
    }

    .cmp-page-title {
        margin: 0;

        display: flex;
        align-items: center;
        gap: 9px;

        color: var(--cmp-peacock);

        font-size: 18px;
        font-weight: 750;
    }

    .cmp-page-title i {
        color: var(--cmp-sage);
    }

    .cmp-admin-name {
        color: var(--cmp-peacock);

        font-size: 13px;
        font-weight: 700;
    }

    .cmp-admin-role {
        margin-top: 1px;

        color: var(--cmp-text-light);

        font-size: 11px;
    }


    /* =========================================================
       PAGE
    ========================================================= */

    .cmp-page {
        padding: 28px;
    }

    .page-heading {
        margin-bottom: 24px;
    }

    .page-heading h1 {
        margin: 0 0 5px;

        color: var(--cmp-peacock);

        font-size: 25px;
        font-weight: 800;

        letter-spacing: -0.45px;
    }

    .page-heading p {
        margin: 0;

        color: var(--cmp-text-medium);

        font-size: 13px;
    }


    /* =========================================================
       ALERTS
    ========================================================= */

    .cmp-alert {
        margin-bottom: 18px;

        padding: 13px 16px;

        display: flex;
        align-items: center;
        gap: 10px;

        border-radius: 12px;

        font-size: 13px;
        font-weight: 650;
    }

    .cmp-alert.success {
        background: var(--cmp-sage-soft);

        color: var(--cmp-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .cmp-alert.warning {
        background: var(--cmp-latte-soft);

        color: #746653;

        border: 1px solid #DDD1C1;
    }

    .cmp-alert.error {
        background: #F5E4E1;

        color: var(--cmp-danger-dark);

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

        border: 1px solid var(--cmp-border);

        border-radius: 16px;

        box-shadow: var(--cmp-shadow);

        transition:
            transform 0.22s ease,
            box-shadow 0.22s ease;
    }

    .summary-card:hover {
        transform: translateY(-3px);

        box-shadow: var(--cmp-shadow-hover);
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
        background: var(--cmp-latte-soft);
        color: #887864;
    }

    .summary-icon.pending {
        background: #F4EAD9;
        color: var(--cmp-warning);
    }

    .summary-icon.progress {
        background: #E2EEEB;
        color: var(--cmp-progress);
    }

    .summary-icon.completed {
        background: var(--cmp-sage-light);
        color: var(--cmp-sage-dark);
    }

    .summary-label {
        color: var(--cmp-text-light);

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.65px;
    }

    .summary-value {
        margin-top: 2px;

        color: var(--cmp-peacock);

        font-size: 23px;
        font-weight: 850;
    }


    /* =========================================================
       MAIN PANEL
    ========================================================= */

    .cmp-panel {
        background:
            linear-gradient(
                145deg,
                #FAF9F7 0%,
                #F8F6F2 100%
            );

        border: 1px solid var(--cmp-border);

        border-radius: 18px;

        box-shadow: var(--cmp-shadow);

        overflow: hidden;
    }

    .cmp-panel-body {
        padding: 24px;
    }


    /* =========================================================
       LIST HEADER
    ========================================================= */

    .cmp-list-header {
        margin-bottom: 18px;

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 15px;
    }

    .cmp-list-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .cmp-list-icon {
        width: 38px;
        height: 38px;

        min-width: 38px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background: var(--cmp-sage-soft);

        color: var(--cmp-sage-dark);

        font-size: 15px;
    }

    .cmp-list-title h2 {
        margin: 0;

        color: var(--cmp-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .cmp-list-title span {
        margin-top: 2px;

        display: block;

        color: var(--cmp-text-light);

        font-size: 10px;
    }


    /* =========================================================
       FILTERS
    ========================================================= */

    .cmp-filters {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .filter-select {
        width: 145px;
        min-height: 40px;

        border: 1px solid var(--cmp-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--cmp-peacock);

        font-size: 11px;

        box-shadow: none !important;
    }

    .filter-select:focus {
        border-color: var(--cmp-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.12)
            !important;
    }

    .search-box {
        position: relative;

        width: 190px;
    }

    .search-box i {
        position: absolute;

        top: 50%;
        left: 12px;

        transform: translateY(-50%);

        color: var(--cmp-text-light);

        font-size: 12px;

        pointer-events: none;
    }

    .search-box input {
        width: 100%;
        min-height: 40px;

        padding:
            8px 10px 8px 34px;

        border: 1px solid var(--cmp-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--cmp-peacock);

        font-size: 11px;

        outline: none;
    }

    .search-box input:focus {
        border-color: var(--cmp-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.12);
    }


    /* =========================================================
       TABLE
    ========================================================= */

    .cmp-table-wrap {
        overflow-x: auto;

        border: 1px solid var(--cmp-border);

        border-radius: 13px;
    }

    .cmp-table {
        width: 100%;

        min-width: 1050px;

        margin: 0;

        border-collapse: separate;
        border-spacing: 0;
    }

    .cmp-table thead th {
        padding: 13px 14px;

        background: var(--cmp-peacock);

        color: var(--cmp-snow);

        border: none;

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.55px;

        white-space: nowrap;
    }

    .cmp-table tbody td {
        padding: 15px 14px;

        vertical-align: middle;

        background:
            rgba(250, 249, 247, 0.72);

        color: var(--cmp-text-medium);

        border-bottom: 1px solid #EAE5DD;

        font-size: 12px;
    }

    .cmp-table tbody tr:last-child td {
        border-bottom: none;
    }

    .cmp-table tbody tr:hover td {
        background: var(--cmp-sage-soft);
    }


    /* =========================================================
       TABLE CONTENT
    ========================================================= */

    .resident-name {
        color: var(--cmp-peacock);

        font-weight: 800;
    }

    .unit-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;

        padding: 6px 10px;

        border-radius: 20px;

        background: var(--cmp-latte-soft);

        color: #746653;

        font-size: 10px;
        font-weight: 750;

        white-space: nowrap;
    }

    .complaint-title {
        max-width: 160px;

        color: var(--cmp-peacock);

        font-weight: 750;

        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .complaint-description {
        max-width: 230px;

        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .complaint-date {
        white-space: nowrap;

        color: var(--cmp-text-medium);
    }


    /* =========================================================
       STATUS SELECT
    ========================================================= */

    .status-select {
        width: 135px;
        min-height: 36px;

        padding-top: 5px;
        padding-bottom: 5px;

        border-radius: 9px;

        font-size: 11px;
        font-weight: 700;

        box-shadow: none !important;

        cursor: pointer;

        transition:
            border-color 0.18s ease,
            background 0.18s ease;
    }

    .status-select.pending {
        background: #F4EAD9;

        color: var(--cmp-warning);

        border: 1px solid #E4D2B4;
    }

    .status-select.in-progress {
        background: #E2EEEB;

        color: var(--cmp-progress);

        border: 1px solid #C7DCD7;
    }

    .status-select.completed {
        background: var(--cmp-sage-light);

        color: var(--cmp-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .status-select:focus {
        border-color: var(--cmp-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.12)
            !important;
    }


    /* =========================================================
       ACTION ICONS
    ========================================================= */

    .action-group {
        display: flex;
        align-items: center;
        gap: 6px;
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
            background 0.18s ease;
    }

    .action-btn:hover {
        transform: translateY(-1px);
    }

    .action-view {
        background: var(--cmp-latte-soft);

        color: #746653;

        border: 1px solid #DDD1C1;
    }

    .action-view:hover {
        background: var(--cmp-latte);

        color: #FFFFFF;
    }

    .action-delete {
        background: #F5E4E1;

        color: var(--cmp-danger);

        border: 1px solid #E7C5C0;
    }

    .action-delete:hover {
        background: var(--cmp-danger);

        color: #FFFFFF;
    }


    /* =========================================================
       EMPTY STATE
    ========================================================= */

    .empty-complaints {
        padding: 45px 20px !important;

        text-align: center;

        color: var(--cmp-text-light) !important;
    }

    .empty-complaints i {
        margin-bottom: 8px;

        display: block;

        color: var(--cmp-latte);

        font-size: 28px;
    }


    /* =========================================================
       MODAL
    ========================================================= */

    .cmp-modal .modal-content {
        border: none;

        border-radius: 18px;

        overflow: hidden;

        box-shadow:
            0 22px 55px rgba(16, 47, 48, 0.2);
    }

    .cmp-modal .modal-header {
        padding: 18px 20px;

        background: var(--cmp-peacock);

        color: #FFFFFF;

        border: none;
    }

    .cmp-modal .modal-title {
        font-size: 15px;
        font-weight: 800;
    }

    .cmp-modal .btn-close {
        filter: invert(1);

        opacity: 0.8;
    }

    .cmp-modal .modal-body {
        padding: 22px;

        background: var(--cmp-snow);
    }

    .modal-detail-label {
        margin-bottom: 4px;

        color: var(--cmp-text-light);

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.55px;
    }

    .modal-detail-value {
        margin-bottom: 17px;

        color: var(--cmp-peacock);

        font-size: 13px;
        font-weight: 650;

        line-height: 1.6;
    }


    /* =========================================================
       RESPONSIVE
    ========================================================= */

    @media (max-width: 991.98px) {

        .cmp-page {
            padding: 22px 20px;
        }

        .cmp-list-header {
            align-items: stretch;

            flex-direction: column;
        }

        .cmp-filters {
            width: 100%;
        }

        .search-box {
            flex: 1;

            width: auto;
        }
    }


    @media (max-width: 767.98px) {

        .cmp-page {
            padding: 18px 14px;
        }

        .cmp-page-title {
            font-size: 15px;
        }

        .cmp-admin-text {
            display: none;
        }

        .page-heading h1 {
            font-size: 21px;
        }

        .cmp-panel-body {
            padding: 18px;
        }

        .cmp-filters {
            flex-direction: column;
        }

        .filter-select,
        .search-box {
            width: 100%;
        }
    }


    @media (max-width: 420px) {

        .cmp-page {
            padding-left: 11px;
            padding-right: 11px;
        }

        .cmp-page-title span {
            display: none;
        }

        .summary-card {
            padding: 15px;
        }

        .summary-value {
            font-size: 20px;
        }

        .cmp-panel-body {
            padding: 15px;
        }
    }
    /* =========================================================
   DARK COMPLAINT SUMMARY CARDS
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

/* Keep each icon's original color */
.summary-card.stat-dark .summary-icon.total {
    color: #887864 !important;
}

.summary-card.stat-dark .summary-icon.pending {
    color: #A27B43 !important;
}

.summary-card.stat-dark .summary-icon.progress {
    color: #587475 !important;
}

.summary-card.stat-dark .summary-icon.completed {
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

        <div class="cmp-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="cmp-page-title">

                <i class="bi bi-chat-left-text"></i>

                <span>
                    Complaint Management
                </span>

            </h5>

        </div>


        <div class="admin-info">

            <div class="cmp-admin-text">

                <div class="cmp-admin-name">
                    <?php
                    echo htmlspecialchars($admin_name);
                    ?>
                </div>

                <div class="cmp-admin-role">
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
    <div class="cmp-page">


        <!-- PAGE HEADING -->
        <div class="page-heading">

            <h1>
                Manage Complaints
            </h1>

            <p>
                Review resident complaints, update progress
                and manage submitted issues.
            </p>

        </div>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <?php if ($error): ?>

            <div class="cmp-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?php
                    echo htmlspecialchars($error);
                    ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['updated'])): ?>

            <div class="cmp-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Complaint status updated successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['deleted'])): ?>

            <div class="cmp-alert warning">

                <i class="bi bi-trash3-fill"></i>

                <span>
                    Complaint deleted successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['delete_error'])): ?>

            <div class="cmp-alert error">

                <i class="bi bi-exclamation-triangle-fill"></i>

                <span>
                    Unable to delete complaint.
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY CARDS
        ================================================== -->
        <div class="row g-3 mb-4">


            <!-- TOTAL -->
            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon total">
                        <i class="bi bi-chat-square-text"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Total Complaints
                        </div>

                        <div class="summary-value">
                            <?php echo $total; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- PENDING -->
            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon pending">
                        <i class="bi bi-hourglass-split"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Pending
                        </div>

                        <div class="summary-value">
                            <?php echo $pending; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- IN PROGRESS -->
            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon progress">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            In Progress
                        </div>

                        <div class="summary-value">
                            <?php echo $inprogress; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- COMPLETED -->
            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon completed">
                        <i class="bi bi-check-circle"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Completed
                        </div>

                        <div class="summary-value">
                            <?php echo $completed; ?>
                        </div>

                    </div>

                </div>

            </div>


        </div>


        <!-- =================================================
             COMPLAINT LIST
        ================================================== -->
        <div class="cmp-panel">

            <div class="cmp-panel-body">


                <!-- LIST HEADER -->
                <div class="cmp-list-header">


                    <div class="cmp-list-title">

                        <div class="cmp-list-icon">
                            <i class="bi bi-list-check"></i>
                        </div>

                        <div>

                            <h2>
                                All Complaints
                            </h2>

                            <span>
                                Review and manage resident submissions
                            </span>

                        </div>

                    </div>


                    <!-- FILTERS -->
                    <div class="cmp-filters">


                        <select
                            id="filterStatus"
                            class="form-select filter-select"
                        >

                            <option value="">
                                All Status
                            </option>

                            <option value="pending">
                                Pending
                            </option>

                            <option value="in progress">
                                In Progress
                            </option>

                            <option value="completed">
                                Completed
                            </option>

                        </select>


                        <div class="search-box">

                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                id="searchInput"
                                placeholder="Search complaints..."
                                autocomplete="off"
                            >

                        </div>


                    </div>

                </div>


                <!-- TABLE -->
                <div class="cmp-table-wrap">

                    <table
                        class="cmp-table"
                        id="complaintsTable"
                    >

                        <thead>

                            <tr>
                                <th>Resident</th>
                                <th>Unit</th>
                                <th>Category</th>
                                <th>Prioriyy</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>


                        <tbody>


                        <?php
                        if (
                            $complaints &&
                            $complaints->num_rows > 0
                        ):
                        ?>


                            <?php
                            while (
                                $c = $complaints->fetch_assoc()
                            ):
                            ?>


                                <?php
                                $statusValue =
                                    strtolower(
                                        trim($c['status'])
                                    );

                                $statusClass = 'pending';

                                if (
                                    $statusValue === 'in progress'
                                ) {
                                    $statusClass =
                                        'in-progress';
                                }

                                if (
                                    $statusValue === 'completed'
                                ) {
                                    $statusClass =
                                        'completed';
                                }
                                ?>


                                <tr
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
                                                $c['resident_name']
                                                ?? 'Unknown Resident'
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <!-- UNIT -->
                                    <td>

                                        <?php
                                        if (
                                            !empty($c['unit_number'])
                                        ):
                                        ?>

                                            <span class="unit-badge">

                                                <i class="bi bi-door-closed"></i>

                                                Unit
                                                <?php
                                                echo htmlspecialchars(
                                                    $c['unit_number']
                                                );
                                                ?>

                                            </span>

                                        <?php else: ?>

                                            -

                                        <?php endif; ?>

                                    </td>

                                    <!-- CATEGORY -->

<td>

    <span class="unit-badge">

        <i class="bi bi-grid"></i>

        <?php
        echo htmlspecialchars(
            $c['category']
        );
        ?>

    </span>

</td>


<!-- PRIORITY -->

<td>

<?php

$priority =
$c['priority'];

$bg =
'#FFF3CD';

if($priority=='High')
$bg='#F8D7DA';

if($priority=='Low')
$bg='#D1E7DD';

?>

<span
class="status-badge"
style="background:<?php echo $bg; ?>;color:#333;"
>

<i class="bi bi-flag-fill"></i>

<?php
echo htmlspecialchars(
$priority
);
?>

</span>

</td>


                                    <!-- TITLE -->
                                    <td>

                                        <div
                                            class="complaint-title"
                                            title="<?php
                                            echo htmlspecialchars(
                                                $c['title']
                                                ?? ''
                                            );
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $c['title']
                                                ?? 'Untitled'
                                            );
                                            ?>

                                        </div>

                                    </td>


                                    <!-- DESCRIPTION -->
                                    <td>

                                        <div
                                            class="complaint-description"
                                            title="<?php
                                            echo htmlspecialchars(
                                                $c['description']
                                                ?? ''
                                            );
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $c['description']
                                                ?? ''
                                            );
                                            ?>

                                        </div>

                                    </td>


                                    <!-- DATE -->
                                    <td>

                                        <span class="complaint-date">

                                            <?php
                                            if (
                                                !empty(
                                                    $c['created_at']
                                                )
                                            ) {

                                                echo date(
                                                    'd M Y',
                                                    strtotime(
                                                        $c['created_at']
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

                                        <form
                                            method="POST"
                                            class="status-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?php
                                                echo (int)$c['id'];
                                                ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="update_status"
                                                value="1"
                                            >

                                            <select
                                                name="status"
                                                class="form-select status-select <?php
                                                echo $statusClass;
                                                ?>"
                                                onchange="this.form.submit()"
                                                aria-label="Update complaint status"
                                            >

                                                <option
                                                    value="pending"
                                                    <?php
                                                    echo (
                                                        $statusValue
                                                        === 'pending'
                                                    )
                                                        ? 'selected'
                                                        : '';
                                                    ?>
                                                >
                                                    Pending
                                                </option>

                                                <option
                                                    value="in progress"
                                                    <?php
                                                    echo (
                                                        $statusValue
                                                        === 'in progress'
                                                    )
                                                        ? 'selected'
                                                        : '';
                                                    ?>
                                                >
                                                    In Progress
                                                </option>

                                                <option
                                                    value="completed"
                                                    <?php
                                                    echo (
                                                        $statusValue
                                                        === 'completed'
                                                    )
                                                        ? 'selected'
                                                        : '';
                                                    ?>
                                                >
                                                    Completed
                                                </option>

                                            </select>

                                        </form>

                                    </td>


                                    <!-- ACTIONS -->
                                    <td>

                                        <div class="action-group">


                                            <!-- VIEW -->
                                            <button
                                                type="button"
                                                class="action-btn action-view"
                                                title="View complaint"
                                                aria-label="View complaint"
                                                data-bs-toggle="modal"
                                                data-bs-target="#complaintModal"
                                                data-resident="<?php
                                                echo htmlspecialchars(
                                                    $c['resident_name']
                                                    ?? 'Unknown Resident'
                                                );
                                                ?>"
                                                data-unit="<?php
                                                echo htmlspecialchars(
                                                    $c['unit_number']
                                                    ?? 'N/A'
                                                );
                                                ?>"
                                                data-title="<?php
                                                echo htmlspecialchars(
                                                    $c['title']
                                                    ?? 'Untitled'
                                                );
                                                ?>"
                                                data-description="<?php
                                                echo htmlspecialchars(
                                                    $c['description']
                                                    ?? ''
                                                );
                                                ?>"
                                                data-date="<?php
                                                echo !empty(
                                                    $c['created_at']
                                                )
                                                    ? htmlspecialchars(
                                                        date(
                                                            'd M Y',
                                                            strtotime(
                                                                $c['created_at']
                                                            )
                                                        )
                                                    )
                                                    : '-';
                                                ?>"
                                                data-status="<?php
                                                echo htmlspecialchars(
                                                    ucwords(
                                                        $statusValue
                                                    )
                                                );
                                                ?>"
                                            >
                                                <i class="bi bi-eye-fill"></i>
                                            </button>


                                            <!-- DELETE -->
                                            <a
                                                href="complaints.php?delete=<?php
                                                echo (int)$c['id'];
                                                ?>"
                                                class="action-btn action-delete"
                                                title="Delete complaint"
                                                aria-label="Delete complaint"
                                                onclick="return confirm('Delete this complaint?');"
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
                                    colspan="7"
                                    class="empty-complaints"
                                >

                                    <i class="bi bi-chat-left-text"></i>

                                    No complaints found.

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
     VIEW COMPLAINT MODAL
========================================================= -->
<div
    class="modal fade cmp-modal"
    id="complaintModal"
    tabindex="-1"
    aria-labelledby="complaintModalLabel"
    aria-hidden="true"
>

    <div
        class="modal-dialog modal-dialog-centered"
    >

        <div class="modal-content">


            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="complaintModalLabel"
                >
                    <i class="bi bi-chat-left-text me-2"></i>
                    Complaint Details
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>


            <div class="modal-body">


                <div class="modal-detail-label">
                    Resident
                </div>

                <div
                    class="modal-detail-value"
                    id="modalResident"
                >
                    -
                </div>


                <div class="modal-detail-label">
                    Unit
                </div>

                <div
                    class="modal-detail-value"
                    id="modalUnit"
                >
                    -
                </div>


                <div class="modal-detail-label">
                    Complaint Title
                </div>

                <div
                    class="modal-detail-value"
                    id="modalTitle"
                >
                    -
                </div>


                <div class="modal-detail-label">
                    Description
                </div>

                <div
                    class="modal-detail-value"
                    id="modalDescription"
                    style="white-space:pre-wrap;"
                >
                    -
                </div>


                <div class="row">


                    <div class="col-sm-6">

                        <div class="modal-detail-label">
                            Submitted Date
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
                            Current Status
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

        const complaintModal =
            document.getElementById('complaintModal');


        /* =====================================================
           EXACT FILTERING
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
                    '#complaintsTable tbody tr'
                );

            rows.forEach(
                function (row) {

                    if (
                        row.querySelector(
                            '.empty-complaints'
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
           VIEW MODAL DATA
        ====================================================== */
        if (complaintModal) {

            complaintModal.addEventListener(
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
                        'modalTitle'
                    ).textContent =
                        button.getAttribute(
                            'data-title'
                        ) || '-';

                    document.getElementById(
                        'modalDescription'
                    ).textContent =
                        button.getAttribute(
                            'data-description'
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