<?php
session_start();

require '../db.php';
require '../log_activity.php';

/* =========================================================
   ACCESS CONTROL
========================================================= */
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$success = "";
$error = "";

/* =========================================================
   APPROVE CASH PAYMENT
========================================================= */
if (isset($_GET['approve'])) {

    $payment_id = (int)$_GET['approve'];

    $conn->begin_transaction();

    try {

        // Get payment details
        $stmt = $conn->prepare("
            SELECT rent_id
            FROM payments
            WHERE id = ?
        ");

        $stmt->bind_param("i", $payment_id);
        $stmt->execute();

        $payment = $stmt->get_result()->fetch_assoc();

        if (!$payment) {
            throw new Exception("Payment not found.");
        }

        // Update payment
        $stmt = $conn->prepare("
            UPDATE payments
            SET
                status='confirmed',
                confirmed_by=?,
                confirmed_at=NOW()
            WHERE id=?
        ");

        $stmt->bind_param(
            "ii",
            $_SESSION['user_id'],
            $payment_id
        );

        $stmt->execute();

        // Update rent
        $stmt = $conn->prepare("
            UPDATE rents
            SET
                status='paid',
                paid_date=CURDATE()
            WHERE id=?
        ");

        $stmt->bind_param(
            "i",
            $payment['rent_id']
        );

        $stmt->execute();

        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['name'],
            'admin',
            "Approved rent payment #".$payment_id,
            'Rent'
        );

        $conn->commit();

        header("Location: rents.php?approved=1");
        exit;

    } catch (Exception $e) {

        $conn->rollback();
        $error = $e->getMessage();

    }
}

// Automatically mark overdue rents
$conn->query("
    UPDATE rents
    SET status = 'overdue'
    WHERE due_date < CURDATE()
      AND status = 'pending'
");


/* =========================================================
   RENT SUMMARY
========================================================= */

$total_rents = 0;
$paid_rents = 0;
$pending_rents = 0;
$overdue_rents = 0;

$result = $conn->query("
SELECT
COUNT(*) total,
SUM(CASE WHEN status='paid' THEN 1 ELSE 0 END) paid,
SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) pending,
SUM(
CASE
WHEN status='pending'
AND due_date<CURDATE()
THEN 1
ELSE 0
END
) overdue
FROM rents
");

if($result){

    $row = $result->fetch_assoc();

    $total_rents   = (int)$row['total'];
    $paid_rents    = (int)$row['paid'];
    $pending_rents = (int)$row['pending'];
    $overdue_rents = (int)$row['overdue'];
}


/* =========================================================
   GET RENT RECORDS
========================================================= */

$rents = $conn->query("

SELECT

r.id,
u.name AS resident,
un.unit_number,
r.billing_month,
r.amount,
r.due_date,
r.paid_date,
r.status,

IFNULL(p.payment_method,'-') AS payment_method,
IFNULL(p.status,'Not Paid') AS payment_status,
p.id AS payment_id

FROM rents r

LEFT JOIN users u
ON r.resident_id = u.id


LEFT JOIN units un
ON r.unit_id = un.id

LEFT JOIN (

    SELECT p1.*

    FROM payments p1

    INNER JOIN (

        SELECT
            rent_id,
            MAX(id) AS latest_id

        FROM payments

        GROUP BY rent_id

    ) latest

    ON p1.id = latest.latest_id

) p

ON p.rent_id = r.id

ORDER BY
r.billing_month DESC,
r.due_date DESC

");



/* =========================================================
   ADMIN DETAILS
========================================================= */

$admin_name = $_SESSION['name'] ?? 'Admin';

$admin_initial = strtoupper(
    substr($admin_name,0,1)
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
        Rent Management - Apartment Hub
    </title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
        rel="stylesheet"
<link rel="stylesheet" href="assets/css/admin.css">


            <style>
    /* =========================================================
       UNIT MANAGEMENT PAGE
       Palette:
       Peacock       #102F30
       Deep Sage     #627460
       Vanilla Latte #B3A692
       Snow White    #FAF9F7
    ========================================================= */

    :root {
        --unit-peacock: #102F30;
        --unit-peacock-soft: #183F40;

        --unit-sage: #627460;
        --unit-sage-dark: #4F6150;
        --unit-sage-light: #DDE5DC;
        --unit-sage-soft: #EEF3ED;

        --unit-latte: #B3A692;
        --unit-latte-light: #EAE4DB;
        --unit-latte-soft: #F3EFE9;

        --unit-snow: #FAF9F7;
        --unit-page: #F5F3EF;

        --unit-border: #DDD7CE;

        --unit-text: #102F30;
        --unit-text-medium: #596762;
        --unit-text-light: #8A918C;

        --unit-danger: #A8574F;
        --unit-danger-dark: #914941;

        --unit-shadow:
            0 5px 18px rgba(16, 47, 48, 0.055);

        --unit-shadow-hover:
            0 14px 34px rgba(16, 47, 48, 0.11);
    }


    /* =========================================================
       PAGE
    ========================================================= */

    body {
        background:
            linear-gradient(
                135deg,
                #F5F3EF 0%,
                #FAF9F7 55%,
                #F2EFEA 100%
            );
    }

    .units-page {
        padding: 28px;
    }


    /* =========================================================
       TOPBAR
    ========================================================= */

    .units-topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .units-page-title {
        margin: 0;

        display: flex;
        align-items: center;
        gap: 9px;

        color: var(--unit-peacock);

        font-size: 18px;
        font-weight: 750;
    }

    .units-page-title i {
        color: var(--unit-sage);
    }

    .units-admin-name {
        color: var(--unit-peacock);

        font-size: 13px;
        font-weight: 700;
    }

    .units-admin-role {
        margin-top: 1px;

        color: var(--unit-text-light);

        font-size: 11px;
    }


    /* =========================================================
       PAGE INTRO
    ========================================================= */

    .page-heading {
        margin-bottom: 24px;

        display: flex;
        align-items: flex-end;
        justify-content: space-between;

        gap: 18px;
    }

    .page-heading h1 {
        margin: 0 0 5px;

        color: var(--unit-peacock);

        font-size: 25px;
        font-weight: 800;

        letter-spacing: -0.45px;
    }

    .page-heading p {
        margin: 0;

        color: var(--unit-text-medium);

        font-size: 13px;
    }


    /* =========================================================
       SUMMARY CARDS
    ========================================================= */

    .summary-card {
        height: 100%;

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
            1px solid var(--unit-border);

        border-radius: 16px;

        box-shadow:
            var(--unit-shadow);

        transition:
            transform 0.22s ease,
            box-shadow 0.22s ease;
    }

    .summary-card:hover {
        transform: translateY(-3px);

        box-shadow:
            var(--unit-shadow-hover);
    }

    .summary-icon {
        width: 46px;
        height: 46px;

        min-width: 46px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 13px;

        font-size: 19px;
    }

    .summary-icon.total {
        background: var(--unit-latte-soft);
        color: #8B7B67;
    }

    .summary-icon.occupied {
        background: var(--unit-sage-light);
        color: var(--unit-sage-dark);
    }

    .summary-icon.vacant {
        background: #E2EEEB;
        color: #527B78;
    }

    .summary-label {
        color: var(--unit-text-light);

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.65px;
    }

    .summary-value {
        margin-top: 2px;

        color: var(--unit-peacock);

        font-size: 22px;
        font-weight: 850;
    }


    /* =========================================================
       ALERTS
    ========================================================= */

    .custom-alert {
        margin-bottom: 18px;

        padding: 13px 16px;

        display: flex;
        align-items: center;

        gap: 10px;

        border-radius: 12px;

        font-size: 13px;
        font-weight: 650;
    }

    .custom-alert.success {
        background: var(--unit-sage-soft);

        color: var(--unit-sage-dark);

        border:
            1px solid #CBD8C9;
    }

    .custom-alert.error {
        background: #F5E4E1;

        color: var(--unit-danger-dark);

        border:
            1px solid #E7C5C0;
    }

    .custom-alert.deleted {
        background: var(--unit-latte-soft);

        color: #786A58;

        border:
            1px solid #DDD1C1;
    }


    /* =========================================================
       PANELS
    ========================================================= */

    .units-panel {
        height: 100%;

        background:
            linear-gradient(
                145deg,
                #FAF9F7 0%,
                #F8F6F2 100%
            );

        border:
            1px solid var(--unit-border);

        border-radius: 18px;

        box-shadow:
            var(--unit-shadow);

        overflow: hidden;
    }

    .units-panel-body {
        padding: 24px;
    }

    .panel-heading {
        margin-bottom: 21px;

        display: flex;
        align-items: center;

        gap: 10px;
    }

    .panel-heading-icon {
        width: 36px;
        height: 36px;

        min-width: 36px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background: var(--unit-sage-soft);

        color: var(--unit-sage-dark);

        font-size: 15px;
    }

    .panel-heading h2 {
        margin: 0;

        color: var(--unit-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .panel-heading p {
        margin: 2px 0 0;

        color: var(--unit-text-light);

        font-size: 10px;
    }


    /* =========================================================
       FORM
    ========================================================= */

    .unit-form-label {
        margin-bottom: 7px;

        color: var(--unit-text-medium);

        font-size: 12px;
        font-weight: 700;
    }

    .unit-form-label i {
        margin-right: 5px;

        color: var(--unit-sage);
    }

    .unit-input,
    .unit-select {
        min-height: 44px;

        border:
            1px solid var(--unit-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--unit-peacock);

        font-size: 13px;

        box-shadow: none !important;
    }

    .unit-input:focus,
    .unit-select:focus {
        border-color:
            var(--unit-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.13)
            !important;
    }

    .unit-input::placeholder {
        color: #A3A6A3;
    }


    /* =========================================================
       FORM BUTTONS
    ========================================================= */

    .btn-unit-primary {
        min-height: 44px;

        border: none;

        border-radius: 10px;

        background:
            linear-gradient(
                135deg,
                var(--unit-sage),
                var(--unit-sage-dark)
            );

        color: #FFFFFF;

        font-size: 13px;
        font-weight: 750;

        box-shadow:
            0 7px 16px rgba(98, 116, 96, 0.18);

        transition:
            transform 0.18s ease,
            box-shadow 0.18s ease;
    }

    .btn-unit-primary:hover {
        color: #FFFFFF;

        transform: translateY(-1px);

        box-shadow:
            0 10px 20px rgba(98, 116, 96, 0.24);
    }

    .btn-unit-cancel {
        min-height: 42px;

        border:
            1px solid var(--unit-border);

        border-radius: 10px;

        background: var(--unit-latte-soft);

        color: var(--unit-peacock);

        font-size: 13px;
        font-weight: 700;
    }

    .btn-unit-cancel:hover {
        background: var(--unit-latte-light);

        color: var(--unit-peacock);
    }


    /* =========================================================
       LIST HEADER
    ========================================================= */

    .list-header {
        margin-bottom: 18px;

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 15px;
    }

    .list-title {
        display: flex;
        align-items: center;

        gap: 10px;
    }

    .list-title-icon {
        width: 36px;
        height: 36px;

        min-width: 36px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background: var(--unit-latte-soft);

        color: #897864;
    }

    .list-title h2 {
        margin: 0;

        color: var(--unit-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .list-title span {
        margin-top: 2px;

        display: block;

        color: var(--unit-text-light);

        font-size: 10px;
    }


    /* =========================================================
       SEARCH
    ========================================================= */

    .search-box {
        position: relative;

        width: 230px;
    }

    .search-box i {
        position: absolute;

        top: 50%;
        left: 13px;

        transform:
            translateY(-50%);

        color: var(--unit-text-light);

        font-size: 13px;

        pointer-events: none;
    }

    .search-box input {
        width: 100%;
        min-height: 42px;

        padding:
            9px 12px 9px 36px;

        border:
            1px solid var(--unit-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--unit-peacock);

        font-size: 12px;

        outline: none;

        transition:
            border-color 0.2s ease,
            box-shadow 0.2s ease;
    }

    .search-box input:focus {
        border-color:
            var(--unit-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.12);
    }

    .search-box input::placeholder {
        color: #9A9F9B;
    }


    /* =========================================================
       TABLE
    ========================================================= */

    .units-table-wrap {
        overflow-x: auto;

        border:
            1px solid var(--unit-border);

        border-radius: 13px;
    }

    .units-table {
        width: 100%;

        min-width: 720px;

        margin: 0;

        border-collapse: separate;
        border-spacing: 0;
    }

    .units-table thead th {
        padding: 13px 14px;

        background: var(--unit-peacock);

        color: #FAF9F7;

        border: none;

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.55px;

        white-space: nowrap;
    }

    .units-table tbody td {
        padding: 15px 14px;

        vertical-align: middle;

        background:
            rgba(250, 249, 247, 0.72);

        color: var(--unit-text-medium);

        border-bottom:
            1px solid #EAE5DD;

        font-size: 12px;
    }

    .units-table tbody tr:last-child td {
        border-bottom: none;
    }

    .units-table tbody tr {
        transition:
            background 0.18s ease;
    }

    .units-table tbody tr:hover td {
        background:
            var(--unit-sage-soft);
    }

    .unit-name {
        display: flex;
        align-items: center;

        gap: 9px;

        color: var(--unit-peacock);

        font-weight: 800;
    }

    .unit-mini-icon {
        width: 30px;
        height: 30px;

        min-width: 30px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 8px;

        background: var(--unit-latte-soft);

        color: #897864;

        font-size: 12px;
    }

    .rent-value {
        color: var(--unit-peacock);

        font-weight: 750;
    }


    /* =========================================================
       STATUS BADGES
    ========================================================= */

    .status-badge {
        display: inline-flex;
        align-items: center;

        gap: 6px;

        padding: 6px 10px;

        border-radius: 20px;

        font-size: 10px;
        font-weight: 750;

        white-space: nowrap;
    }

    .status-badge::before {
        content: "";

        width: 6px;
        height: 6px;

        border-radius: 50%;
    }

    .status-occupied {
        background: var(--unit-sage-light);

        color: var(--unit-sage-dark);
    }

    .status-occupied::before {
        background: var(--unit-sage-dark);
    }

    .status-vacant {
        background: var(--unit-latte-soft);

        color: #7C6E5B;
    }

    .status-vacant::before {
        background: var(--unit-latte);
    }


    /* =========================================================
       ACTION BUTTONS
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

        transition:
            transform 0.18s ease,
            background 0.18s ease,
            box-shadow 0.18s ease;
    }

    .action-btn:hover {
        transform: translateY(-1px);
    }

    .action-edit {
        background: var(--unit-sage-soft);

        color: var(--unit-sage-dark);

        border:
            1px solid #CBD8C9;
    }

    .action-edit:hover {
        background: var(--unit-sage);

        color: #FFFFFF;

        border-color: var(--unit-sage);
    }

    .action-delete {
        background: #F5E4E1;

        color: var(--unit-danger);

        border:
            1px solid #E7C5C0;
    }

    .action-delete:hover {
        background: var(--unit-danger);

        color: #FFFFFF;

        border-color: var(--unit-danger);
    }


    /* =========================================================
       EMPTY STATE
    ========================================================= */

    .empty-units {
        padding: 45px 20px !important;

        text-align: center;

        color: var(--unit-text-light) !important;
    }

    .empty-units i {
        margin-bottom: 8px;

        display: block;

        color: var(--unit-latte);

        font-size: 28px;
    }


    /* =========================================================
       TABLET
    ========================================================= */

    @media (max-width: 991.98px) {

        .units-page {
            padding: 22px 20px;
        }

        .page-heading h1 {
            font-size: 23px;
        }
    }


    /* =========================================================
       MOBILE
    ========================================================= */

    @media (max-width: 767.98px) {

        .units-page {
            padding: 18px 14px;
        }

        .units-page-title {
            font-size: 15px;
        }

        .units-admin-text {
            display: none;
        }

        .page-heading {
            align-items: flex-start;
            flex-direction: column;
        }

        .page-heading h1 {
            font-size: 21px;
        }

        .units-panel-body {
            padding: 18px;
        }

        .list-header {
            align-items: stretch;
            flex-direction: column;
        }

        .search-box {
            width: 100%;
        }
    }


    /* =========================================================
       SMALL MOBILE
    ========================================================= */

    @media (max-width: 420px) {

        .units-page {
            padding-left: 11px;
            padding-right: 11px;
        }

        .units-page-title span {
            display: none;
        }

        .summary-card {
            padding: 15px;
        }

        .summary-value {
            font-size: 20px;
        }

        .units-panel-body {
            padding: 15px;
        }
    }
    /* DARK SUMMARY CARDS */
.summary-card.stat-dark {
    background: #102F30 !important;
    border: 1px solid #274746 !important;
    box-shadow: 0 8px 22px rgba(16, 47, 48, 0.18) !important;
}

.summary-card.stat-dark .summary-label {
    color: #D8DDD8 !important;
}

.summary-card.stat-dark .summary-value {
    color: #FFFFFF !important;
}

.summary-card.stat-dark .summary-icon {
    background: #F7F7F3 !important;
    color: #60715F !important;
}

    </style>
    >

    <!--
        Copy ALL CSS from units.php and paste it here.

        You only need to change:

        Unit Management
        ↓
        Rent Management

        and

        .units-page
        ↓
        .rents-page

        Everything else can remain exactly the same.
    -->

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


    <!-- =================================================
         TOPBAR
    ====================================================== -->

    <div class="topbar">

        <div class="units-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="units-page-title">

                <i class="bi bi-cash-coin"></i>

                <span>
                    Rent Management
                </span>

            </h5>

        </div>


        <!-- Admin -->

        <div class="admin-info">

            <div class="units-admin-text">

                <div class="units-admin-name">

                    <?php
                    echo htmlspecialchars($admin_name);
                    ?>

                </div>

                <div class="units-admin-role">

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

    <div class="units-page">


        <!-- =================================================
             PAGE HEADING
        ================================================== -->

        <div class="page-heading">

            <div>

                <h1>

                    Manage Rent Payments

                </h1>

                <p>

                    View, monitor and approve monthly rent
                    payments from residents.

                </p>

            </div>

        </div>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <?php if ($success): ?>

            <div class="custom-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>

                    <?php echo htmlspecialchars($success); ?>

                </span>

            </div>

        <?php endif; ?>


        <?php if ($error): ?>

            <div class="custom-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>

                    <?php echo htmlspecialchars($error); ?>

                </span>

            </div>

        <?php endif; ?>


        <?php if(isset($_GET['approved'])): ?>

            <div class="custom-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>

                    Rent payment approved successfully.

                </span>

            </div>

        <?php endif; ?>


                <!-- =================================================
             SUMMARY CARDS
        ================================================== -->

        <div class="row g-3 mb-4">


            <!-- Total Rent Records -->
            <div class="col-lg-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon total">
                        <i class="bi bi-receipt"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Total Records
                        </div>

                        <div class="summary-value">
                            <?php echo $total_rents; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- Paid Rent -->
            <div class="col-lg-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon occupied">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Paid
                        </div>

                        <div class="summary-value">
                            <?php echo $paid_rents; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- Pending Rent -->
            <div class="col-lg-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon vacant">
                        <i class="bi bi-hourglass-split"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Pending
                        </div>

                        <div class="summary-value">
                            <?php echo $pending_rents; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- Overdue Rent -->
            <div class="col-lg-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon"
                        style="
                            background:#F5E4E1;
                            color:#A8574F;
                        "
                    >
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Overdue
                        </div>

                        <div class="summary-value">
                            <?php echo $overdue_rents; ?>
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             RENT LIST PANEL
        ================================================== -->

        <div class="units-panel">

            <div class="units-panel-body">


                <!-- List Header -->

                <div class="list-header">

                    <div class="list-title">

                        <div class="list-title-icon">
                            <i class="bi bi-cash-stack"></i>
                        </div>

                        <div>

                            <h2>
                                Rent Payments
                            </h2>

                            <span>
                                <?php echo $total_rents; ?>
                                rent records
                            </span>

                        </div>

                    </div>


                    <!-- Search -->

                    <div class="search-box">

                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            id="searchInput"
                            placeholder="Search resident, unit..."
                            autocomplete="off"
                        >

                    </div>

                </div>


                <!-- =================================================
                     TABLE STARTS HERE
                ================================================= -->

                <div class="units-table-wrap">

                    <table
                        class="units-table"
                        id="rentTable"
                    >

                        <thead>

                            <tr>

                                <th>Resident</th>

                                <th>Unit</th>

                                <th>Month</th>

                                <th>Amount</th>

                                <th>Due Date</th>

                                <th>Rent Status</th>

                                <th>Payment</th>

                                <th>Actions</th>

                            </tr>

                        </thead>

                        <tbody>


                        <?php if ($rents && $rents->num_rows > 0): ?>

    <?php while ($rent = $rents->fetch_assoc()): ?>

        <tr>

            <!-- Resident -->
            <td>

                <div class="unit-name">

                    <span class="unit-mini-icon">
                        <i class="bi bi-person-fill"></i>
                    </span>

                    <span>
                        <?php echo htmlspecialchars($rent['resident']); ?>
                    </span>

                </div>

            </td>


            <!-- Unit -->
            <td>

                <strong>
                    <?php echo htmlspecialchars($rent['unit_number']); ?>
                </strong>

            </td>


            <!-- Billing Month -->
            <td>

                <?php
                echo date(
                    "F Y",
                    strtotime($rent['billing_month'] . "-01")
                );
                ?>

            </td>


            <!-- Amount -->
            <td>

                <span class="rent-value">

                    Rs.
                    <?php
                    echo number_format($rent['amount'], 2);
                    ?>

                </span>

            </td>


            <!-- Due Date -->
            <td>

                <?php
                echo date(
                    "d M Y",
                    strtotime($rent['due_date'])
                );
                ?>

            </td>


            <!-- Rent Status -->
            <td>

                <?php

                if ($rent['status'] == 'paid') {

                    echo '<span class="status-badge status-occupied">
                            Paid
                          </span>';

                } elseif (
                    $rent['status'] == 'pending'
                    &&
                    strtotime($rent['due_date']) < time()
                ) {

                    echo '<span
                            class="status-badge"
                            style="
                                background:#F5E4E1;
                                color:#A8574F;
                            ">
                            Overdue
                          </span>';

                } else {

                    echo '<span class="status-badge status-vacant">
                            Pending
                          </span>';

                }

                ?>

            </td>


            <!-- Payment Status -->
            <td>

                <?php

                switch ($rent['payment_status']) {

    case 'confirmed':

        echo '<span class="status-badge status-occupied">
                Confirmed
              </span>';
        break;

    case 'awaiting_cash_confirmation':

        echo '<span class="status-badge status-vacant">
                Awaiting Approval
              </span>';
        break;

    case 'rejected':

        echo '<span class="status-badge"
              style="background:#F5E4E1;color:#A8574F;">
              Rejected
              </span>';
        break;

    default:

        echo '<span class="status-badge"
              style="background:#ECECEC;color:#666;">
              Not Paid
              </span>';
}

                ?>

            </td>


            <!-- Actions -->
            <td>

                <div class="action-group">

                    <!-- View -->



                    <!-- Approve Cash Payment -->

                    <?php if($rent['payment_status']=='awaiting_cash_confirmation'): ?>

                        <a
                            href="rents.php?approve=<?php echo $rent['payment_id']; ?>"
                            class="action-btn"
                            style="
                                background:#DDE5DC;
                                color:#4F6150;
                                border:1px solid #CBD8C9;
                            "
                            title="Approve"
                            onclick="return confirm('Approve this payment?')"
                        >
                            <i class="bi bi-check-lg"></i>
                        </a>

                    <?php endif; ?>


                    <!-- Receipt -->

                   

                    

                </div>

            </td>

        </tr>

    <?php endwhile; ?>

<?php else: ?>

    <tr>

        <td
            colspan="8"
            class="empty-units"
        >

            <i class="bi bi-receipt"></i>

            No rent records found.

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
     SEARCH SCRIPT
========================================================= -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const searchInput =
        document.getElementById("searchInput");

    if (!searchInput) return;

    searchInput.addEventListener("keyup", function () {

        const filter =
            this.value.toLowerCase().trim();

        const rows =
            document.querySelectorAll(
                "#rentTable tbody tr"
            );

        rows.forEach(function(row){

            if(row.querySelector(".empty-units")){
                return;
            }

            const text =
                row.innerText.toLowerCase();

            row.style.display =
                text.includes(filter)
                    ? ""
                    : "none";

        });

    });

});

</script>


<!-- =========================================================
     OPTIONAL AUTO HIDE ALERTS
========================================================= -->

<script>

setTimeout(function(){

    document.querySelectorAll(".custom-alert")
        .forEach(function(alert){

            alert.style.transition =
                "opacity .5s ease";

            alert.style.opacity = "0";

            setTimeout(function(){

                alert.remove();

            },500);

        });

},4000);

</script>


<!-- =========================================================
     CONFIRM DELETE / APPROVAL
========================================================= -->

<script>

document.querySelectorAll("[data-confirm]")
.forEach(function(btn){

    btn.addEventListener("click",function(e){

        if(!confirm(this.dataset.confirm)){

            e.preventDefault();

        }

    });

});

</script>


<!-- Bootstrap -->

<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js">
</script>


</body>
</html>

