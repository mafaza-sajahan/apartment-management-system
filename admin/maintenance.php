<?php
session_start();

require '../db.php';
require '../log_activity.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$error = "";

/* =========================================================
   UPDATE MAINTENANCE
========================================================= */
if (isset($_POST['update_maintenance'])) {

    $id = (int)($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $worker = trim($_POST['assigned_worker'] ?? '');

    $allowed_statuses = [
        'pending',
        'in progress',
        'completed'
    ];

    if (
        $id <= 0 ||
        !in_array($status, $allowed_statuses, true)
    ) {
        $error = "Invalid maintenance update.";
    } else {

        $stmt = $conn->prepare("
            UPDATE requests
            SET status = ?, assigned_worker = ?
            WHERE id = ?
              AND type = 'maintenance'
        ");

        $stmt->bind_param("ssi", $status, $worker, $id);

        if ($stmt->execute()) {

            logActivity(
                $conn,
                $_SESSION['user_id'],
                $_SESSION['name'],
                'admin',
                "Updated maintenance. Worker: $worker. Status: $status",
                'Maintenance'
            );

            header("Location: maintenance.php?updated=1");
            exit;

        } else {
            $error = "Unable to update maintenance record.";
        }
    }
}


/* =========================================================
   DELETE MAINTENANCE
========================================================= */
if (isset($_GET['delete'])) {

    $id = (int)($_GET['delete'] ?? 0);

    if ($id <= 0) {
        header("Location: maintenance.php?delete_error=1");
        exit;
    }

    $getStmt = $conn->prepare("
        SELECT title
        FROM requests
        WHERE id = ?
          AND type = 'maintenance'
        LIMIT 1
    ");

    $getStmt->bind_param("i", $id);
    $getStmt->execute();

    $getResult = $getStmt->get_result();
    $record = $getResult->fetch_assoc();

    if (!$record) {
        header("Location: maintenance.php?delete_error=1");
        exit;
    }

    $deleteStmt = $conn->prepare("
        DELETE FROM requests
        WHERE id = ?
          AND type = 'maintenance'
    ");

    $deleteStmt->bind_param("i", $id);

    if ($deleteStmt->execute()) {

        $deletedTitle = $record['title'];

        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['name'],
            'admin',
            "Deleted maintenance request: $deletedTitle",
            'Maintenance'
        );

        header("Location: maintenance.php?deleted=1");
        exit;

    } else {
        header("Location: maintenance.php?delete_error=1");
        exit;
    }
}


/* =========================================================
   COUNTS
========================================================= */
$total = 0;
$pending = 0;
$inprogress = 0;
$completed = 0;

$countResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END)
            AS pending_count,
        SUM(CASE WHEN status = 'in progress' THEN 1 ELSE 0 END)
            AS progress_count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END)
            AS completed_count
    FROM requests
    WHERE type = 'maintenance'
");

if ($countResult) {

    $counts = $countResult->fetch_assoc();

    $total = (int)($counts['total'] ?? 0);
    $pending = (int)($counts['pending_count'] ?? 0);
    $inprogress = (int)($counts['progress_count'] ?? 0);
    $completed = (int)($counts['completed_count'] ?? 0);
}


/* =========================================================
   GET ALL MAINTENANCE
========================================================= */
$maintenance = $conn->query("
    SELECT
        requests.*,
        users.name AS resident_name,
        units.unit_number
    FROM requests
    LEFT JOIN users
        ON requests.resident_id = users.id
    LEFT JOIN units
        ON requests.unit_id = units.id
    WHERE requests.type = 'maintenance'
    ORDER BY requests.created_at DESC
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

<title>Maintenance - Apartment Hub</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
    rel="stylesheet"
>

<style>

:root {
    --mt-peacock: #102F30;
    --mt-peacock-soft: #183F40;

    --mt-sage: #627460;
    --mt-sage-dark: #4F6150;
    --mt-sage-light: #DDE5DC;
    --mt-sage-soft: #EEF3ED;

    --mt-latte: #B3A692;
    --mt-latte-light: #EAE4DB;
    --mt-latte-soft: #F3EFE9;

    --mt-snow: #FAF9F7;
    --mt-page: #F5F3EF;

    --mt-border: #DDD7CE;

    --mt-text: #102F30;
    --mt-text-medium: #596762;
    --mt-text-light: #8A918C;

    --mt-warning: #A27B43;
    --mt-danger: #A8574F;
    --mt-progress: #587475;

    --mt-shadow:
        0 5px 18px rgba(16, 47, 48, 0.055);

    --mt-shadow-hover:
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

    color: var(--mt-text);
}


/* =========================================================
   TOPBAR
========================================================= */

.mt-topbar-left {
    display: flex;
    align-items: center;
    gap: 12px;

    min-width: 0;
}

.mt-page-title {
    margin: 0;

    display: flex;
    align-items: center;
    gap: 9px;

    color: var(--mt-peacock);

    font-size: 18px;
    font-weight: 750;
}

.mt-page-title i {
    color: var(--mt-sage);
}

.mt-admin-name {
    color: var(--mt-peacock);

    font-size: 13px;
    font-weight: 700;
}

.mt-admin-role {
    margin-top: 1px;

    color: var(--mt-text-light);

    font-size: 11px;
}


/* =========================================================
   PAGE
========================================================= */

.mt-page {
    padding: 28px;
}

.page-heading {
    margin-bottom: 24px;
}

.page-heading h1 {
    margin: 0 0 5px;

    color: var(--mt-peacock);

    font-size: 25px;
    font-weight: 800;

    letter-spacing: -0.45px;
}

.page-heading p {
    margin: 0;

    color: var(--mt-text-medium);

    font-size: 13px;
}


/* =========================================================
   ALERTS
========================================================= */

.mt-alert {
    margin-bottom: 18px;

    padding: 13px 16px;

    display: flex;
    align-items: center;
    gap: 10px;

    border-radius: 12px;

    font-size: 13px;
    font-weight: 650;
}

.mt-alert.success {
    background: var(--mt-sage-soft);

    color: var(--mt-sage-dark);

    border: 1px solid #CBD8C9;
}

.mt-alert.warning {
    background: var(--mt-latte-soft);

    color: #746653;

    border: 1px solid #DDD1C1;
}

.mt-alert.error {
    background: #F5E4E1;

    color: var(--mt-danger);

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

    border: 1px solid var(--mt-border);

    border-radius: 16px;

    box-shadow: var(--mt-shadow);

    transition:
        transform 0.22s ease,
        box-shadow 0.22s ease;
}

.summary-card:hover {
    transform: translateY(-3px);

    box-shadow: var(--mt-shadow-hover);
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
    background: var(--mt-latte-soft);
    color: #887864;
}

.summary-icon.pending {
    background: #F4EAD9;
    color: var(--mt-warning);
}

.summary-icon.progress {
    background: #E2EEEB;
    color: var(--mt-progress);
}

.summary-icon.completed {
    background: var(--mt-sage-light);
    color: var(--mt-sage-dark);
}

.summary-label {
    color: var(--mt-text-light);

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.65px;
}

.summary-value {
    margin-top: 2px;

    color: var(--mt-peacock);

    font-size: 23px;
    font-weight: 850;
}


/* =========================================================
   PANEL
========================================================= */

.mt-panel {
    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #F8F6F2 100%
        );

    border: 1px solid var(--mt-border);

    border-radius: 18px;

    box-shadow: var(--mt-shadow);

    overflow: hidden;
}

.mt-panel-body {
    padding: 24px;
}


/* =========================================================
   LIST HEADER
========================================================= */

.mt-list-header {
    margin-bottom: 18px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;
}

.mt-list-title {
    display: flex;
    align-items: center;
    gap: 10px;
}

.mt-list-icon {
    width: 38px;
    height: 38px;

    min-width: 38px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background: var(--mt-sage-soft);

    color: var(--mt-sage-dark);

    font-size: 15px;
}

.mt-list-title h2 {
    margin: 0;

    color: var(--mt-peacock);

    font-size: 15px;
    font-weight: 800;
}

.mt-list-title span {
    margin-top: 2px;

    display: block;

    color: var(--mt-text-light);

    font-size: 10px;
}


/* =========================================================
   FILTERS
========================================================= */

.mt-filters {
    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-select {
    width: 145px;
    min-height: 40px;

    border: 1px solid var(--mt-border);

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--mt-peacock);

    font-size: 11px;

    box-shadow: none !important;
}

.filter-select:focus {
    border-color: var(--mt-sage);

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

    color: var(--mt-text-light);

    font-size: 12px;

    pointer-events: none;
}

.search-box input {
    width: 100%;
    min-height: 40px;

    padding:
        8px 10px 8px 34px;

    border: 1px solid var(--mt-border);

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--mt-peacock);

    font-size: 11px;

    outline: none;
}

.search-box input:focus {
    border-color: var(--mt-sage);

    box-shadow:
        0 0 0 3px rgba(98, 116, 96, 0.12);
}


/* =========================================================
   TABLE
========================================================= */

.mt-table-wrap {
    overflow-x: auto;

    border: 1px solid var(--mt-border);

    border-radius: 13px;
}

.mt-table {
    width: 100%;

    min-width: 1180px;

    margin: 0;

    border-collapse: separate;
    border-spacing: 0;
}

.mt-table thead th {
    padding: 13px 14px;

    background: var(--mt-peacock);

    color: var(--mt-snow);

    border: none;

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.55px;

    white-space: nowrap;
}

.mt-table tbody td {
    padding: 15px 14px;

    vertical-align: middle;

    background:
        rgba(250, 249, 247, 0.72);

    color: var(--mt-text-medium);

    border-bottom: 1px solid #EAE5DD;

    font-size: 12px;
}

.mt-table tbody tr:last-child td {
    border-bottom: none;
}

.mt-table tbody tr:hover td {
    background: var(--mt-sage-soft);
}


/* =========================================================
   CONTENT
========================================================= */

.resident-name {
    color: var(--mt-peacock);

    font-weight: 800;
}

.unit-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;

    padding: 6px 10px;

    border-radius: 20px;

    background: var(--mt-latte-soft);

    color: #746653;

    font-size: 10px;
    font-weight: 750;

    white-space: nowrap;
}

.request-title {
    max-width: 150px;

    color: var(--mt-peacock);

    font-weight: 750;

    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.request-description {
    max-width: 190px;

    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.worker-display {
    display: inline-flex;
    align-items: center;
    gap: 6px;

    color: var(--mt-text-medium);

    white-space: nowrap;
}

.worker-display i {
    color: var(--mt-sage);
}


/* =========================================================
   UPDATE FORM
========================================================= */

.update-form {
    width: 155px;
}

.worker-input {
    width: 100%;
    min-height: 34px;

    margin-bottom: 6px;

    padding: 6px 9px;

    border: 1px solid var(--mt-border);

    border-radius: 8px;

    background: #FFFFFF;

    color: var(--mt-peacock);

    font-size: 10px;

    outline: none;
}

.worker-input:focus {
    border-color: var(--mt-sage);

    box-shadow:
        0 0 0 3px rgba(98, 116, 96, 0.11);
}

.status-select {
    width: 100%;
    min-height: 34px;

    margin-bottom: 6px;

    padding-top: 5px;
    padding-bottom: 5px;

    border-radius: 8px;

    font-size: 10px;
    font-weight: 700;

    box-shadow: none !important;
}

.status-select.pending {
    background: #F4EAD9;
    color: var(--mt-warning);
    border: 1px solid #E4D2B4;
}

.status-select.in-progress {
    background: #E2EEEB;
    color: var(--mt-progress);
    border: 1px solid #C7DCD7;
}

.status-select.completed {
    background: var(--mt-sage-light);
    color: var(--mt-sage-dark);
    border: 1px solid #CBD8C9;
}

.btn-save-update {
    width: 100%;
    min-height: 33px;

    border: none;

    border-radius: 8px;

    background:
        linear-gradient(
            135deg,
            var(--mt-sage),
            var(--mt-sage-dark)
        );

    color: #FFFFFF;

    font-size: 10px;
    font-weight: 750;

    transition:
        transform 0.18s ease,
        box-shadow 0.18s ease;
}

.btn-save-update:hover {
    color: #FFFFFF;

    transform: translateY(-1px);

    box-shadow:
        0 6px 14px rgba(98, 116, 96, 0.2);
}


/* =========================================================
   ACTIONS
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
    background: var(--mt-latte-soft);

    color: #746653;

    border: 1px solid #DDD1C1;
}

.action-view:hover {
    background: var(--mt-latte);

    color: #FFFFFF;
}

.action-delete {
    background: #F5E4E1;

    color: var(--mt-danger);

    border: 1px solid #E7C5C0;
}

.action-delete:hover {
    background: var(--mt-danger);

    color: #FFFFFF;
}


/* =========================================================
   EMPTY
========================================================= */

.empty-maintenance {
    padding: 45px 20px !important;

    text-align: center;

    color: var(--mt-text-light) !important;
}

.empty-maintenance i {
    margin-bottom: 8px;

    display: block;

    color: var(--mt-latte);

    font-size: 28px;
}


/* =========================================================
   MODAL
========================================================= */

.mt-modal .modal-content {
    border: none;

    border-radius: 18px;

    overflow: hidden;

    box-shadow:
        0 22px 55px rgba(16, 47, 48, 0.2);
}

.mt-modal .modal-header {
    padding: 18px 20px;

    background: var(--mt-peacock);

    color: #FFFFFF;

    border: none;
}

.mt-modal .modal-title {
    font-size: 15px;
    font-weight: 800;
}

.mt-modal .btn-close {
    filter: invert(1);

    opacity: 0.8;
}

.mt-modal .modal-body {
    padding: 22px;

    background: var(--mt-snow);
}

.modal-detail-label {
    margin-bottom: 4px;

    color: var(--mt-text-light);

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.55px;
}

.modal-detail-value {
    margin-bottom: 17px;

    color: var(--mt-peacock);

    font-size: 13px;
    font-weight: 650;

    line-height: 1.6;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 991.98px) {

    .mt-page {
        padding: 22px 20px;
    }

    .mt-list-header {
        align-items: stretch;

        flex-direction: column;
    }

    .mt-filters {
        width: 100%;
    }

    .search-box {
        flex: 1;

        width: auto;
    }
}


@media (max-width: 767.98px) {

    .mt-page {
        padding: 18px 14px;
    }

    .mt-page-title {
        font-size: 15px;
    }

    .mt-admin-text {
        display: none;
    }

    .page-heading h1 {
        font-size: 21px;
    }

    .mt-panel-body {
        padding: 18px;
    }

    .mt-filters {
        flex-direction: column;
    }

    .filter-select,
    .search-box {
        width: 100%;
    }
}


@media (max-width: 420px) {

    .mt-page {
        padding-left: 11px;
        padding-right: 11px;
    }

    .mt-page-title span {
        display: none;
    }

    .summary-card {
        padding: 15px;
    }

    .summary-value {
        font-size: 20px;
    }

    .mt-panel-body {
        padding: 15px;
    }
}
/* =========================================================
   DARK MAINTENANCE SUMMARY CARDS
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

/* Total icon */
.summary-card.stat-dark .summary-icon.total {
    color: #887864 !important;
}

/* Pending icon */
.summary-card.stat-dark .summary-icon.pending {
    color: #A27B43 !important;
}

/* In Progress icon */
.summary-card.stat-dark .summary-icon.progress {
    color: #587475 !important;
}

/* Completed icon */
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

        <div class="mt-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="mt-page-title">

                <i class="bi bi-tools"></i>

                <span>
                    Maintenance Management
                </span>

            </h5>

        </div>


        <div class="admin-info">

            <div class="mt-admin-text">

                <div class="mt-admin-name">
                    <?php echo htmlspecialchars($admin_name); ?>
                </div>

                <div class="mt-admin-role">
                    Administrator
                </div>

            </div>

            <div class="admin-avatar">
                <?php echo htmlspecialchars($admin_initial); ?>
            </div>

        </div>

    </div>


    <!-- =====================================================
         PAGE
    ====================================================== -->
    <div class="mt-page">


        <!-- PAGE HEADING -->
        <div class="page-heading">

            <h1>
                Manage Maintenance
            </h1>

            <p>
                Review maintenance requests, assign workers
                and track repair progress.
            </p>

        </div>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <?php if ($error): ?>

            <div class="mt-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?php echo htmlspecialchars($error); ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['updated'])): ?>

            <div class="mt-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Maintenance record updated successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['deleted'])): ?>

            <div class="mt-alert warning">

                <i class="bi bi-trash3-fill"></i>

                <span>
                    Maintenance record deleted successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['delete_error'])): ?>

            <div class="mt-alert error">

                <i class="bi bi-exclamation-triangle-fill"></i>

                <span>
                    Unable to delete maintenance record.
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY CARDS
        ================================================== -->
        <div class="row g-3 mb-4">


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon total">
                        <i class="bi bi-tools"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Total Requests
                        </div>

                        <div class="summary-value">
                            <?php echo $total; ?>
                        </div>

                    </div>

                </div>

            </div>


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
             MAINTENANCE LIST
        ================================================== -->
        <div class="mt-panel">

            <div class="mt-panel-body">


                <!-- HEADER -->
                <div class="mt-list-header">


                    <div class="mt-list-title">

                        <div class="mt-list-icon">
                            <i class="bi bi-wrench-adjustable"></i>
                        </div>

                        <div>

                            <h2>
                                All Maintenance Requests
                            </h2>

                            <span>
                                Assign workers and manage request progress
                            </span>

                        </div>

                    </div>


                    <!-- FILTERS -->
                    <div class="mt-filters">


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
                                placeholder="Search requests..."
                                autocomplete="off"
                            >

                        </div>


                    </div>

                </div>


                <!-- TABLE -->
                <div class="mt-table-wrap">

                    <table
                        class="mt-table"
                        id="maintenanceTable"
                    >

                        <thead>

                            <tr>
                                <th>Resident</th>
                                <th>Unit</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Worker</th>
                                <th>Date</th>
                                <th>Update</th>
                                <th>Actions</th>
                            </tr>

                        </thead>


                        <tbody>


                        <?php
                        if (
                            $maintenance &&
                            $maintenance->num_rows > 0
                        ):
                        ?>


                            <?php
                            while (
                                $m = $maintenance->fetch_assoc()
                            ):
                            ?>


                                <?php
                                $statusValue =
                                    strtolower(
                                        trim($m['status'] ?? 'pending')
                                    );

                                $statusClass = 'pending';

                                if ($statusValue === 'in progress') {
                                    $statusClass = 'in-progress';
                                }

                                if ($statusValue === 'completed') {
                                    $statusClass = 'completed';
                                }

                                $residentName =
                                    $m['resident_name']
                                    ?? 'Unknown Resident';

                                $unitNumber =
                                    $m['unit_number']
                                    ?? 'N/A';

                                $title =
                                    $m['title']
                                    ?? 'Untitled';

                                $description =
                                    $m['description']
                                    ?? '';

                                $worker =
                                    $m['assigned_worker']
                                    ?? '';
                                ?>


                                <tr
                                    data-status="<?php
                                    echo htmlspecialchars($statusValue);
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


                                    <!-- TITLE -->
                                    <td>

                                        <div
                                            class="request-title"
                                            title="<?php
                                            echo htmlspecialchars($title);
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars($title);
                                            ?>

                                        </div>

                                    </td>


                                    <!-- DESCRIPTION -->
                                    <td>

                                        <div
                                            class="request-description"
                                            title="<?php
                                            echo htmlspecialchars(
                                                $description
                                            );
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $description
                                            );
                                            ?>

                                        </div>

                                    </td>


                                    <!-- WORKER -->
                                    <td>

                                        <?php if ($worker !== ''): ?>

                                            <span class="worker-display">

                                                <i class="bi bi-person-gear"></i>

                                                <?php
                                                echo htmlspecialchars(
                                                    $worker
                                                );
                                                ?>

                                            </span>

                                        <?php else: ?>

                                            <span
                                                style="color:var(--mt-text-light)"
                                            >
                                                Not assigned
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- DATE -->
                                    <td style="white-space:nowrap;">

                                        <?php
                                        if (!empty($m['created_at'])) {

                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $m['created_at']
                                                )
                                            );

                                        } else {

                                            echo '-';
                                        }
                                        ?>

                                    </td>


                                    <!-- UPDATE -->
                                    <td>

                                        <form
                                            method="POST"
                                            class="update-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?php
                                                echo (int)$m['id'];
                                                ?>"
                                            >


                                            <input
                                                type="text"
                                                name="assigned_worker"
                                                class="worker-input"
                                                placeholder="Worker name"
                                                value="<?php
                                                echo htmlspecialchars(
                                                    $worker
                                                );
                                                ?>"
                                            >


                                            <select
                                                name="status"
                                                class="form-select status-select <?php
                                                echo $statusClass;
                                                ?>"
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


                                            <button
                                                type="submit"
                                                name="update_maintenance"
                                                class="btn-save-update"
                                            >
                                                <i class="bi bi-check2 me-1"></i>
                                                Save Update
                                            </button>

                                        </form>

                                    </td>


                                    <!-- ACTIONS -->
                                    <td>

                                        <div class="action-group">


                                            <!-- VIEW -->
                                            <button
                                                type="button"
                                                class="action-btn action-view"
                                                title="View request"
                                                aria-label="View request"
                                                data-bs-toggle="modal"
                                                data-bs-target="#maintenanceModal"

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

                                                data-title="<?php
                                                echo htmlspecialchars(
                                                    $title
                                                );
                                                ?>"

                                                data-description="<?php
                                                echo htmlspecialchars(
                                                    $description
                                                );
                                                ?>"

                                                data-worker="<?php
                                                echo htmlspecialchars(
                                                    $worker !== ''
                                                        ? $worker
                                                        : 'Not assigned'
                                                );
                                                ?>"

                                                data-date="<?php
                                                echo !empty(
                                                    $m['created_at']
                                                )
                                                    ? htmlspecialchars(
                                                        date(
                                                            'd M Y',
                                                            strtotime(
                                                                $m['created_at']
                                                            )
                                                        )
                                                    )
                                                    : '-';
                                                ?>"

                                                data-status="<?php
                                                echo htmlspecialchars(
                                                    ucwords($statusValue)
                                                );
                                                ?>"
                                            >
                                                <i class="bi bi-eye-fill"></i>
                                            </button>


                                            <!-- DELETE -->
                                            <a
                                                href="maintenance.php?delete=<?php
                                                echo (int)$m['id'];
                                                ?>"
                                                class="action-btn action-delete"
                                                title="Delete request"
                                                aria-label="Delete request"
                                                onclick="return confirm('Delete this maintenance record?');"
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
                                    colspan="8"
                                    class="empty-maintenance"
                                >

                                    <i class="bi bi-tools"></i>

                                    No maintenance requests found.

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
     VIEW MAINTENANCE MODAL
========================================================= -->
<div
    class="modal fade mt-modal"
    id="maintenanceModal"
    tabindex="-1"
    aria-labelledby="maintenanceModalLabel"
    aria-hidden="true"
>

    <div
        class="modal-dialog modal-dialog-centered"
    >

        <div class="modal-content">


            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="maintenanceModalLabel"
                >
                    <i class="bi bi-tools me-2"></i>
                    Maintenance Details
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
                    Request Title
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
                            Assigned Worker
                        </div>

                        <div
                            class="modal-detail-value"
                            id="modalWorker"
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

        const maintenanceModal =
            document.getElementById('maintenanceModal');


        /* =====================================================
           SEARCH + STATUS FILTER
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
                    '#maintenanceTable tbody tr'
                );

            rows.forEach(
                function (row) {

                    if (
                        row.querySelector(
                            '.empty-maintenance'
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
           CHANGE STATUS SELECT COLOUR
        ====================================================== */
        document.querySelectorAll(
            '.status-select'
        ).forEach(
            function (select) {

                select.addEventListener(
                    'change',
                    function () {

                        this.classList.remove(
                            'pending',
                            'in-progress',
                            'completed'
                        );

                        if (
                            this.value === 'in progress'
                        ) {
                            this.classList.add(
                                'in-progress'
                            );

                        } else {

                            this.classList.add(
                                this.value
                            );
                        }
                    }
                );
            }
        );


        /* =====================================================
           VIEW MODAL
        ====================================================== */
        if (maintenanceModal) {

            maintenanceModal.addEventListener(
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
                        'modalWorker'
                    ).textContent =
                        button.getAttribute(
                            'data-worker'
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