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
   ADD UNIT
========================================================= */
if (isset($_POST['add_unit'])) {

    $unit_number = trim($_POST['unit_number']);
    $bedrooms = (int) $_POST['bedrooms'];
    $bathrooms = (int) $_POST['bathrooms'];
    $rent_amount = (int) $_POST['rent_amount'];
    $status = $_POST['status'];

    $check = $conn->prepare(
        "SELECT id
         FROM units
         WHERE unit_number = ?"
    );

    $check->bind_param("s", $unit_number);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {

        $error = "Unit number already exists!";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO units
            (unit_number, bedrooms, bathrooms, rent_amount, status)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "siiis",
            $unit_number,
            $bedrooms,
            $bathrooms,
            $rent_amount,
            $status
        );

        if ($stmt->execute()) {

            logActivity(
                $conn,
                $_SESSION['user_id'],
                $_SESSION['name'],
                'admin',
                "Added new unit: $unit_number",
                'Units'
            );

            $success = "Unit added successfully!";

        } else {

            $error = "Unable to add unit. Please try again.";
        }
    }
}


/* =========================================================
   DELETE UNIT
========================================================= */
if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];

    $delete_stmt = $conn->prepare(
        "DELETE FROM units WHERE id = ?"
    );

    $delete_stmt->bind_param("i", $id);

    try {

        $delete_stmt->execute();

        header("Location: units.php?deleted=1");
        exit;

    } catch (mysqli_sql_exception $e) {

        $error = "Unable to delete this unit. It still has related bookings, leases, rents, or utility bills — remove or reassign those first.";
    }
}


/* =========================================================
   EDIT UNIT - LOAD DATA
========================================================= */
$edit_unit = null;

if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $edit_stmt = $conn->prepare(
        "SELECT *
         FROM units
         WHERE id = ?"
    );

    $edit_stmt->bind_param("i", $id);
    $edit_stmt->execute();

    $result = $edit_stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $edit_unit = $result->fetch_assoc();
    }
}


/* =========================================================
   UPDATE UNIT
========================================================= */
if (isset($_POST['update_unit'])) {

    $id = (int) $_POST['id'];
    $unit_number = trim($_POST['unit_number']);
    $bedrooms = (int) $_POST['bedrooms'];
    $bathrooms = (int) $_POST['bathrooms'];
    $rent_amount = (int) $_POST['rent_amount'];
    $status = $_POST['status'];

    /*
       Check duplicate unit number,
       excluding current edited unit
    */
    $check = $conn->prepare(
        "SELECT id
         FROM units
         WHERE unit_number = ?
         AND id != ?"
    );

    $check->bind_param(
        "si",
        $unit_number,
        $id
    );

    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {

        $error = "Another unit already uses this unit number!";

        $edit_unit = [
            'id' => $id,
            'unit_number' => $unit_number,
            'bedrooms' => $bedrooms,
            'bathrooms' => $bathrooms,
            'rent_amount' => $rent_amount,
            'status' => $status
        ];

    } else {

        $stmt = $conn->prepare(
            "UPDATE units
             SET unit_number = ?,
                 bedrooms = ?,
                 bathrooms = ?,
                 rent_amount = ?,
                 status = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "siiisi",
            $unit_number,
            $bedrooms,
            $bathrooms,
            $rent_amount,
            $status,
            $id
        );

        if ($stmt->execute()) {

            logActivity(
                $conn,
                $_SESSION['user_id'],
                $_SESSION['name'],
                'admin',
                "Updated unit: $unit_number",
                'Units'
            );

            header("Location: units.php?updated=1");
            exit;

        } else {

            $error = "Unable to update unit. Please try again.";
        }
    }
}


/* =========================================================
   GET ALL UNITS
========================================================= */
$units = $conn->query(
    "SELECT *
     FROM units
     ORDER BY unit_number ASC"
);


/* =========================================================
   SUMMARY COUNTS
========================================================= */
$total_units = 0;
$occupied_units = 0;
$vacant_units = 0;

$count_result = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status='occupied' THEN 1 ELSE 0 END) AS occupied,
        SUM(CASE WHEN status='vacant' THEN 1 ELSE 0 END) AS vacant
     FROM units"
);

if ($count_result) {

    $counts = $count_result->fetch_assoc();

    $total_units = (int)($counts['total'] ?? 0);
    $occupied_units = (int)($counts['occupied'] ?? 0);
    $vacant_units = (int)($counts['vacant'] ?? 0);
}


/* =========================================================
   ADMIN DETAILS
========================================================= */
$admin_name = $_SESSION['name'] ?? 'Admin';
$admin_initial = strtoupper(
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
        Unit Management - Apartment Hub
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
    >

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

        <div class="units-topbar-left">

            <!-- Mobile Sidebar Button -->
            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="units-page-title">

                <i class="bi bi-buildings"></i>

                <span>
                    Unit Management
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
                    Manage Apartment Units
                </h1>

                <p>
                    Add, update and monitor all apartment units
                    from one place.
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


        <?php if (isset($_GET['deleted'])): ?>

            <div class="custom-alert deleted">

                <i class="bi bi-trash3-fill"></i>

                <span>
                    Unit deleted successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['updated'])): ?>

            <div class="custom-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Unit updated successfully.
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY
        ================================================== -->
        <div class="row g-3 mb-4">


            <!-- Total -->
            <div class="col-lg-4 col-md-4">

                <div class="summary-card stat-dark">

                    <div class="summary-icon total">
                        <i class="bi bi-buildings"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Total Units
                        </div>

                        <div class="summary-value">
                            <?php echo $total_units; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- Occupied -->
            <div class="col-lg-4 col-md-4">

                <div class="summary-card stat-dark">

                    <div class="summary-icon occupied">
                        <i class="bi bi-house-check"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Occupied
                        </div>

                        <div class="summary-value">
                            <?php echo $occupied_units; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- Vacant -->
            <div class="col-lg-4 col-md-4">

                <div class="summary-card stat-dark">

                    <div class="summary-icon vacant">
                        <i class="bi bi-house-door"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Vacant
                        </div>

                        <div class="summary-value">
                            <?php echo $vacant_units; ?>
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             FORM + LIST
        ================================================== -->
        <div class="row g-4">


            <!-- =================================================
                 ADD / EDIT FORM
            ================================================== -->
            <div class="col-xl-4 col-lg-5">

                <div class="units-panel">

                    <div class="units-panel-body">


                        <!-- Heading -->
                        <div class="panel-heading">

                            <div class="panel-heading-icon">

                                <i
                                    class="bi <?php
                                    echo $edit_unit
                                        ? 'bi-pencil-square'
                                        : 'bi-plus-lg';
                                    ?>"
                                ></i>

                            </div>

                            <div>

                                <h2>
                                    <?php
                                    echo $edit_unit
                                        ? 'Edit Unit'
                                        : 'Add New Unit';
                                    ?>
                                </h2>

                                <p>
                                    <?php
                                    echo $edit_unit
                                        ? 'Update apartment unit details'
                                        : 'Create a new apartment unit';
                                    ?>
                                </p>

                            </div>

                        </div>


                        <!-- Form -->
                        <form method="POST">


                            <?php if ($edit_unit): ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?php
                                    echo (int)$edit_unit['id'];
                                    ?>"
                                >

                            <?php endif; ?>


                            <!-- Unit Number -->
                            <div class="mb-3">

                                <label class="unit-form-label">

                                    <i class="bi bi-door-closed"></i>

                                    Unit Number

                                </label>

                                <input
                                    type="text"
                                    name="unit_number"
                                    class="form-control unit-input"
                                    placeholder="Example: A-101"
                                    value="<?php
                                    echo $edit_unit
                                        ? htmlspecialchars(
                                            $edit_unit['unit_number']
                                        )
                                        : '';
                                    ?>"
                                    required
                                >

                            </div>


                            <!-- Bedrooms -->
                            <div class="mb-3">

                                <label class="unit-form-label">

                                    <i class="bi bi-moon-stars"></i>

                                    Bedrooms

                                </label>

                                <select
                                    name="bedrooms"
                                    class="form-select unit-select"
                                    required
                                >

                                    <option
                                        value="1"
                                        <?php
                                        echo (
                                            $edit_unit &&
                                            $edit_unit['bedrooms'] == 1
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        1 Bedroom
                                    </option>

                                    <option
                                        value="2"
                                        <?php
                                        echo (
                                            $edit_unit &&
                                            $edit_unit['bedrooms'] == 2
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        2 Bedrooms
                                    </option>

                                </select>

                            </div>


                            <!-- Bathrooms -->
                            <div class="mb-3">

                                <label class="unit-form-label">

                                    <i class="bi bi-droplet"></i>

                                    Bathrooms

                                </label>

                                <select
                                    name="bathrooms"
                                    class="form-select unit-select"
                                    required
                                >

                                    <option
                                        value="1"
                                        <?php
                                        echo (
                                            $edit_unit &&
                                            $edit_unit['bathrooms'] == 1
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        1 Bathroom
                                    </option>

                                    <option
                                        value="2"
                                        <?php
                                        echo (
                                            $edit_unit &&
                                            $edit_unit['bathrooms'] == 2
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        2 Bathrooms
                                    </option>

                                </select>

                            </div>


                            <!-- Rent -->
                            <div class="mb-3">

                                <label class="unit-form-label">

                                    <i class="bi bi-cash-stack"></i>

                                    Rent Amount (Rs.)

                                </label>

                                <input
                                    type="number"
                                    name="rent_amount"
                                    class="form-control unit-input"
                                    placeholder="Enter monthly rent"
                                    min="0"
                                    value="<?php
                                    echo $edit_unit
                                        ? htmlspecialchars(
                                            $edit_unit['rent_amount']
                                        )
                                        : '';
                                    ?>"
                                    required
                                >

                            </div>


                            <!-- Status -->
                            <div class="mb-4">

                                <label class="unit-form-label">

                                    <i class="bi bi-circle-half"></i>

                                    Status

                                </label>

                                <select
                                    name="status"
                                    class="form-select unit-select"
                                    required
                                >

                                    <option
                                        value="vacant"
                                        <?php
                                        echo (
                                            $edit_unit &&
                                            $edit_unit['status'] == 'vacant'
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        Vacant
                                    </option>

                                    <option
                                        value="occupied"
                                        <?php
                                        echo (
                                            $edit_unit &&
                                            $edit_unit['status'] == 'occupied'
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        Occupied
                                    </option>

                                </select>

                            </div>


                            <!-- Buttons -->
                            <?php if ($edit_unit): ?>

                                <button
                                    type="submit"
                                    name="update_unit"
                                    class="btn btn-unit-primary w-100"
                                >
                                    <i class="bi bi-check2-circle me-1"></i>
                                    Update Unit
                                </button>

                                <a
                                    href="units.php"
                                    class="btn btn-unit-cancel w-100 mt-2"
                                >
                                    <i class="bi bi-x-lg me-1"></i>
                                    Cancel Edit
                                </a>

                            <?php else: ?>

                                <button
                                    type="submit"
                                    name="add_unit"
                                    class="btn btn-unit-primary w-100"
                                >
                                    <i class="bi bi-plus-lg me-1"></i>
                                    Add Unit
                                </button>

                            <?php endif; ?>


                        </form>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 UNITS LIST
            ================================================== -->
            <div class="col-xl-8 col-lg-7">

                <div class="units-panel">

                    <div class="units-panel-body">


                        <!-- List Header -->
                        <div class="list-header">

                            <div class="list-title">

                                <div class="list-title-icon">
                                    <i class="bi bi-list-ul"></i>
                                </div>

                                <div>

                                    <h2>
                                        All Units
                                    </h2>

                                    <span>
                                        <?php echo $total_units; ?>
                                        apartment units
                                    </span>

                                </div>

                            </div>


                            <!-- Search -->
                            <div class="search-box">

                                <i class="bi bi-search"></i>

                                <input
                                    type="text"
                                    id="searchInput"
                                    placeholder="Search unit..."
                                    autocomplete="off"
                                >

                            </div>

                        </div>


                        <!-- Table -->
                        <div class="units-table-wrap">

                            <table
                                class="units-table"
                                id="unitsTable"
                            >

                                <thead>

                                    <tr>

                                        <th>
                                            Unit
                                        </th>

                                        <th>
                                            Beds
                                        </th>

                                        <th>
                                            Baths
                                        </th>

                                        <th>
                                            Rent
                                        </th>

                                        <th>
                                            Status
                                        </th>

                                        <th>
                                            Actions
                                        </th>

                                    </tr>

                                </thead>


                                <tbody>


                                <?php
                                if (
                                    $units &&
                                    $units->num_rows > 0
                                ):
                                ?>


                                    <?php
                                    while (
                                        $unit = $units->fetch_assoc()
                                    ):
                                    ?>

                                        <tr>


                                            <!-- Unit -->
                                            <td>

                                                <div class="unit-name">

                                                    <span class="unit-mini-icon">
                                                        <i class="bi bi-door-closed"></i>
                                                    </span>

                                                    <span>
                                                        Unit
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $unit['unit_number']
                                                        );
                                                        ?>
                                                    </span>

                                                </div>

                                            </td>


                                            <!-- Beds -->
                                            <td>

                                                <i
                                                    class="bi bi-moon-stars me-1"
                                                    style="color:#627460"
                                                ></i>

                                                <?php
                                                echo (int)$unit['bedrooms'];
                                                ?>

                                            </td>


                                            <!-- Baths -->
                                            <td>

                                                <i
                                                    class="bi bi-droplet me-1"
                                                    style="color:#527B78"
                                                ></i>

                                                <?php
                                                echo (int)$unit['bathrooms'];
                                                ?>

                                            </td>


                                            <!-- Rent -->
                                            <td>

                                                <span class="rent-value">

                                                    Rs.
                                                    <?php
                                                    echo number_format(
                                                        $unit['rent_amount']
                                                    );
                                                    ?>

                                                </span>

                                            </td>


                                            <!-- Status -->
                                            <td>

                                                <?php
                                                if (
                                                    $unit['status']
                                                    == 'occupied'
                                                ):
                                                ?>

                                                    <span
                                                        class="status-badge status-occupied"
                                                    >
                                                        Occupied
                                                    </span>

                                                <?php else: ?>

                                                    <span
                                                        class="status-badge status-vacant"
                                                    >
                                                        Vacant
                                                    </span>

                                                <?php endif; ?>

                                            </td>


                                            <!-- Actions -->
                                            <td>

                                                <div class="action-group">

                                                    <!-- Edit -->
                                                    <a
                                                        href="units.php?edit=<?php
                                                        echo (int)$unit['id'];
                                                        ?>"
                                                        class="action-btn action-edit"
                                                        title="Edit unit"
                                                        aria-label="Edit unit"
                                                    >
                                                        <i class="bi bi-pencil-fill"></i>
                                                    </a>


                                                    <!-- Delete -->
                                                    <a
                                                        href="units.php?delete=<?php
                                                        echo (int)$unit['id'];
                                                        ?>"
                                                        class="action-btn action-delete"
                                                        title="Delete unit"
                                                        aria-label="Delete unit"
                                                        onclick="return confirm('Delete this unit? This action cannot be undone.');"
                                                    >
                                                        <i class="bi bi-trash-fill"></i>
                                                    </a>

                                                </div>

                                            </td>


                                        </tr>

                                    <?php endwhile; ?>


                                <?php else: ?>


                                    <tr>

                                        <td
                                            colspan="6"
                                            class="empty-units"
                                        >

                                            <i class="bi bi-buildings"></i>

                                            No apartment units found.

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
     SEARCH SCRIPT
========================================================= -->
<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const searchInput =
            document.getElementById('searchInput');

        if (!searchInput) {
            return;
        }

        searchInput.addEventListener(
            'keyup',
            function () {

                const filter =
                    this.value.toLowerCase().trim();

                const rows =
                    document.querySelectorAll(
                        '#unitsTable tbody tr'
                    );

                rows.forEach(
                    function (row) {

                        /*
                           Do not hide empty state row
                           incorrectly
                        */
                        if (
                            row.querySelector('.empty-units')
                        ) {
                            return;
                        }

                        const text =
                            row.innerText.toLowerCase();

                        row.style.display =
                            text.includes(filter)
                                ? ''
                                : 'none';
                    }
                );

            }
        );

    }
);

</script>


</body>
</html>