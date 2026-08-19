<?php
session_start();

require '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$success = "";
$error = "";

/* =========================================================
   SEND NOTIFICATION
========================================================= */
if (isset($_POST['send_notification'])) {

    $user_id = $_POST['user_id'] ?? '';
    $message = trim($_POST['message'] ?? '');
    $type = trim($_POST['type'] ?? 'system');

    $allowed_types = ['rent', 'bill', 'system'];

    if ($message === '') {
        $error = "Please enter a notification message.";
    } elseif (!in_array($type, $allowed_types, true)) {
        $error = "Invalid notification type.";
    } else {

        if ($user_id === 'all') {

            $residents = $conn->query("
                SELECT id
                FROM users
                WHERE role = 'resident'
            ");

            $stmt = $conn->prepare("
                INSERT INTO notifications
                (user_id, message, type)
                VALUES (?, ?, ?)
            ");

            if ($residents && $stmt) {

                $sentCount = 0;

                while ($r = $residents->fetch_assoc()) {

                    $residentId = (int)$r['id'];

                    $stmt->bind_param(
                        "iss",
                        $residentId,
                        $message,
                        $type
                    );

                    if ($stmt->execute()) {
                        $sentCount++;
                    }
                }

                $stmt->close();

                if ($sentCount > 0) {
                    $success = "Notification sent to all residents!";
                } else {
                    $error = "No notifications were sent.";
                }

            } else {
                $error = "Unable to send notification.";
            }

        } else {

            $residentId = (int)$user_id;

            if ($residentId <= 0) {

                $error = "Please select a valid resident.";

            } else {

                $stmt = $conn->prepare("
                    INSERT INTO notifications
                    (user_id, message, type)
                    VALUES (?, ?, ?)
                ");

                $stmt->bind_param(
                    "iss",
                    $residentId,
                    $message,
                    $type
                );

                if ($stmt->execute()) {
                    $success = "Notification sent successfully!";
                } else {
                    $error = "Unable to send notification.";
                }

                $stmt->close();
            }
        }
    }
}


/* =========================================================
   DELETE NOTIFICATION
========================================================= */
if (isset($_GET['delete'])) {

    $id = (int)($_GET['delete'] ?? 0);

    if ($id > 0) {

        $stmt = $conn->prepare("
            DELETE FROM notifications
            WHERE id = ?
        ");

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {

            $stmt->close();

            header("Location: notifications.php?deleted=1");
            exit;
        }

        $stmt->close();
    }

    header("Location: notifications.php?delete_error=1");
    exit;
}


/* =========================================================
   GET RESIDENTS
========================================================= */
$all_residents = $conn->query("
    SELECT id, name
    FROM users
    WHERE role = 'resident'
    ORDER BY name ASC
");


/* =========================================================
   GET NOTIFICATIONS
========================================================= */
$notifications = $conn->query("
    SELECT
        notifications.*,
        users.name AS resident_name
    FROM notifications
    LEFT JOIN users
        ON notifications.user_id = users.id
    ORDER BY notifications.created_at DESC
");


/* =========================================================
   COUNTS
========================================================= */
$total = 0;
$unread = 0;
$read_count = 0;

$countResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(
            CASE
                WHEN is_read = 0
                THEN 1 ELSE 0
            END
        ) AS unread_count,
        SUM(
            CASE
                WHEN is_read = 1
                THEN 1 ELSE 0
            END
        ) AS read_count
    FROM notifications
");

if ($countResult) {

    $counts = $countResult->fetch_assoc();

    $total = (int)($counts['total'] ?? 0);
    $unread = (int)($counts['unread_count'] ?? 0);
    $read_count = (int)($counts['read_count'] ?? 0);
}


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

<title>Notifications - Apartment Hub</title>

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
    --nt-peacock: #102F30;
    --nt-peacock-soft: #183F40;

    --nt-sage: #627460;
    --nt-sage-dark: #4F6150;
    --nt-sage-light: #DDE5DC;
    --nt-sage-soft: #EEF3ED;

    --nt-latte: #B3A692;
    --nt-latte-light: #EAE4DB;
    --nt-latte-soft: #F3EFE9;

    --nt-snow: #FAF9F7;
    --nt-page: #F5F3EF;

    --nt-border: #DDD7CE;

    --nt-text: #102F30;
    --nt-text-medium: #596762;
    --nt-text-light: #8A918C;

    --nt-warning: #A27B43;
    --nt-danger: #A8574F;
    --nt-progress: #587475;

    --nt-shadow:
        0 5px 18px rgba(16, 47, 48, 0.055);

    --nt-shadow-hover:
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

    color: var(--nt-text);
}


/* =========================================================
   TOPBAR
========================================================= */

.nt-topbar-left {
    display: flex;
    align-items: center;
    gap: 12px;

    min-width: 0;
}

.nt-page-title {
    margin: 0;

    display: flex;
    align-items: center;
    gap: 9px;

    color: var(--nt-peacock);

    font-size: 18px;
    font-weight: 750;
}

.nt-page-title i {
    color: var(--nt-sage);
}

.nt-admin-name {
    color: var(--nt-peacock);

    font-size: 13px;
    font-weight: 700;
}

.nt-admin-role {
    margin-top: 1px;

    color: var(--nt-text-light);

    font-size: 11px;
}


/* =========================================================
   PAGE
========================================================= */

.nt-page {
    padding: 28px;
}

.page-heading {
    margin-bottom: 24px;
}

.page-heading h1 {
    margin: 0 0 5px;

    color: var(--nt-peacock);

    font-size: 25px;
    font-weight: 800;

    letter-spacing: -0.45px;
}

.page-heading p {
    margin: 0;

    color: var(--nt-text-medium);

    font-size: 13px;
}


/* =========================================================
   ALERTS
========================================================= */

.nt-alert {
    margin-bottom: 18px;

    padding: 13px 16px;

    display: flex;
    align-items: center;
    gap: 10px;

    border-radius: 12px;

    font-size: 13px;
    font-weight: 650;
}

.nt-alert.success {
    background: var(--nt-sage-soft);

    color: var(--nt-sage-dark);

    border: 1px solid #CBD8C9;
}

.nt-alert.warning {
    background: var(--nt-latte-soft);

    color: #746653;

    border: 1px solid #DDD1C1;
}

.nt-alert.error {
    background: #F5E4E1;

    color: var(--nt-danger);

    border: 1px solid #E7C5C0;
}


/* =========================================================
   SUMMARY CARDS
========================================================= */

.summary-card {
    height: 100%;

    min-height: 105px;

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

    border: 1px solid var(--nt-border);

    border-radius: 16px;

    box-shadow: var(--nt-shadow);

    transition:
        transform 0.22s ease,
        box-shadow 0.22s ease;
}

.summary-card:hover {
    transform: translateY(-3px);

    box-shadow: var(--nt-shadow-hover);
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
    background: var(--nt-latte-soft);
    color: #887864;
}

.summary-icon.unread {
    background: #F4EAD9;
    color: var(--nt-warning);
}

.summary-icon.read {
    background: var(--nt-sage-light);
    color: var(--nt-sage-dark);
}

.summary-label {
    color: var(--nt-text-light);

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.65px;
}

.summary-value {
    margin-top: 2px;

    color: var(--nt-peacock);

    font-size: 23px;
    font-weight: 850;
}


/* =========================================================
   PANELS
========================================================= */

.nt-panel {
    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #F8F6F2 100%
        );

    border: 1px solid var(--nt-border);

    border-radius: 18px;

    box-shadow: var(--nt-shadow);

    overflow: hidden;
}

.nt-panel-body {
    padding: 24px;
}

.nt-panel-title {
    margin-bottom: 20px;

    display: flex;
    align-items: center;
    gap: 10px;
}

.nt-panel-icon {
    width: 38px;
    height: 38px;

    min-width: 38px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background: var(--nt-sage-soft);

    color: var(--nt-sage-dark);

    font-size: 15px;
}

.nt-panel-title h2 {
    margin: 0;

    color: var(--nt-peacock);

    font-size: 15px;
    font-weight: 800;
}

.nt-panel-title span {
    margin-top: 2px;

    display: block;

    color: var(--nt-text-light);

    font-size: 10px;
}


/* =========================================================
   FORM
========================================================= */

.form-label-custom {
    margin-bottom: 6px;

    color: var(--nt-text-medium);

    font-size: 11px;
    font-weight: 750;
}

.nt-input {
    min-height: 43px;

    border: 1px solid var(--nt-border);

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--nt-peacock);

    font-size: 12px;

    box-shadow: none !important;
}

.nt-input:focus {
    border-color: var(--nt-sage);

    box-shadow:
        0 0 0 3px rgba(98, 116, 96, 0.12)
        !important;
}

textarea.nt-input {
    min-height: 120px;

    resize: vertical;
}

.btn-send {
    width: 100%;
    min-height: 44px;

    border: none;

    border-radius: 10px;

    background:
        linear-gradient(
            135deg,
            var(--nt-peacock),
            var(--nt-peacock-soft)
        );

    color: #FFFFFF;

    font-size: 12px;
    font-weight: 750;

    transition:
        transform 0.18s ease,
        box-shadow 0.18s ease;
}

.btn-send:hover {
    color: #FFFFFF;

    transform: translateY(-1px);

    box-shadow:
        0 8px 18px rgba(16, 47, 48, 0.18);
}


/* =========================================================
   QUICK TEMPLATES
========================================================= */

.template-btn {
    width: 100%;

    padding: 11px 12px;

    display: flex;
    align-items: center;
    gap: 10px;

    border: 1px solid var(--nt-border);

    border-radius: 10px;

    background: var(--nt-latte-soft);

    color: var(--nt-peacock);

    text-align: left;

    font-size: 11px;
    font-weight: 650;

    transition:
        transform 0.18s ease,
        background 0.18s ease;
}

.template-btn:hover {
    background: var(--nt-latte-light);

    transform: translateX(2px);
}

.template-icon {
    width: 30px;
    height: 30px;

    min-width: 30px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 8px;

    background: #FFFFFF;

    color: var(--nt-sage-dark);
}


/* =========================================================
   LIST HEADER
========================================================= */

.nt-list-header {
    margin-bottom: 18px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;
}

.nt-filters {
    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-select {
    width: 135px;
    min-height: 40px;

    border: 1px solid var(--nt-border);

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--nt-peacock);

    font-size: 11px;

    box-shadow: none !important;
}

.search-box {
    position: relative;

    width: 180px;
}

.search-box i {
    position: absolute;

    top: 50%;
    left: 12px;

    transform: translateY(-50%);

    color: var(--nt-text-light);

    font-size: 12px;
}

.search-box input {
    width: 100%;
    min-height: 40px;

    padding: 8px 10px 8px 34px;

    border: 1px solid var(--nt-border);

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--nt-peacock);

    font-size: 11px;

    outline: none;
}

.search-box input:focus,
.filter-select:focus {
    border-color: var(--nt-sage);

    box-shadow:
        0 0 0 3px rgba(98, 116, 96, 0.12)
        !important;
}


/* =========================================================
   TABLE
========================================================= */

.nt-table-wrap {
    overflow-x: auto;

    border: 1px solid var(--nt-border);

    border-radius: 13px;
}

.nt-table {
    width: 100%;

    min-width: 850px;

    margin: 0;

    border-collapse: separate;
    border-spacing: 0;
}

.nt-table thead th {
    padding: 13px 14px;

    background: var(--nt-peacock);

    color: var(--nt-snow);

    border: none;

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.55px;

    white-space: nowrap;
}

.nt-table tbody td {
    padding: 15px 14px;

    vertical-align: middle;

    background:
        rgba(250, 249, 247, 0.72);

    color: var(--nt-text-medium);

    border-bottom: 1px solid #EAE5DD;

    font-size: 12px;
}

.nt-table tbody tr:last-child td {
    border-bottom: none;
}

.nt-table tbody tr:hover td {
    background: var(--nt-sage-soft);
}

.resident-name {
    color: var(--nt-peacock);

    font-weight: 800;
}

.message-preview {
    max-width: 220px;

    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}


/* =========================================================
   TYPE BADGES
========================================================= */

.type-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 750;

    white-space: nowrap;
}

.type-badge.rent {
    background: var(--nt-sage-soft);
    color: var(--nt-sage-dark);
}

.type-badge.bill {
    background: #F4EAD9;
    color: var(--nt-warning);
}

.type-badge.system {
    background: var(--nt-latte-soft);
    color: #746653;
}


/* =========================================================
   READ BADGES
========================================================= */

.read-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 750;

    white-space: nowrap;
}

.read-badge.read {
    background: var(--nt-sage-light);
    color: var(--nt-sage-dark);
}

.read-badge.unread {
    background: #F4EAD9;
    color: var(--nt-warning);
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
    background: var(--nt-latte-soft);

    color: #746653;

    border: 1px solid #DDD1C1;
}

.action-view:hover {
    background: var(--nt-latte);

    color: #FFFFFF;
}

.action-delete {
    background: #F5E4E1;

    color: var(--nt-danger);

    border: 1px solid #E7C5C0;
}

.action-delete:hover {
    background: var(--nt-danger);

    color: #FFFFFF;
}


/* =========================================================
   EMPTY
========================================================= */

.empty-notifications {
    padding: 45px 20px !important;

    text-align: center;

    color: var(--nt-text-light) !important;
}

.empty-notifications i {
    margin-bottom: 8px;

    display: block;

    color: var(--nt-latte);

    font-size: 28px;
}


/* =========================================================
   MODAL
========================================================= */

.nt-modal .modal-content {
    border: none;

    border-radius: 18px;

    overflow: hidden;

    box-shadow:
        0 22px 55px rgba(16, 47, 48, 0.2);
}

.nt-modal .modal-header {
    padding: 18px 20px;

    background: var(--nt-peacock);

    color: #FFFFFF;

    border: none;
}

.nt-modal .modal-title {
    font-size: 15px;
    font-weight: 800;
}

.nt-modal .btn-close {
    filter: invert(1);

    opacity: 0.8;
}

.nt-modal .modal-body {
    padding: 22px;

    background: var(--nt-snow);
}

.modal-detail-label {
    margin-bottom: 4px;

    color: var(--nt-text-light);

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.55px;
}

.modal-detail-value {
    margin-bottom: 17px;

    color: var(--nt-peacock);

    font-size: 13px;
    font-weight: 650;

    line-height: 1.6;
}

.modal-message-box {
    padding: 14px;

    background: var(--nt-sage-soft);

    border: 1px solid #CBD8C9;

    border-radius: 11px;

    color: var(--nt-peacock);

    font-size: 13px;

    line-height: 1.6;

    white-space: pre-wrap;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1199.98px) {

    .nt-list-header {
        align-items: stretch;

        flex-direction: column;
    }
}


@media (max-width: 991.98px) {

    .nt-page {
        padding: 22px 20px;
    }

    .nt-filters {
        width: 100%;
    }

    .search-box {
        flex: 1;

        width: auto;
    }
}


@media (max-width: 767.98px) {

    .nt-page {
        padding: 18px 14px;
    }

    .nt-page-title {
        font-size: 15px;
    }

    .nt-admin-text {
        display: none;
    }

    .page-heading h1 {
        font-size: 21px;
    }

    .nt-panel-body {
        padding: 18px;
    }

    .nt-filters {
        flex-direction: column;
    }

    .filter-select,
    .search-box {
        width: 100%;
    }
}


@media (max-width: 420px) {

    .nt-page {
        padding-left: 11px;
        padding-right: 11px;
    }

    .nt-page-title span {
        display: none;
    }

    .summary-card {
        padding: 15px;
    }

    .summary-value {
        font-size: 20px;
    }

    .nt-panel-body {
        padding: 15px;
    }
}
/* =========================================================
   DARK NOTIFICATION SUMMARY CARDS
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

/* Total Sent icon */
.summary-card.stat-dark .summary-icon.total {
    color: #887864 !important;
}

/* Unread icon */
.summary-card.stat-dark .summary-icon.unread {
    color: #A27B43 !important;
}

/* Read icon */
.summary-card.stat-dark .summary-icon.read {
    color: #4F6150 !important;
}

</style>

</head>


<body>

<?php include 'sidebar.php'; ?>


<div class="main-content">


    <!-- TOPBAR -->
    <div class="topbar">

        <div class="nt-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="nt-page-title">

                <i class="bi bi-bell"></i>

                <span>
                    Notifications
                </span>

            </h5>

        </div>


        <div class="admin-info">

            <div class="nt-admin-text">

                <div class="nt-admin-name">
                    <?php echo htmlspecialchars($admin_name); ?>
                </div>

                <div class="nt-admin-role">
                    Administrator
                </div>

            </div>

            <div class="admin-avatar">
                <?php echo htmlspecialchars($admin_initial); ?>
            </div>

        </div>

    </div>


    <!-- PAGE -->
    <div class="nt-page">


        <div class="page-heading">

            <h1>
                Notification Center
            </h1>

            <p>
                Send resident reminders and manage notification history.
            </p>

        </div>


        <!-- ALERTS -->
        <?php if ($success): ?>

            <div class="nt-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    <?php echo htmlspecialchars($success); ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if ($error): ?>

            <div class="nt-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?php echo htmlspecialchars($error); ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['deleted'])): ?>

            <div class="nt-alert warning">

                <i class="bi bi-trash3-fill"></i>

                <span>
                    Notification deleted successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['delete_error'])): ?>

            <div class="nt-alert error">

                <i class="bi bi-exclamation-triangle-fill"></i>

                <span>
                    Unable to delete notification.
                </span>

            </div>

        <?php endif; ?>


        <div class="row g-4">


            <!-- LEFT COLUMN -->
            <div class="col-xl-4">


                <!-- SEND FORM -->
                <div class="nt-panel mb-4">

                    <div class="nt-panel-body">

                        <div class="nt-panel-title">

                            <div class="nt-panel-icon">
                                <i class="bi bi-send"></i>
                            </div>

                            <div>

                                <h2>
                                    Send Notification
                                </h2>

                                <span>
                                    Send a message to residents
                                </span>

                            </div>

                        </div>


                        <form method="POST">


                            <div class="mb-3">

                                <label class="form-label-custom">
                                    Send To
                                </label>

                                <select
                                    name="user_id"
                                    class="form-select nt-input"
                                    required
                                >

                                    <option value="all">
                                        All Residents
                                    </option>

                                    <?php
                                    if ($all_residents):
                                    ?>

                                        <?php
                                        while (
                                            $r =
                                            $all_residents->fetch_assoc()
                                        ):
                                        ?>

                                            <option
                                                value="<?php
                                                echo (int)$r['id'];
                                                ?>"
                                            >
                                                <?php
                                                echo htmlspecialchars(
                                                    $r['name']
                                                );
                                                ?>
                                            </option>

                                        <?php endwhile; ?>

                                    <?php endif; ?>

                                </select>

                            </div>


                            <div class="mb-3">

                                <label class="form-label-custom">
                                    Notification Type
                                </label>

                                <select
                                    name="type"
                                    id="notificationType"
                                    class="form-select nt-input"
                                >

                                    <option value="rent">
                                        Rent Reminder
                                    </option>

                                    <option value="bill">
                                        Bill Reminder
                                    </option>

                                    <option value="system">
                                        System Message
                                    </option>

                                </select>

                            </div>


                            <div class="mb-3">

                                <label class="form-label-custom">
                                    Message
                                </label>

                                <textarea
                                    name="message"
                                    id="notificationMessage"
                                    rows="5"
                                    class="form-control nt-input"
                                    required
                                    placeholder="Type your message here..."
                                ></textarea>

                            </div>


                            <button
                                type="submit"
                                name="send_notification"
                                class="btn-send"
                            >
                                <i class="bi bi-send-fill me-2"></i>
                                Send Notification
                            </button>


                        </form>

                    </div>

                </div>


                <!-- QUICK TEMPLATES -->
                <div class="nt-panel">

                    <div class="nt-panel-body">

                        <div class="nt-panel-title">

                            <div class="nt-panel-icon">
                                <i class="bi bi-lightning-charge"></i>
                            </div>

                            <div>

                                <h2>
                                    Quick Templates
                                </h2>

                                <span>
                                    Click a template to use it
                                </span>

                            </div>

                        </div>


                        <div class="d-grid gap-2">


                            <button
                                type="button"
                                class="template-btn"
                                onclick="setTemplate(
                                    'rent',
                                    'Your rent is due on the 30th of this month. Please make payment on time.'
                                )"
                            >

                                <span class="template-icon">
                                    <i class="bi bi-cash-coin"></i>
                                </span>

                                Rent Due Reminder

                            </button>


                            <button
                                type="button"
                                class="template-btn"
                                onclick="setTemplate(
                                    'bill',
                                    'Your utility bill for this month is ready. Please check and make payment.'
                                )"
                            >

                                <span class="template-icon">
                                    <i class="bi bi-lightning-charge"></i>
                                </span>

                                Bill Ready Notice

                            </button>


                            <button
                                type="button"
                                class="template-btn"
                                onclick="setTemplate(
                                    'system',
                                    'Building maintenance will be conducted tomorrow. Please be informed.'
                                )"
                            >

                                <span class="template-icon">
                                    <i class="bi bi-tools"></i>
                                </span>

                                Maintenance Notice

                            </button>


                        </div>

                    </div>

                </div>


            </div>


            <!-- RIGHT COLUMN -->
            <div class="col-xl-8">


                <!-- SUMMARY -->
                <div class="row g-3 mb-4">


                    <div class="col-md-4">

                        <div class="summary-card stat-dark">

                            <div class="summary-icon total">
                                <i class="bi bi-send-check"></i>
                            </div>

                            <div>

                                <div class="summary-label">
                                    Total Sent
                                </div>

                                <div class="summary-value">
                                    <?php echo $total; ?>
                                </div>

                            </div>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="summary-card stat-dark">

                            <div class="summary-icon unread">
                                <i class="bi bi-envelope"></i>
                            </div>

                            <div>

                                <div class="summary-label">
                                    Unread
                                </div>

                                <div class="summary-value">
                                    <?php echo $unread; ?>
                                </div>

                            </div>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="summary-card stat-dark">

                            <div class="summary-icon read">
                                <i class="bi bi-envelope-check"></i>
                            </div>

                            <div>

                                <div class="summary-label">
                                    Read
                                </div>

                                <div class="summary-value">
                                    <?php echo $read_count; ?>
                                </div>

                            </div>

                        </div>

                    </div>


                </div>


                <!-- NOTIFICATION LIST -->
                <div class="nt-panel">

                    <div class="nt-panel-body">


                        <div class="nt-list-header">


                            <div class="nt-panel-title mb-0">

                                <div class="nt-panel-icon">
                                    <i class="bi bi-list-ul"></i>
                                </div>

                                <div>

                                    <h2>
                                        Sent Notifications
                                    </h2>

                                    <span>
                                        View and manage notification history
                                    </span>

                                </div>

                            </div>


                            <div class="nt-filters">


                                <select
                                    id="filterRead"
                                    class="form-select filter-select"
                                >

                                    <option value="">
                                        All Status
                                    </option>

                                    <option value="unread">
                                        Unread
                                    </option>

                                    <option value="read">
                                        Read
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


                        <div class="nt-table-wrap">

                            <table
                                class="nt-table"
                                id="notificationsTable"
                            >

                                <thead>

                                    <tr>
                                        <th>Sent To</th>
                                        <th>Type</th>
                                        <th>Message</th>
                                        <th>Date</th>
                                        <th>Read</th>
                                        <th>Actions</th>
                                    </tr>

                                </thead>


                                <tbody>


                                <?php
                                if (
                                    $notifications &&
                                    $notifications->num_rows > 0
                                ):
                                ?>


                                    <?php
                                    while (
                                        $n =
                                        $notifications->fetch_assoc()
                                    ):
                                    ?>


                                        <?php
                                        $residentName =
                                            $n['resident_name']
                                            ?? 'Unknown Resident';

                                        $notificationType =
                                            strtolower(
                                                trim(
                                                    $n['type']
                                                    ?? 'system'
                                                )
                                            );

                                        if (
                                            !in_array(
                                                $notificationType,
                                                ['rent', 'bill', 'system'],
                                                true
                                            )
                                        ) {
                                            $notificationType = 'system';
                                        }

                                        $messageText =
                                            $n['message']
                                            ?? '';

                                        $isRead =
                                            (int)($n['is_read'] ?? 0);

                                        $readStatus =
                                            $isRead === 1
                                                ? 'read'
                                                : 'unread';

                                        $typeIcon = 'bi-megaphone';

                                        if (
                                            $notificationType === 'rent'
                                        ) {
                                            $typeIcon = 'bi-cash-coin';
                                        }

                                        if (
                                            $notificationType === 'bill'
                                        ) {
                                            $typeIcon =
                                                'bi-lightning-charge';
                                        }
                                        ?>


                                        <tr
                                            data-read="<?php
                                            echo $readStatus;
                                            ?>"
                                        >


                                            <td>

                                                <span class="resident-name">

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $residentName
                                                    );
                                                    ?>

                                                </span>

                                            </td>


                                            <td>

                                                <span
                                                    class="type-badge <?php
                                                    echo $notificationType;
                                                    ?>"
                                                >

                                                    <i
                                                        class="bi <?php
                                                        echo $typeIcon;
                                                        ?>"
                                                    ></i>

                                                    <?php
                                                    echo htmlspecialchars(
                                                        ucfirst(
                                                            $notificationType
                                                        )
                                                    );
                                                    ?>

                                                </span>

                                            </td>


                                            <td>

                                                <div
                                                    class="message-preview"
                                                    title="<?php
                                                    echo htmlspecialchars(
                                                        $messageText
                                                    );
                                                    ?>"
                                                >

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $messageText
                                                    );
                                                    ?>

                                                </div>

                                            </td>


                                            <td style="white-space:nowrap;">

                                                <?php
                                                if (
                                                    !empty(
                                                        $n['created_at']
                                                    )
                                                ) {

                                                    echo date(
                                                        'd M Y',
                                                        strtotime(
                                                            $n['created_at']
                                                        )
                                                    );

                                                } else {

                                                    echo '-';
                                                }
                                                ?>

                                            </td>


                                            <td>

                                                <?php if ($isRead === 1): ?>

                                                    <span
                                                        class="read-badge read"
                                                    >

                                                        <i class="bi bi-check2"></i>

                                                        Read

                                                    </span>

                                                <?php else: ?>

                                                    <span
                                                        class="read-badge unread"
                                                    >

                                                        <i class="bi bi-circle-fill"
                                                           style="font-size:5px">
                                                        </i>

                                                        Unread

                                                    </span>

                                                <?php endif; ?>

                                            </td>


                                            <td>

                                                <div class="action-group">


                                                    <!-- VIEW -->
                                                    <button
                                                        type="button"
                                                        class="action-btn action-view"
                                                        title="View notification"
                                                        aria-label="View notification"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#notificationModal"

                                                        data-resident="<?php
                                                        echo htmlspecialchars(
                                                            $residentName
                                                        );
                                                        ?>"

                                                        data-type="<?php
                                                        echo htmlspecialchars(
                                                            ucfirst(
                                                                $notificationType
                                                            )
                                                        );
                                                        ?>"

                                                        data-message="<?php
                                                        echo htmlspecialchars(
                                                            $messageText
                                                        );
                                                        ?>"

                                                        data-date="<?php
                                                        echo !empty(
                                                            $n['created_at']
                                                        )
                                                            ? htmlspecialchars(
                                                                date(
                                                                    'd M Y H:i',
                                                                    strtotime(
                                                                        $n['created_at']
                                                                    )
                                                                )
                                                            )
                                                            : '-';
                                                        ?>"

                                                        data-read="<?php
                                                        echo $isRead === 1
                                                            ? 'Read'
                                                            : 'Unread';
                                                        ?>"
                                                    >
                                                        <i class="bi bi-eye-fill"></i>
                                                    </button>


                                                    <!-- DELETE -->
                                                    <a
                                                        href="notifications.php?delete=<?php
                                                        echo (int)$n['id'];
                                                        ?>"
                                                        class="action-btn action-delete"
                                                        title="Delete notification"
                                                        aria-label="Delete notification"
                                                        onclick="return confirm('Delete this notification?');"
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
                                            class="empty-notifications"
                                        >

                                            <i class="bi bi-bell-slash"></i>

                                            No notifications found.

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


    </div>

</div>


<!-- =========================================================
     VIEW NOTIFICATION MODAL
========================================================= -->
<div
    class="modal fade nt-modal"
    id="notificationModal"
    tabindex="-1"
    aria-labelledby="notificationModalLabel"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">


            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="notificationModalLabel"
                >
                    <i class="bi bi-bell me-2"></i>
                    Notification Details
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
                            Sent To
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
                            Type
                        </div>

                        <div
                            class="modal-detail-value"
                            id="modalType"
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
                            Read Status
                        </div>

                        <div
                            class="modal-detail-value"
                            id="modalRead"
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

/* =========================================================
   QUICK TEMPLATE
========================================================= */
function setTemplate(type, text) {

    const typeSelect =
        document.getElementById('notificationType');

    const messageBox =
        document.getElementById('notificationMessage');

    if (typeSelect) {
        typeSelect.value = type;
    }

    if (messageBox) {

        messageBox.value = text;

        messageBox.focus();
    }
}


/* =========================================================
   PAGE FUNCTIONS
========================================================= */
document.addEventListener(
    'DOMContentLoaded',
    function () {

        const searchInput =
            document.getElementById('searchInput');

        const filterRead =
            document.getElementById('filterRead');

        const notificationModal =
            document.getElementById('notificationModal');


        /* SEARCH + FILTER */
        function filterTable() {

            const search =
                searchInput
                    ? searchInput.value
                        .toLowerCase()
                        .trim()
                    : '';

            const selectedRead =
                filterRead
                    ? filterRead.value
                        .toLowerCase()
                        .trim()
                    : '';

            const rows =
                document.querySelectorAll(
                    '#notificationsTable tbody tr'
                );

            rows.forEach(
                function (row) {

                    if (
                        row.querySelector(
                            '.empty-notifications'
                        )
                    ) {
                        return;
                    }

                    const rowText =
                        row.innerText.toLowerCase();

                    const rowRead =
                        (
                            row.dataset.read || ''
                        ).toLowerCase();

                    const matchSearch =
                        rowText.includes(search);

                    const matchRead =
                        selectedRead === '' ||
                        rowRead === selectedRead;

                    row.style.display =
                        (
                            matchSearch &&
                            matchRead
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


        if (filterRead) {

            filterRead.addEventListener(
                'change',
                filterTable
            );
        }


        /* VIEW MODAL */
        if (notificationModal) {

            notificationModal.addEventListener(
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
                        'modalType'
                    ).textContent =
                        button.getAttribute(
                            'data-type'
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
                        'modalRead'
                    ).textContent =
                        button.getAttribute(
                            'data-read'
                        ) || '-';
                }
            );
        }

    }
);

</script>


</body>
</html>