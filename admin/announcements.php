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
   POST ANNOUNCEMENT
========================================================= */
if (isset($_POST['post_announcement'])) {

    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $priority = trim($_POST['priority'] ?? 'normal');

    $allowed_priorities = [
        'normal',
        'important',
        'urgent'
    ];

    if ($title === '' || $message === '') {

        $error = "Please enter both title and message.";

    } elseif (!in_array($priority, $allowed_priorities, true)) {

        $error = "Invalid announcement priority.";

    } else {

        $stmt = $conn->prepare("
            INSERT INTO announcements
            (title, message, priority)
            VALUES (?, ?, ?)
        ");

        if ($stmt) {

            $stmt->bind_param(
                "sss",
                $title,
                $message,
                $priority
            );

            if ($stmt->execute()) {

                logActivity(
                    $conn,
                    $_SESSION['user_id'],
                    $_SESSION['name'],
                    'admin',
                    "Posted announcement: $title",
                    'Announcements'
                );

                $success =
                    "Announcement posted to all residents!";

            } else {

                $error =
                    "Unable to post announcement.";
            }

            $stmt->close();

        } else {

            $error =
                "Unable to prepare announcement.";
        }
    }
}


/* =========================================================
   DELETE ANNOUNCEMENT
========================================================= */
if (isset($_GET['delete'])) {

    $id = (int)($_GET['delete'] ?? 0);

    if ($id > 0) {

        $stmt = $conn->prepare("
            DELETE FROM announcements
            WHERE id = ?
        ");

        if ($stmt) {

            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {

                logActivity(
                    $conn,
                    $_SESSION['user_id'],
                    $_SESSION['name'],
                    'admin',
                    "Deleted announcement ID: $id",
                    'Announcements'
                );

                $stmt->close();

                header(
                    "Location: announcements.php?deleted=1"
                );
                exit;
            }

            $stmt->close();
        }
    }

    header(
        "Location: announcements.php?delete_error=1"
    );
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
   COUNTS
========================================================= */
$total = 0;
$urgent_count = 0;
$important_count = 0;

$countResult = $conn->query("
    SELECT
        COUNT(*) AS total,

        SUM(
            CASE
                WHEN priority = 'urgent'
                THEN 1 ELSE 0
            END
        ) AS urgent_count,

        SUM(
            CASE
                WHEN priority = 'important'
                THEN 1 ELSE 0
            END
        ) AS important_count

    FROM announcements
");

if ($countResult) {

    $counts = $countResult->fetch_assoc();

    $total =
        (int)($counts['total'] ?? 0);

    $urgent_count =
        (int)($counts['urgent_count'] ?? 0);

    $important_count =
        (int)($counts['important_count'] ?? 0);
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

/* =========================================================
   PROFESSIONAL THEME
========================================================= */

:root {

    --an-peacock: #102F30;
    --an-peacock-soft: #183F40;

    --an-sage: #627460;
    --an-sage-dark: #4F6150;
    --an-sage-light: #DDE5DC;
    --an-sage-soft: #EEF3ED;

    --an-latte: #B3A692;
    --an-latte-light: #EAE4DB;
    --an-latte-soft: #F3EFE9;

    --an-snow: #FAF9F7;
    --an-page: #F5F3EF;

    --an-border: #DDD7CE;

    --an-text: #102F30;
    --an-text-medium: #596762;
    --an-text-light: #8A918C;

    --an-warning: #A27B43;
    --an-warning-soft: #F4EAD9;

    --an-danger: #A8574F;
    --an-danger-dark: #914941;
    --an-danger-soft: #F5E4E1;

    --an-shadow:
        0 5px 18px
        rgba(16, 47, 48, 0.055);

    --an-shadow-hover:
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

    color: var(--an-text);
}


/* =========================================================
   TOPBAR
========================================================= */

.an-topbar-left {

    display: flex;
    align-items: center;
    gap: 12px;

    min-width: 0;
}

.an-page-title {

    margin: 0;

    display: flex;
    align-items: center;
    gap: 9px;

    color: var(--an-peacock);

    font-size: 18px;
    font-weight: 750;
}

.an-page-title i {

    color: var(--an-sage);
}

.an-admin-name {

    color: var(--an-peacock);

    font-size: 13px;
    font-weight: 700;
}

.an-admin-role {

    margin-top: 1px;

    color: var(--an-text-light);

    font-size: 11px;
}


/* =========================================================
   PAGE
========================================================= */

.an-page {

    padding: 28px;
}

.page-heading {

    margin-bottom: 24px;
}

.page-heading h1 {

    margin: 0 0 5px;

    color: var(--an-peacock);

    font-size: 25px;
    font-weight: 800;

    letter-spacing: -0.45px;
}

.page-heading p {

    margin: 0;

    color: var(--an-text-medium);

    font-size: 13px;
}


/* =========================================================
   ALERT MESSAGES
========================================================= */

.an-alert {

    margin-bottom: 18px;

    padding: 13px 16px;

    display: flex;
    align-items: center;
    gap: 10px;

    border-radius: 12px;

    font-size: 13px;
    font-weight: 650;
}

.an-alert.success {

    background: var(--an-sage-soft);

    color: var(--an-sage-dark);

    border:
        1px solid #CBD8C9;
}

.an-alert.warning {

    background: var(--an-latte-soft);

    color: #746653;

    border:
        1px solid #DDD1C1;
}

.an-alert.error {

    background: var(--an-danger-soft);

    color: var(--an-danger-dark);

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
        1px solid var(--an-border);

    border-radius: 16px;

    box-shadow:
        var(--an-shadow);

    transition:
        transform 0.22s ease,
        box-shadow 0.22s ease;
}

.summary-card:hover {

    transform:
        translateY(-3px);

    box-shadow:
        var(--an-shadow-hover);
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
        var(--an-latte-soft);

    color: #887864;
}

.summary-icon.important {

    background:
        var(--an-warning-soft);

    color:
        var(--an-warning);
}

.summary-icon.urgent {

    background:
        var(--an-danger-soft);

    color:
        var(--an-danger);
}

.summary-label {

    color:
        var(--an-text-light);

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.65px;
}

.summary-value {

    margin-top: 2px;

    color:
        var(--an-peacock);

    font-size: 23px;
    font-weight: 850;
}


/* =========================================================
   PANEL
========================================================= */

.an-panel {

    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #F8F6F2 100%
        );

    border:
        1px solid var(--an-border);

    border-radius: 18px;

    box-shadow:
        var(--an-shadow);

    overflow: hidden;
}

.an-panel-body {

    padding: 24px;
}

.an-panel-title {

    margin-bottom: 20px;

    display: flex;
    align-items: center;
    gap: 10px;
}

.an-panel-icon {

    width: 38px;
    height: 38px;

    min-width: 38px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background:
        var(--an-sage-soft);

    color:
        var(--an-sage-dark);

    font-size: 15px;
}

.an-panel-title h2 {

    margin: 0;

    color:
        var(--an-peacock);

    font-size: 15px;
    font-weight: 800;
}

.an-panel-title span {

    margin-top: 2px;

    display: block;

    color:
        var(--an-text-light);

    font-size: 10px;
}


/* =========================================================
   FORM
========================================================= */

.form-label-custom {

    margin-bottom: 6px;

    color:
        var(--an-text-medium);

    font-size: 11px;
    font-weight: 750;
}

.an-input {

    min-height: 43px;

    border:
        1px solid var(--an-border);

    border-radius: 10px;

    background: #FFFFFF;

    color:
        var(--an-peacock);

    font-size: 12px;

    box-shadow:
        none !important;
}

.an-input:focus {

    border-color:
        var(--an-sage);

    box-shadow:
        0 0 0 3px
        rgba(98, 116, 96, 0.12)
        !important;
}

textarea.an-input {

    min-height: 135px;

    resize: vertical;
}

.btn-post {

    width: 100%;
    min-height: 44px;

    border: none;

    border-radius: 10px;

    background:
        linear-gradient(
            135deg,
            var(--an-peacock),
            var(--an-peacock-soft)
        );

    color: #FFFFFF;

    font-size: 12px;
    font-weight: 750;

    transition:
        transform 0.18s ease,
        box-shadow 0.18s ease;
}

.btn-post:hover {

    color: #FFFFFF;

    transform:
        translateY(-1px);

    box-shadow:
        0 8px 18px
        rgba(16, 47, 48, 0.18);
}


/* =========================================================
   LIST HEADER
========================================================= */

.an-list-header {

    margin-bottom: 18px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;
}

.an-filters {

    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-select {

    width: 145px;

    min-height: 40px;

    border:
        1px solid var(--an-border);

    border-radius: 10px;

    background: #FFFFFF;

    color:
        var(--an-peacock);

    font-size: 11px;

    box-shadow:
        none !important;
}

.search-box {

    position: relative;

    width: 190px;
}

.search-box i {

    position: absolute;

    top: 50%;
    left: 12px;

    transform:
        translateY(-50%);

    color:
        var(--an-text-light);

    font-size: 12px;

    pointer-events: none;
}

.search-box input {

    width: 100%;

    min-height: 40px;

    padding:
        8px 10px
        8px 34px;

    border:
        1px solid var(--an-border);

    border-radius: 10px;

    background: #FFFFFF;

    color:
        var(--an-peacock);

    font-size: 11px;

    outline: none;
}

.search-box input:focus,
.filter-select:focus {

    border-color:
        var(--an-sage);

    box-shadow:
        0 0 0 3px
        rgba(98, 116, 96, 0.12)
        !important;
}


/* =========================================================
   ANNOUNCEMENT CARD
========================================================= */

.announcement-list {

    display: grid;

    gap: 13px;
}

.announcement-item {

    position: relative;

    padding: 17px 18px;

    background:
        rgba(255, 255, 255, 0.72);

    border:
        1px solid var(--an-border);

    border-radius: 13px;

    overflow: hidden;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease,
        border-color 0.2s ease;
}

.announcement-item::before {

    content: "";

    position: absolute;

    top: 0;
    left: 0;

    width: 4px;
    height: 100%;
}

.announcement-item.normal::before {

    background:
        var(--an-sage);
}

.announcement-item.important::before {

    background:
        var(--an-warning);
}

.announcement-item.urgent::before {

    background:
        var(--an-danger);
}

.announcement-item:hover {

    transform:
        translateY(-2px);

    box-shadow:
        var(--an-shadow-hover);

    border-color:
        #D3CCC2;
}

.announcement-top {

    display: flex;

    justify-content:
        space-between;

    align-items:
        flex-start;

    gap: 14px;
}

.announcement-content {

    min-width: 0;

    flex: 1;
}

.announcement-title-row {

    margin-bottom: 7px;

    display: flex;
    align-items: center;

    flex-wrap: wrap;

    gap: 8px;
}

.announcement-title {

    color:
        var(--an-peacock);

    font-size: 14px;
    font-weight: 800;

    line-height: 1.35;
}

.priority-badge {

    display: inline-flex;
    align-items: center;
    gap: 5px;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 9px;
    font-weight: 800;

    text-transform: uppercase;

    letter-spacing: 0.4px;
}

.priority-badge.normal {

    background:
        var(--an-sage-soft);

    color:
        var(--an-sage-dark);
}

.priority-badge.important {

    background:
        var(--an-warning-soft);

    color:
        var(--an-warning);
}

.priority-badge.urgent {

    background:
        var(--an-danger-soft);

    color:
        var(--an-danger-dark);
}

.announcement-message {

    margin-bottom: 9px;

    color:
        var(--an-text-medium);

    font-size: 12px;

    line-height: 1.65;

    display: -webkit-box;

    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;

    overflow: hidden;
}

.announcement-date {

    display: flex;
    align-items: center;
    gap: 5px;

    color:
        var(--an-text-light);

    font-size: 10px;
}


/* =========================================================
   ACTION BUTTONS
========================================================= */

.action-group {

    display: flex;
    align-items: center;
    gap: 6px;

    flex-shrink: 0;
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

    transform:
        translateY(-1px);
}

.action-view {

    background:
        var(--an-latte-soft);

    color: #746653;

    border:
        1px solid #DDD1C1;
}

.action-view:hover {

    background:
        var(--an-latte);

    color: #FFFFFF;
}

.action-delete {

    background:
        var(--an-danger-soft);

    color:
        var(--an-danger);

    border:
        1px solid #E7C5C0;
}

.action-delete:hover {

    background:
        var(--an-danger);

    color: #FFFFFF;
}


/* =========================================================
   EMPTY
========================================================= */

.empty-announcements {

    padding: 50px 20px;

    text-align: center;

    color:
        var(--an-text-light);
}

.empty-announcements i {

    margin-bottom: 10px;

    display: block;

    color:
        var(--an-latte);

    font-size: 30px;
}


/* =========================================================
   MODAL
========================================================= */

.an-modal .modal-content {

    border: none;

    border-radius: 18px;

    overflow: hidden;

    box-shadow:
        0 22px 55px
        rgba(16, 47, 48, 0.2);
}

.an-modal .modal-header {

    padding: 18px 20px;

    background:
        var(--an-peacock);

    color: #FFFFFF;

    border: none;
}

.an-modal .modal-title {

    font-size: 15px;
    font-weight: 800;
}

.an-modal .btn-close {

    filter: invert(1);

    opacity: 0.8;
}

.an-modal .modal-body {

    padding: 22px;

    background:
        var(--an-snow);
}

.modal-detail-label {

    margin-bottom: 4px;

    color:
        var(--an-text-light);

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.55px;
}

.modal-detail-value {

    margin-bottom: 17px;

    color:
        var(--an-peacock);

    font-size: 13px;
    font-weight: 650;

    line-height: 1.6;
}

.modal-message-box {

    padding: 14px;

    background:
        var(--an-sage-soft);

    border:
        1px solid #CBD8C9;

    border-radius: 11px;

    color:
        var(--an-peacock);

    font-size: 13px;

    line-height: 1.7;

    white-space: pre-wrap;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1199.98px) {

    .an-list-header {

        align-items: stretch;

        flex-direction: column;
    }
}


@media (max-width: 991.98px) {

    .an-page {

        padding: 22px 20px;
    }

    .an-filters {

        width: 100%;
    }

    .search-box {

        flex: 1;

        width: auto;
    }
}


@media (max-width: 767.98px) {

    .an-page {

        padding: 18px 14px;
    }

    .an-page-title {

        font-size: 15px;
    }

    .an-admin-text {

        display: none;
    }

    .page-heading h1 {

        font-size: 21px;
    }

    .an-panel-body {

        padding: 18px;
    }

    .an-filters {

        flex-direction: column;
    }

    .filter-select,
    .search-box {

        width: 100%;
    }

    .announcement-top {

        flex-direction: column;
    }

    .action-group {

        width: 100%;

        justify-content: flex-end;
    }
}


@media (max-width: 420px) {

    .an-page {

        padding-left: 11px;
        padding-right: 11px;
    }

    .an-page-title span {

        display: none;
    }

    .summary-card {

        padding: 15px;
    }

    .summary-value {

        font-size: 20px;
    }

    .an-panel-body {

        padding: 15px;
    }
}
/* =========================================================
   DARK ANNOUNCEMENT SUMMARY CARDS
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

/* Total Announcements icon */
.summary-card.stat-dark .summary-icon.total {
    color: #887864 !important;
}

/* Important Notices icon */
.summary-card.stat-dark .summary-icon.important {
    color: #A27B43 !important;
}

/* Urgent Notices icon */
.summary-card.stat-dark .summary-icon.urgent {
    color: #A8574F !important;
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

        <div class="an-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="an-page-title">

                <i class="bi bi-megaphone"></i>

                <span>
                    Announcement Board
                </span>

            </h5>

        </div>


        <div class="admin-info">

            <div class="an-admin-text">

                <div class="an-admin-name">

                    <?php
                    echo htmlspecialchars(
                        $admin_name
                    );
                    ?>

                </div>

                <div class="an-admin-role">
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
         PAGE BODY
    ====================================================== -->
    <div class="an-page">


        <!-- PAGE HEADING -->
        <div class="page-heading">

            <h1>
                Manage Announcements
            </h1>

            <p>
                Publish building notices and important updates
                for all residents.
            </p>

        </div>


        <!-- =================================================
             ALERT MESSAGES
        ================================================== -->

        <?php if ($success): ?>

            <div class="an-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>

                    <?php
                    echo htmlspecialchars(
                        $success
                    );
                    ?>

                </span>

            </div>

        <?php endif; ?>


        <?php if ($error): ?>

            <div class="an-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>

                    <?php
                    echo htmlspecialchars(
                        $error
                    );
                    ?>

                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['deleted'])): ?>

            <div class="an-alert warning">

                <i class="bi bi-trash3-fill"></i>

                <span>
                    Announcement deleted successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['delete_error'])): ?>

            <div class="an-alert error">

                <i class="bi bi-exclamation-triangle-fill"></i>

                <span>
                    Unable to delete announcement.
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY CARDS
        ================================================== -->
        <div class="row g-3 mb-4">


            <!-- TOTAL -->
            <div class="col-xl-4 col-md-6">

                <div class="summary-card">

                    <div class="summary-icon total">

                        <i class="bi bi-megaphone"></i>

                    </div>

                    <div>

                        <div class="summary-label">
                            Total Announcements
                        </div>

                        <div class="summary-value">

                            <?php echo $total; ?>

                        </div>

                    </div>

                </div>

            </div>


            <!-- IMPORTANT -->
            <div class="col-xl-4 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon important">

                        <i class="bi bi-exclamation-circle"></i>

                    </div>

                    <div>

                        <div class="summary-label">
                            Important Notices
                        </div>

                        <div class="summary-value">

                            <?php
                            echo $important_count;
                            ?>

                        </div>

                    </div>

                </div>

            </div>


            <!-- URGENT -->
            <div class="col-xl-4 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon urgent">

                        <i class="bi bi-exclamation-triangle"></i>

                    </div>

                    <div>

                        <div class="summary-label">
                            Urgent Notices
                        </div>

                        <div class="summary-value">

                            <?php
                            echo $urgent_count;
                            ?>

                        </div>

                    </div>

                </div>

            </div>


        </div>


        <!-- =================================================
             MAIN CONTENT
        ================================================== -->
        <div class="row g-4">


            <!-- =================================================
                 POST FORM
            ================================================== -->
            <div class="col-xl-4">


                <div class="an-panel">

                    <div class="an-panel-body">


                        <div class="an-panel-title">

                            <div class="an-panel-icon">

                                <i class="bi bi-plus-circle"></i>

                            </div>

                            <div>

                                <h2>
                                    Post New Announcement
                                </h2>

                                <span>
                                    Publish a notice to all residents
                                </span>

                            </div>

                        </div>


                        <form method="POST">


                            <!-- TITLE -->
                            <div class="mb-3">

                                <label class="form-label-custom">
                                    Announcement Title
                                </label>

                                <input
                                    type="text"
                                    name="title"
                                    class="form-control an-input"
                                    placeholder="e.g. Water Supply Maintenance"
                                    required
                                >

                            </div>


                            <!-- MESSAGE -->
                            <div class="mb-3">

                                <label class="form-label-custom">
                                    Message
                                </label>

                                <textarea
                                    name="message"
                                    rows="6"
                                    class="form-control an-input"
                                    placeholder="Write your announcement here..."
                                    required
                                ></textarea>

                            </div>


                            <!-- PRIORITY -->
                            <div class="mb-3">

                                <label class="form-label-custom">
                                    Priority
                                </label>

                                <select
                                    name="priority"
                                    class="form-select an-input"
                                >

                                    <option value="normal">
                                        Normal
                                    </option>

                                    <option value="important">
                                        Important
                                    </option>

                                    <option value="urgent">
                                        Urgent
                                    </option>

                                </select>

                            </div>


                            <!-- BUTTON -->
                            <button
                                type="submit"
                                name="post_announcement"
                                class="btn-post"
                            >

                                <i class="bi bi-megaphone-fill me-2"></i>

                                Post to All Residents

                            </button>


                        </form>


                    </div>

                </div>


            </div>


            <!-- =================================================
                 ANNOUNCEMENTS LIST
            ================================================== -->
            <div class="col-xl-8">


                <div class="an-panel">

                    <div class="an-panel-body">


                        <!-- LIST HEADER -->
                        <div class="an-list-header">


                            <div class="an-panel-title mb-0">

                                <div class="an-panel-icon">

                                    <i class="bi bi-list-ul"></i>

                                </div>

                                <div>

                                    <h2>
                                        All Announcements
                                    </h2>

                                    <span>
                                        Review and manage published notices
                                    </span>

                                </div>

                            </div>


                            <!-- FILTERS -->
                            <div class="an-filters">


                                <select
                                    id="filterPriority"
                                    class="form-select filter-select"
                                >

                                    <option value="">
                                        All Priority
                                    </option>

                                    <option value="normal">
                                        Normal
                                    </option>

                                    <option value="important">
                                        Important
                                    </option>

                                    <option value="urgent">
                                        Urgent
                                    </option>

                                </select>


                                <div class="search-box">

                                    <i class="bi bi-search"></i>

                                    <input
                                        type="text"
                                        id="searchInput"
                                        placeholder="Search..."
                                        autocomplete="off"
                                    >

                                </div>


                            </div>


                        </div>


                        <!-- LIST -->
                        <div
                            class="announcement-list"
                            id="announcementList"
                        >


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
                                        trim(
                                            $a['priority']
                                            ?? 'normal'
                                        )
                                    );

                                if (
                                    !in_array(
                                        $priority,
                                        [
                                            'normal',
                                            'important',
                                            'urgent'
                                        ],
                                        true
                                    )
                                ) {
                                    $priority = 'normal';
                                }


                                $priorityIcon =
                                    'bi-clipboard';

                                if (
                                    $priority === 'important'
                                ) {

                                    $priorityIcon =
                                        'bi-exclamation-circle';
                                }

                                if (
                                    $priority === 'urgent'
                                ) {

                                    $priorityIcon =
                                        'bi-exclamation-triangle-fill';
                                }


                                $announcementTitle =
                                    $a['title'] ?? '';

                                $announcementMessage =
                                    $a['message'] ?? '';


                                $formattedDate = '-';

                                if (
                                    !empty(
                                        $a['created_at']
                                    )
                                ) {

                                    $formattedDate =
                                        date(
                                            'd M Y · H:i',
                                            strtotime(
                                                $a['created_at']
                                            )
                                        );
                                }

                                ?>


                                <div
                                    class="announcement-item <?php
                                    echo $priority;
                                    ?>"
                                    data-priority="<?php
                                    echo htmlspecialchars(
                                        $priority
                                    );
                                    ?>"
                                >


                                    <div class="announcement-top">


                                        <div class="announcement-content">


                                            <!-- TITLE -->
                                            <div class="announcement-title-row">


                                                <span class="announcement-title">

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $announcementTitle
                                                    );
                                                    ?>

                                                </span>


                                                <span
                                                    class="priority-badge <?php
                                                    echo $priority;
                                                    ?>"
                                                >

                                                    <i
                                                        class="bi <?php
                                                        echo $priorityIcon;
                                                        ?>"
                                                    ></i>

                                                    <?php
                                                    echo htmlspecialchars(
                                                        ucfirst(
                                                            $priority
                                                        )
                                                    );
                                                    ?>

                                                </span>


                                            </div>


                                            <!-- MESSAGE -->
                                            <div class="announcement-message">

                                                <?php
                                                echo nl2br(
                                                    htmlspecialchars(
                                                        $announcementMessage
                                                    )
                                                );
                                                ?>

                                            </div>


                                            <!-- DATE -->
                                            <div class="announcement-date">

                                                <i class="bi bi-clock"></i>

                                                <?php
                                                echo htmlspecialchars(
                                                    $formattedDate
                                                );
                                                ?>

                                            </div>


                                        </div>


                                        <!-- ACTIONS -->
                                        <div class="action-group">


                                            <!-- VIEW -->
                                            <button
                                                type="button"
                                                class="action-btn action-view"
                                                title="View announcement"
                                                aria-label="View announcement"

                                                data-bs-toggle="modal"
                                                data-bs-target="#announcementModal"

                                                data-title="<?php
                                                echo htmlspecialchars(
                                                    $announcementTitle
                                                );
                                                ?>"

                                                data-message="<?php
                                                echo htmlspecialchars(
                                                    $announcementMessage
                                                );
                                                ?>"

                                                data-priority="<?php
                                                echo htmlspecialchars(
                                                    ucfirst(
                                                        $priority
                                                    )
                                                );
                                                ?>"

                                                data-date="<?php
                                                echo htmlspecialchars(
                                                    $formattedDate
                                                );
                                                ?>"
                                            >

                                                <i class="bi bi-eye-fill"></i>

                                            </button>


                                            <!-- DELETE -->
                                            <a
                                                href="announcements.php?delete=<?php
                                                echo (int)$a['id'];
                                                ?>"
                                                class="action-btn action-delete"
                                                title="Delete announcement"
                                                aria-label="Delete announcement"

                                                onclick="return confirm('Delete this announcement?');"
                                            >

                                                <i class="bi bi-trash3-fill"></i>

                                            </a>


                                        </div>


                                    </div>


                                </div>


                            <?php endwhile; ?>


                        <?php else: ?>


                            <div class="empty-announcements">

                                <i class="bi bi-megaphone"></i>

                                No announcements posted yet.

                            </div>


                        <?php endif; ?>


                        </div>


                    </div>

                </div>


            </div>


        </div>


    </div>

</div>


<!-- =========================================================
     VIEW ANNOUNCEMENT MODAL
========================================================= -->
<div
    class="modal fade an-modal"
    id="announcementModal"
    tabindex="-1"
    aria-labelledby="announcementModalLabel"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">


            <!-- HEADER -->
            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="announcementModalLabel"
                >

                    <i class="bi bi-megaphone me-2"></i>

                    Announcement Details

                </h5>


                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>


            <!-- BODY -->
            <div class="modal-body">


                <div class="modal-detail-label">
                    Title
                </div>

                <div
                    class="modal-detail-value"
                    id="modalTitle"
                >
                    -
                </div>


                <div class="row">


                    <div class="col-sm-6">

                        <div class="modal-detail-label">
                            Priority
                        </div>

                        <div
                            class="modal-detail-value"
                            id="modalPriority"
                        >
                            -
                        </div>

                    </div>


                    <div class="col-sm-6">

                        <div class="modal-detail-label">
                            Published Date
                        </div>

                        <div
                            class="modal-detail-value"
                            id="modalDate"
                        >
                            -
                        </div>

                    </div>


                </div>


                <div class="modal-detail-label">
                    Message
                </div>

                <div
                    class="modal-message-box"
                    id="modalMessage"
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
            document.getElementById(
                'searchInput'
            );

        const filterPriority =
            document.getElementById(
                'filterPriority'
            );

        const announcementModal =
            document.getElementById(
                'announcementModal'
            );


        /* =====================================================
           SEARCH + FILTER
        ====================================================== */
        function filterAnnouncements() {

            const search =
                searchInput
                    ? searchInput.value
                        .toLowerCase()
                        .trim()
                    : '';

            const selectedPriority =
                filterPriority
                    ? filterPriority.value
                        .toLowerCase()
                        .trim()
                    : '';

            const items =
                document.querySelectorAll(
                    '#announcementList .announcement-item'
                );

            items.forEach(
                function (item) {

                    const itemText =
                        item.innerText
                            .toLowerCase();

                    const itemPriority =
                        (
                            item.dataset.priority || ''
                        ).toLowerCase();

                    const matchSearch =
                        itemText.includes(search);

                    const matchPriority =
                        selectedPriority === '' ||
                        itemPriority === selectedPriority;

                    item.style.display =
                        (
                            matchSearch &&
                            matchPriority
                        )
                            ? ''
                            : 'none';
                }
            );
        }


        if (searchInput) {

            searchInput.addEventListener(
                'keyup',
                filterAnnouncements
            );
        }


        if (filterPriority) {

            filterPriority.addEventListener(
                'change',
                filterAnnouncements
            );
        }


        /* =====================================================
           VIEW MODAL
        ====================================================== */
        if (announcementModal) {

            announcementModal.addEventListener(
                'show.bs.modal',
                function (event) {

                    const button =
                        event.relatedTarget;

                    if (!button) {
                        return;
                    }


                    document.getElementById(
                        'modalTitle'
                    ).textContent =
                        button.getAttribute(
                            'data-title'
                        ) || '-';


                    document.getElementById(
                        'modalPriority'
                    ).textContent =
                        button.getAttribute(
                            'data-priority'
                        ) || '-';


                    document.getElementById(
                        'modalDate'
                    ).textContent =
                        button.getAttribute(
                            'data-date'
                        ) || '-';


                    document.getElementById(
                        'modalMessage'
                    ).textContent =
                        button.getAttribute(
                            'data-message'
                        ) || '-';

                }
            );
        }

    }
);

</script>


</body>
</html>