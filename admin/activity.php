<?php
session_start();

require '../db.php';

/* =========================================================
   ACCESS CONTROL
========================================================= */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}


/* =========================================================
   CLEAR ALL LOGS
========================================================= */
if (isset($_GET['clear']) && $_GET['clear'] === '1') {

    if ($conn->query("DELETE FROM activity_log")) {

        header("Location: activity.php?cleared=1");
        exit;

    } else {

        header("Location: activity.php?clear_error=1");
        exit;
    }
}


/* =========================================================
   FILTER VALUES
========================================================= */
$filter = trim($_GET['module'] ?? '');
$search = trim($_GET['search'] ?? '');

$allowed_modules = [
    'Residents',
    'Units',
    'Rents',
    'Utilities',
    'Complaints',
    'Maintenance',
    'Parking',
    'Emergency',
    'Notifications',
    'Announcements'
];

if (
    $filter !== '' &&
    !in_array($filter, $allowed_modules, true)
) {
    $filter = '';
}


/* =========================================================
   GET FILTERED LOGS
   Prepared statements for safer filtering
========================================================= */
$sql = "
    SELECT *
    FROM activity_log
    WHERE 1 = 1
";

$params = [];
$types = '';

if ($filter !== '') {

    $sql .= " AND module = ?";

    $params[] = $filter;
    $types .= 's';
}

if ($search !== '') {

    $sql .= "
        AND (
            user_name LIKE ?
            OR action LIKE ?
            OR role LIKE ?
            OR module LIKE ?
        )
    ";

    $searchTerm = '%' . $search . '%';

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= 'ssss';
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

$logs = [];

if ($stmt) {

    if (!empty($params)) {

        $stmt->bind_param(
            $types,
            ...$params
        );
    }

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result) {

        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
    }

    $stmt->close();
}


/* =========================================================
   SUMMARY COUNTS
========================================================= */
$total = 0;
$today = 0;
$admin_actions = 0;
$resident_actions = 0;

$countResult = $conn->query("
    SELECT

        COUNT(*) AS total,

        SUM(
            CASE
                WHEN DATE(created_at) = CURDATE()
                THEN 1 ELSE 0
            END
        ) AS today_count,

        SUM(
            CASE
                WHEN role = 'admin'
                THEN 1 ELSE 0
            END
        ) AS admin_count,

        SUM(
            CASE
                WHEN role = 'resident'
                THEN 1 ELSE 0
            END
        ) AS resident_count

    FROM activity_log
");

if ($countResult) {

    $counts = $countResult->fetch_assoc();

    $total =
        (int)($counts['total'] ?? 0);

    $today =
        (int)($counts['today_count'] ?? 0);

    $admin_actions =
        (int)($counts['admin_count'] ?? 0);

    $resident_actions =
        (int)($counts['resident_count'] ?? 0);
}


/* =========================================================
   ADMIN DETAILS
========================================================= */
$admin_name =
    $_SESSION['name'] ?? 'Admin';

$admin_initial =
    strtoupper(
        substr($admin_name, 0, 1)
    );

$record_count = count($logs);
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
    Activity Log - Apartment Hub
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
========================================================= */

:root {

    --ac-peacock: #102F30;
    --ac-peacock-soft: #183F40;

    --ac-sage: #627460;
    --ac-sage-dark: #4F6150;
    --ac-sage-light: #DDE5DC;
    --ac-sage-soft: #EEF3ED;

    --ac-latte: #B3A692;
    --ac-latte-light: #EAE4DB;
    --ac-latte-soft: #F3EFE9;

    --ac-snow: #FAF9F7;
    --ac-page: #F5F3EF;

    --ac-border: #DDD7CE;

    --ac-text: #102F30;
    --ac-text-medium: #596762;
    --ac-text-light: #8A918C;

    --ac-warning: #A27B43;
    --ac-warning-soft: #F4EAD9;

    --ac-danger: #A8574F;
    --ac-danger-soft: #F5E4E1;

    --ac-info: #587475;
    --ac-info-soft: #E4ECEB;

    --ac-shadow:
        0 5px 18px
        rgba(16, 47, 48, 0.055);

    --ac-shadow-hover:
        0 14px 34px
        rgba(16, 47, 48, 0.11);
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

    color: var(--ac-text);
}


/* =========================================================
   TOPBAR
========================================================= */

.ac-topbar-left {

    display: flex;
    align-items: center;
    gap: 12px;

    min-width: 0;
}

.ac-page-title {

    margin: 0;

    display: flex;
    align-items: center;
    gap: 9px;

    color: var(--ac-peacock);

    font-size: 18px;
    font-weight: 750;
}

.ac-page-title i {

    color: var(--ac-sage);
}

.ac-admin-name {

    color: var(--ac-peacock);

    font-size: 13px;
    font-weight: 700;
}

.ac-admin-role {

    margin-top: 1px;

    color: var(--ac-text-light);

    font-size: 11px;
}


/* =========================================================
   PAGE
========================================================= */

.ac-page {

    padding: 28px;
}

.page-heading {

    margin-bottom: 24px;
}

.page-heading h1 {

    margin: 0 0 5px;

    color: var(--ac-peacock);

    font-size: 25px;
    font-weight: 800;

    letter-spacing: -0.45px;
}

.page-heading p {

    margin: 0;

    color: var(--ac-text-medium);

    font-size: 13px;
}


/* =========================================================
   ALERTS
========================================================= */

.ac-alert {

    margin-bottom: 18px;

    padding: 13px 16px;

    display: flex;
    align-items: center;
    gap: 10px;

    border-radius: 12px;

    font-size: 13px;
    font-weight: 650;
}

.ac-alert.success {

    background: var(--ac-sage-soft);

    color: var(--ac-sage-dark);

    border:
        1px solid #CBD8C9;
}

.ac-alert.error {

    background: var(--ac-danger-soft);

    color: var(--ac-danger);

    border:
        1px solid #E7C5C0;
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

    border:
        1px solid var(--ac-border);

    border-radius: 16px;

    box-shadow:
        var(--ac-shadow);

    transition:
        transform 0.22s ease,
        box-shadow 0.22s ease;
}

.summary-card:hover {

    transform:
        translateY(-3px);

    box-shadow:
        var(--ac-shadow-hover);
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

    background:
        var(--ac-latte-soft);

    color: #887864;
}

.summary-icon.today {

    background:
        var(--ac-info-soft);

    color:
        var(--ac-info);
}

.summary-icon.admin {

    background:
        var(--ac-sage-soft);

    color:
        var(--ac-sage-dark);
}

.summary-icon.resident {

    background:
        var(--ac-warning-soft);

    color:
        var(--ac-warning);
}

.summary-label {

    color:
        var(--ac-text-light);

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.65px;
}

.summary-value {

    margin-top: 2px;

    color:
        var(--ac-peacock);

    font-size: 23px;
    font-weight: 850;
}


/* =========================================================
   PANEL
========================================================= */

.ac-panel {

    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #F8F6F2 100%
        );

    border:
        1px solid var(--ac-border);

    border-radius: 18px;

    box-shadow:
        var(--ac-shadow);

    overflow: hidden;
}

.ac-panel-body {

    padding: 22px;
}

.ac-panel-title {

    display: flex;
    align-items: center;
    gap: 10px;
}

.ac-panel-icon {

    width: 38px;
    height: 38px;

    min-width: 38px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background:
        var(--ac-sage-soft);

    color:
        var(--ac-sage-dark);

    font-size: 15px;
}

.ac-panel-title h2 {

    margin: 0;

    color:
        var(--ac-peacock);

    font-size: 15px;
    font-weight: 800;
}

.ac-panel-title span {

    margin-top: 2px;

    display: block;

    color:
        var(--ac-text-light);

    font-size: 10px;
}


/* =========================================================
   FILTER BAR
========================================================= */

.filter-panel {

    margin-bottom: 24px;
}

.filter-form {

    display: flex;
    align-items: center;

    flex-wrap: wrap;

    gap: 10px;
}

.search-box {

    position: relative;

    flex:
        1 1 260px;

    max-width: 330px;
}

.search-box i {

    position: absolute;

    top: 50%;
    left: 13px;

    transform:
        translateY(-50%);

    color:
        var(--ac-text-light);

    font-size: 12px;

    pointer-events: none;
}

.search-box input {

    width: 100%;

    min-height: 42px;

    padding:
        8px 12px
        8px 37px;

    border:
        1px solid var(--ac-border);

    border-radius: 10px;

    background: #FFFFFF;

    color:
        var(--ac-peacock);

    font-size: 12px;

    outline: none;
}

.filter-select {

    width: 175px;

    min-height: 42px;

    border:
        1px solid var(--ac-border);

    border-radius: 10px;

    background: #FFFFFF;

    color:
        var(--ac-peacock);

    font-size: 12px;

    box-shadow:
        none !important;
}

.search-box input:focus,
.filter-select:focus {

    border-color:
        var(--ac-sage);

    box-shadow:
        0 0 0 3px
        rgba(98, 116, 96, 0.12)
        !important;
}

.btn-filter {

    min-height: 42px;

    padding:
        8px 18px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 7px;

    border: none;

    border-radius: 10px;

    background:
        linear-gradient(
            135deg,
            var(--ac-peacock),
            var(--ac-peacock-soft)
        );

    color: #FFFFFF;

    font-size: 11px;
    font-weight: 750;

    text-decoration: none;
}

.btn-filter:hover {

    color: #FFFFFF;

    box-shadow:
        0 7px 16px
        rgba(16, 47, 48, 0.16);
}

.btn-reset {

    min-height: 42px;

    padding:
        8px 18px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 7px;

    border:
        1px solid #DDD1C1;

    border-radius: 10px;

    background:
        var(--ac-latte-soft);

    color: #746653;

    font-size: 11px;
    font-weight: 750;

    text-decoration: none;
}

.btn-reset:hover {

    background:
        var(--ac-latte-light);

    color:
        var(--ac-peacock);
}

.btn-clear-all {

    min-height: 42px;

    padding:
        8px 18px;

    margin-left: auto;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 7px;

    border:
        1px solid #E7C5C0;

    border-radius: 10px;

    background:
        var(--ac-danger-soft);

    color:
        var(--ac-danger);

    font-size: 11px;
    font-weight: 750;

    text-decoration: none;

    transition:
        background 0.18s ease,
        color 0.18s ease,
        transform 0.18s ease;
}

.btn-clear-all:hover {

    background:
        var(--ac-danger);

    color: #FFFFFF;

    transform:
        translateY(-1px);
}


/* =========================================================
   TABLE HEADER
========================================================= */

.table-panel-header {

    margin-bottom: 18px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 14px;
}

.records-badge {

    display: inline-flex;
    align-items: center;

    padding:
        6px 11px;

    border-radius: 20px;

    background:
        var(--ac-latte-soft);

    color: #da8815;

    font-size: 10px;
    font-weight: 750;
}


/* =========================================================
   TABLE
========================================================= */

.ac-table-wrap {

    overflow-x: auto;

    border:
        1px solid var(--ac-border);

    border-radius: 13px;
}

.ac-table {

    width: 100%;

    min-width: 900px;

    margin: 0;

    border-collapse:
        separate;

    border-spacing: 0;
}

.ac-table thead th {

    padding:
        13px 14px;

    background:
        var(--ac-peacock);

    color:
        var(--ac-snow);

    border: none;

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.55px;

    white-space: nowrap;
}

.ac-table tbody td {

    padding:
        15px 14px;

    vertical-align: middle;

    background:
        rgba(
            250,
            249,
            247,
            0.72
        );

    color:
        var(--ac-text-medium);

    border-bottom:
        1px solid #EAE5DD;

    font-size: 12px;
}

.ac-table tbody tr:last-child td {

    border-bottom: none;
}

.ac-table tbody tr:hover td {

    background:
        var(--ac-sage-soft);
}

.row-number {

    color:
        var(--ac-text-light);

    font-weight: 700;
}

.user-name {

    color:
        var(--ac-peacock);

    font-weight: 800;
}

.action-text {

    max-width: 320px;

    color:
        var(--ac-text-medium);

    line-height: 1.5;
}


/* =========================================================
   ROLE BADGES
========================================================= */

.role-badge {

    display: inline-flex;
    align-items: center;
    gap: 5px;

    padding:
        6px 10px;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 750;

    white-space: nowrap;
}

.role-badge.admin {

    background:
        var(--ac-sage-soft);

    color:
        var(--ac-sage-dark);
}

.role-badge.resident {

    background:
        var(--ac-info-soft);

    color:
        var(--ac-info);
}


/* =========================================================
   MODULE BADGE
========================================================= */

.module-badge {

    display: inline-flex;
    align-items: center;

    padding:
        6px 10px;

    border-radius: 20px;

    background:
        var(--ac-latte-soft);

    color: #bd7107;

    font-size: 10px;
    font-weight: 750;

    white-space: nowrap;
}


/* =========================================================
   DATE
========================================================= */

.activity-date {

    display: flex;
    align-items: center;
    gap: 5px;

    color:
        var(--ac-text-light);

    font-size: 10px;

    white-space: nowrap;
}


/* =========================================================
   EMPTY STATE
========================================================= */

.empty-state {

    padding:
        50px 20px !important;

    text-align: center;

    color:
        var(--ac-text-light)
        !important;
}

.empty-state i {

    margin-bottom: 10px;

    display: block;

    color:
        var(--ac-latte);

    font-size: 30px;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1199.98px) {

    .btn-clear-all {

        margin-left: 0;
    }
}


@media (max-width: 991.98px) {

    .ac-page {

        padding:
            22px 20px;
    }

    .search-box {

        max-width: none;
    }
}


@media (max-width: 767.98px) {

    .ac-page {

        padding:
            18px 14px;
    }

    .ac-page-title {

        font-size: 15px;
    }

    .ac-admin-text {

        display: none;
    }

    .page-heading h1 {

        font-size: 21px;
    }

    .ac-panel-body {

        padding: 17px;
    }

    .filter-form {

        flex-direction: column;

        align-items: stretch;
    }

    .search-box,
    .filter-select,
    .btn-filter,
    .btn-reset,
    .btn-clear-all {

        width: 100%;

        max-width: none;
    }

    .search-box {

        flex: none;
    }

    .table-panel-header {

        align-items: flex-start;

        flex-direction: column;
    }
}


@media (max-width: 420px) {

    .ac-page {

        padding-left: 11px;
        padding-right: 11px;
    }

    .ac-page-title span {

        display: none;
    }

    .summary-card {

        padding: 15px;
    }

    .summary-value {

        font-size: 20px;
    }

    .ac-panel-body {

        padding: 14px;
    }
}
/* =========================================================
   DARK ACTIVITY SUMMARY CARDS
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

/* Total Activities icon */
.summary-card.stat-dark .summary-icon.total {
    color: #887864 !important;
}

/* Today icon */
.summary-card.stat-dark .summary-icon.today {
    color: #587475 !important;
}

/* Admin Actions icon */
.summary-card.stat-dark .summary-icon.admin {
    color: #4F6150 !important;
}

/* Resident Actions icon */
.summary-card.stat-dark .summary-icon.resident {
    color: #A27B43 !important;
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


        <div class="ac-topbar-left">


            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >

                <i class="bi bi-list"></i>

            </button>


            <h5 class="ac-page-title">

                <i class="bi bi-clock-history"></i>

                <span>
                    Activity Log
                </span>

            </h5>


        </div>


        <div class="admin-info">


            <div class="ac-admin-text">


                <div class="ac-admin-name">

                    <?php
                    echo htmlspecialchars(
                        $admin_name
                    );
                    ?>

                </div>


                <div class="ac-admin-role">

                    Administrator

                </div>


            </div>


            <div class="admin-avatar">

                <?php
                echo htmlspecialchars(
                    $admin_initial
                );
                ?>

            </div>


        </div>


    </div>


    <!-- =====================================================
         PAGE
    ====================================================== -->
    <div class="ac-page">


        <!-- PAGE HEADING -->
        <div class="page-heading">


            <h1>
                System Activity
            </h1>


            <p>
                Review administrator and resident actions
                recorded across the apartment management system.
            </p>


        </div>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <?php if (isset($_GET['cleared'])): ?>


            <div class="ac-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Activity log cleared successfully.
                </span>

            </div>


        <?php endif; ?>


        <?php if (isset($_GET['clear_error'])): ?>


            <div class="ac-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    Unable to clear activity logs.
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

                        <i class="bi bi-list-ul"></i>

                    </div>


                    <div>


                        <div class="summary-label">

                            Total Activities

                        </div>


                        <div class="summary-value">

                            <?php echo $total; ?>

                        </div>


                    </div>


                </div>


            </div>


            <!-- TODAY -->
            <div class="col-xl-3 col-md-6">


                <div class="summary-card stat-dark">


                    <div class="summary-icon today">

                        <i class="bi bi-calendar-day"></i>

                    </div>


                    <div>


                        <div class="summary-label">

                            Today

                        </div>


                        <div class="summary-value">

                            <?php echo $today; ?>

                        </div>


                    </div>


                </div>


            </div>


            <!-- ADMIN -->
            <div class="col-xl-3 col-md-6">


                <div class="summary-card stat-dark">


                    <div class="summary-icon admin">

                        <i class="bi bi-person-gear"></i>

                    </div>


                    <div>


                        <div class="summary-label">

                            Admin Actions

                        </div>


                        <div class="summary-value">

                            <?php
                            echo $admin_actions;
                            ?>

                        </div>


                    </div>


                </div>


            </div>


            <!-- RESIDENT -->
            <div class="col-xl-3 col-md-6">


                <div class="summary-card stat-dark">


                    <div class="summary-icon resident">

                        <i class="bi bi-people"></i>

                    </div>


                    <div>


                        <div class="summary-label">

                            Resident Actions

                        </div>


                        <div class="summary-value">

                            <?php
                            echo $resident_actions;
                            ?>

                        </div>


                    </div>


                </div>


            </div>


        </div>


        <!-- =================================================
             FILTER PANEL
        ================================================== -->
        <div class="ac-panel filter-panel">


            <div class="ac-panel-body">


                <form
                    method="GET"
                    class="filter-form"
                >


                    <!-- SEARCH -->
                    <div class="search-box">


                        <i class="bi bi-search"></i>


                        <input
                            type="text"
                            name="search"
                            value="<?php
                            echo htmlspecialchars(
                                $search
                            );
                            ?>"
                            placeholder="Search by user, action, role or module..."
                            autocomplete="off"
                        >


                    </div>


                    <!-- MODULE FILTER -->
                    <select
                        name="module"
                        class="form-select filter-select"
                    >


                        <option value="">
                            All Modules
                        </option>


                        <?php
                        foreach (
                            $allowed_modules
                            as $module
                        ):
                        ?>


                            <option
                                value="<?php
                                echo htmlspecialchars(
                                    $module
                                );
                                ?>"

                                <?php
                                echo
                                    $filter === $module
                                    ? 'selected'
                                    : '';
                                ?>
                            >

                                <?php
                                echo htmlspecialchars(
                                    $module
                                );
                                ?>

                            </option>


                        <?php endforeach; ?>


                    </select>


                    <!-- FILTER BUTTON -->
                    <button
                        type="submit"
                        class="btn-filter"
                    >

                        <i class="bi bi-funnel"></i>

                        Filter

                    </button>


                    <!-- RESET BUTTON -->
                    <a
                        href="activity.php"
                        class="btn-reset"
                    >

                        <i class="bi bi-arrow-counterclockwise"></i>

                        Reset

                    </a>


                    <!-- CLEAR ALL -->
                    <a
                        href="activity.php?clear=1"
                        class="btn-clear-all"

                        onclick="
                            return confirm(
                                'Are you sure you want to permanently clear all activity logs?'
                            );
                        "
                    >

                        <i class="bi bi-trash3"></i>

                        Clear All Logs

                    </a>


                </form>


            </div>


        </div>


        <!-- =================================================
             ACTIVITY TABLE
        ================================================== -->
        <div class="ac-panel">


            <div class="ac-panel-body">


                <!-- HEADER -->
                <div class="table-panel-header">


                    <div class="ac-panel-title">


                        <div class="ac-panel-icon">

                            <i class="bi bi-clock-history"></i>

                        </div>


                        <div>


                            <h2>
                                All Activity Records
                            </h2>


                            <span>
                                Chronological system activity history
                            </span>


                        </div>


                    </div>


                    <span class="records-badge">

                        <?php echo $record_count; ?>

                        <?php
                        echo
                            $record_count === 1
                            ? 'record'
                            : 'records';
                        ?>

                    </span>


                </div>


                <!-- TABLE -->
                <div class="ac-table-wrap">


                    <table class="ac-table">


                        <thead>


                            <tr>

                                <th>#</th>

                                <th>User</th>

                                <th>Role</th>

                                <th>Action</th>

                                <th>Module</th>

                                <th>Date & Time</th>

                            </tr>


                        </thead>


                        <tbody>


                        <?php if ($record_count > 0): ?>


                            <?php
                            $i = 1;

                            foreach ($logs as $log):
                            ?>


                                <?php

                                $role =
                                    strtolower(
                                        trim(
                                            $log['role']
                                            ?? 'resident'
                                        )
                                    );

                                if (
                                    !in_array(
                                        $role,
                                        [
                                            'admin',
                                            'resident'
                                        ],
                                        true
                                    )
                                ) {
                                    $role = 'resident';
                                }


                                $userName =
                                    $log['user_name']
                                    ?? 'Unknown User';

                                $action =
                                    $log['action']
                                    ?? '-';

                                $module =
                                    $log['module']
                                    ?? '-';

                                $formattedDate =
                                    '-';

                                if (
                                    !empty(
                                        $log['created_at']
                                    )
                                ) {

                                    $formattedDate =
                                        date(
                                            'd M Y · H:i',
                                            strtotime(
                                                $log['created_at']
                                            )
                                        );
                                }

                                ?>


                                <tr>


                                    <!-- NUMBER -->
                                    <td>

                                        <span class="row-number">

                                            <?php
                                            echo $i++;
                                            ?>

                                        </span>

                                    </td>


                                    <!-- USER -->
                                    <td>

                                        <span class="user-name">

                                            <?php
                                            echo htmlspecialchars(
                                                $userName
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <!-- ROLE -->
                                    <td>


                                        <?php
                                        if ($role === 'admin'):
                                        ?>


                                            <span class="role-badge admin">

                                                <i class="bi bi-shield-check"></i>

                                                Admin

                                            </span>


                                        <?php else: ?>


                                            <span class="role-badge resident">

                                                <i class="bi bi-person"></i>

                                                Resident

                                            </span>


                                        <?php endif; ?>


                                    </td>


                                    <!-- ACTION -->
                                    <td>

                                        <div
                                            class="action-text"
                                            title="<?php
                                            echo htmlspecialchars(
                                                $action
                                            );
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $action
                                            );
                                            ?>

                                        </div>

                                    </td>


                                    <!-- MODULE -->
                                    <td>

                                        <span class="module-badge">

                                            <?php
                                            echo htmlspecialchars(
                                                $module
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <!-- DATE -->
                                    <td>

                                        <span class="activity-date">

                                            <i class="bi bi-clock"></i>

                                            <?php
                                            echo htmlspecialchars(
                                                $formattedDate
                                            );
                                            ?>

                                        </span>

                                    </td>


                                </tr>


                            <?php endforeach; ?>


                        <?php else: ?>


                            <tr>


                                <td
                                    colspan="6"
                                    class="empty-state"
                                >

                                    <i class="bi bi-clock-history"></i>

                                    <?php
                                    if (
                                        $search !== '' ||
                                        $filter !== ''
                                    ):
                                    ?>

                                        No activity records match
                                        your current filters.

                                    <?php else: ?>

                                        No activity recorded yet.

                                    <?php endif; ?>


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


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>