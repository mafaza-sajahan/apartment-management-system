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
$edit_bill = null;


/* =========================================================
   ADD BILL
========================================================= */
if (isset($_POST['add_bill'])) {

    $unit_id = (int)($_POST['unit_id'] ?? 0);
    $resident_id = (int)($_POST['resident_id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $month = $_POST['month'] ?? '';
    $status = $_POST['status'] ?? 'pending';

    $allowed_types = ['water', 'electricity'];
    $allowed_statuses = ['paid', 'pending'];

    if (!in_array($type, $allowed_types, true)) {
        $type = '';
    }

    if (!in_array($status, $allowed_statuses, true)) {
        $status = 'pending';
    }

    $paid_date = null;

    if ($status === 'paid') {
        $paid_date = !empty($_POST['paid_date'])
            ? $_POST['paid_date']
            : null;
    }

    if (
        $unit_id <= 0 ||
        $resident_id <= 0 ||
        $type === '' ||
        $amount <= 0 ||
        $month === ''
    ) {

        $error = "Please complete all required fields.";

    } elseif ($status === 'paid' && empty($paid_date)) {

        $error = "Please select the paid date for a paid bill.";

    } else {

        /* Validate resident and selected unit */
        $residentCheck = $conn->prepare("
            SELECT id
            FROM users
            WHERE id = ?
              AND role = 'resident'
              AND unit_id = ?
            LIMIT 1
        ");

        $residentCheck->bind_param(
            "ii",
            $resident_id,
            $unit_id
        );

        $residentCheck->execute();
        $residentCheck->store_result();

        if ($residentCheck->num_rows === 0) {

            $error = "The selected unit does not belong to this resident.";

        } else {

            $stmt = $conn->prepare("
                INSERT INTO utility_bills
                (
                    unit_id,
                    resident_id,
                    type,
                    amount,
                    month,
                    status,
                    paid_date
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "iisdsss",
                $unit_id,
                $resident_id,
                $type,
                $amount,
                $month,
                $status,
                $paid_date
            );

            if ($stmt->execute()) {

                logActivity(
                    $conn,
                    $_SESSION['user_id'],
                    $_SESSION['name'],
                    'admin',
                    "Added $type utility bill · Rs.$amount",
                    'Utilities'
                );

                header("Location: utilities.php?added=1");
                exit;

            } else {

                $error = "Unable to add utility bill. Please try again.";
            }
        }
    }
}


/* =========================================================
   DELETE BILL
========================================================= */
if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    if ($id <= 0) {
        header("Location: utilities.php?delete_error=1");
        exit;
    }

    /* Load bill before delete for activity log */
    $billStmt = $conn->prepare("
        SELECT type, amount
        FROM utility_bills
        WHERE id = ?
        LIMIT 1
    ");

    $billStmt->bind_param("i", $id);
    $billStmt->execute();

    $billResult = $billStmt->get_result();
    $billData = $billResult->fetch_assoc();

    if (!$billData) {
        header("Location: utilities.php?delete_error=1");
        exit;
    }

    $deleteStmt = $conn->prepare("
        DELETE FROM utility_bills
        WHERE id = ?
    ");

    $deleteStmt->bind_param("i", $id);

    if ($deleteStmt->execute()) {

        $deleted_type = $billData['type'];

        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['name'],
            'admin',
            "Deleted $deleted_type utility bill ID: $id",
            'Utilities'
        );

        header("Location: utilities.php?deleted=1");
        exit;

    } else {

        header("Location: utilities.php?delete_error=1");
        exit;
    }
}


/* =========================================================
   EDIT BILL - LOAD DATA
========================================================= */
if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    if ($id > 0) {

        $editStmt = $conn->prepare("
            SELECT *
            FROM utility_bills
            WHERE id = ?
            LIMIT 1
        ");

        $editStmt->bind_param("i", $id);
        $editStmt->execute();

        $editResult = $editStmt->get_result();

        if ($editResult->num_rows > 0) {
            $edit_bill = $editResult->fetch_assoc();
        }
    }
}


/* =========================================================
   UPDATE BILL
========================================================= */
if (isset($_POST['update_bill'])) {

    $id = (int)($_POST['id'] ?? 0);
    $unit_id = (int)($_POST['unit_id'] ?? 0);
    $resident_id = (int)($_POST['resident_id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $month = $_POST['month'] ?? '';
    $status = $_POST['status'] ?? 'pending';

    $allowed_types = ['water', 'electricity'];
    $allowed_statuses = ['paid', 'pending'];

    if (!in_array($type, $allowed_types, true)) {
        $type = '';
    }

    if (!in_array($status, $allowed_statuses, true)) {
        $status = 'pending';
    }

    $paid_date = null;

    if ($status === 'paid') {
        $paid_date = !empty($_POST['paid_date'])
            ? $_POST['paid_date']
            : null;
    }

    /* Keep form values if validation fails */
    $edit_bill = [
        'id' => $id,
        'unit_id' => $unit_id,
        'resident_id' => $resident_id,
        'type' => $type,
        'amount' => $amount,
        'month' => $month,
        'status' => $status,
        'paid_date' => $paid_date
    ];

    if (
        $id <= 0 ||
        $unit_id <= 0 ||
        $resident_id <= 0 ||
        $type === '' ||
        $amount <= 0 ||
        $month === ''
    ) {

        $error = "Please complete all required fields.";

    } elseif ($status === 'paid' && empty($paid_date)) {

        $error = "Please select the paid date for a paid bill.";

    } else {

        /* Validate resident-unit relationship */
        $residentCheck = $conn->prepare("
            SELECT id
            FROM users
            WHERE id = ?
              AND role = 'resident'
              AND unit_id = ?
            LIMIT 1
        ");

        $residentCheck->bind_param(
            "ii",
            $resident_id,
            $unit_id
        );

        $residentCheck->execute();
        $residentCheck->store_result();

        if ($residentCheck->num_rows === 0) {

            $error = "The selected unit does not belong to this resident.";

        } else {

            $stmt = $conn->prepare("
                UPDATE utility_bills
                SET unit_id = ?,
                    resident_id = ?,
                    type = ?,
                    amount = ?,
                    month = ?,
                    status = ?,
                    paid_date = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "iisdsssi",
                $unit_id,
                $resident_id,
                $type,
                $amount,
                $month,
                $status,
                $paid_date,
                $id
            );

            if ($stmt->execute()) {

                logActivity(
                    $conn,
                    $_SESSION['user_id'],
                    $_SESSION['name'],
                    'admin',
                    "Updated $type utility bill ID: $id · Status: $status",
                    'Utilities'
                );

                header("Location: utilities.php?updated=1");
                exit;

            } else {

                $error = "Unable to update utility bill. Please try again.";
            }
        }
    }
}


/* =========================================================
   GET ALL BILLS
========================================================= */
 $bills = $conn->query("
    SELECT
        utility_bills.*,
        units.unit_number,
        users.name AS resident_name,

        payments.status AS payment_status,
        payments.payment_method

    FROM utility_bills

    LEFT JOIN units
        ON utility_bills.unit_id = units.id

    LEFT JOIN users
        ON utility_bills.resident_id = users.id

    LEFT JOIN payments
        ON payments.utility_bill_id = utility_bills.id

    ORDER BY utility_bills.created_at DESC
");


/* =========================================================
   SUMMARY
========================================================= */
$total_water = 0;
$total_electric = 0;
$total_pending = 0;
$total_paid = 0;

$summaryResult = $conn->query("
    SELECT
        SUM(
            CASE
                WHEN type = 'water'
                THEN amount ELSE 0
            END
        ) AS water_total,

        SUM(
            CASE
                WHEN type = 'electricity'
                THEN amount ELSE 0
            END
        ) AS electric_total,

        SUM(
            CASE
                WHEN status = 'pending'
                THEN 1 ELSE 0
            END
        ) AS pending_count,

        SUM(
            CASE
                WHEN status = 'paid'
                THEN 1 ELSE 0
            END
        ) AS paid_count

    FROM utility_bills
");

if ($summaryResult) {

    $summary = $summaryResult->fetch_assoc();

    $total_water =
        (float)($summary['water_total'] ?? 0);

    $total_electric =
        (float)($summary['electric_total'] ?? 0);

    $total_pending =
        (int)($summary['pending_count'] ?? 0);

    $total_paid =
        (int)($summary['paid_count'] ?? 0);
}


/* =========================================================
   RESIDENT DROPDOWN
   Keep inactive residents visible for old records/editing
========================================================= */
$all_residents = $conn->query("
    SELECT
        id,
        name,
        unit_id,
        status
    FROM users
    WHERE role = 'resident'
    ORDER BY name ASC
");


/* =========================================================
   UNIT DROPDOWN
========================================================= */
$all_units = $conn->query("
    SELECT *
    FROM units
    ORDER BY unit_number ASC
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
        Utility Bills - Apartment Hub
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
       MODERN UTILITY MANAGEMENT THEME
       Peacock       #102F30
       Deep Sage     #627460
       Vanilla Latte #B3A692
       Snow White    #FAF9F7
    ========================================================= */

    :root {
        --util-peacock: #102F30;
        --util-peacock-soft: #183F40;

        --util-sage: #627460;
        --util-sage-dark: #4F6150;
        --util-sage-light: #DDE5DC;
        --util-sage-soft: #EEF3ED;

        --util-latte: #B3A692;
        --util-latte-light: #EAE4DB;
        --util-latte-soft: #F3EFE9;

        --util-snow: #FAF9F7;
        --util-page: #F5F3EF;

        --util-border: #DDD7CE;

        --util-text: #102F30;
        --util-text-medium: #596762;
        --util-text-light: #8A918C;

        --util-danger: #A8574F;
        --util-danger-dark: #914941;

        --util-warning: #A27B43;
        --util-water: #527B78;

        --util-shadow:
            0 5px 18px rgba(16, 47, 48, 0.055);

        --util-shadow-hover:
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

        color: var(--util-text);
    }


    /* =========================================================
       TOPBAR
    ========================================================= */

    .util-topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;

        min-width: 0;
    }

    .util-page-title {
        margin: 0;

        display: flex;
        align-items: center;
        gap: 9px;

        color: var(--util-peacock);

        font-size: 18px;
        font-weight: 750;
    }

    .util-page-title i {
        color: var(--util-sage);
    }

    .util-admin-name {
        color: var(--util-peacock);

        font-size: 13px;
        font-weight: 700;
    }

    .util-admin-role {
        margin-top: 1px;

        color: var(--util-text-light);

        font-size: 11px;
    }


    /* =========================================================
       PAGE
    ========================================================= */

    .util-page {
        padding: 28px;
    }

    .page-heading {
        margin-bottom: 24px;
    }

    .page-heading h1 {
        margin: 0 0 5px;

        color: var(--util-peacock);

        font-size: 25px;
        font-weight: 800;

        letter-spacing: -0.45px;
    }

    .page-heading p {
        margin: 0;

        color: var(--util-text-medium);

        font-size: 13px;
    }


    /* =========================================================
       ALERTS
    ========================================================= */

    .util-alert {
        margin-bottom: 18px;

        padding: 13px 16px;

        display: flex;
        align-items: center;
        gap: 10px;

        border-radius: 12px;

        font-size: 13px;
        font-weight: 650;
    }

    .util-alert.success {
        background: var(--util-sage-soft);

        color: var(--util-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .util-alert.warning {
        background: var(--util-latte-soft);

        color: #746653;

        border: 1px solid #DDD1C1;
    }

    .util-alert.error {
        background: #F5E4E1;

        color: var(--util-danger-dark);

        border: 1px solid #E7C5C0;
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

        border: 1px solid var(--util-border);

        border-radius: 16px;

        box-shadow: var(--util-shadow);

        transition:
            transform 0.22s ease,
            box-shadow 0.22s ease;
    }

    .summary-card:hover {
        transform: translateY(-3px);

        box-shadow: var(--util-shadow-hover);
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

    .summary-icon.water {
        background: #E2EEEB;
        color: var(--util-water);
    }

    .summary-icon.electric {
        background: var(--util-latte-soft);
        color: #887864;
    }

    .summary-icon.paid {
        background: var(--util-sage-light);
        color: var(--util-sage-dark);
    }

    .summary-icon.pending {
        background: #F4EAD9;
        color: var(--util-warning);
    }

    .summary-label {
        color: var(--util-text-light);

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.65px;
    }

    .summary-value {
        margin-top: 2px;

        color: var(--util-peacock);

        font-size: 19px;
        font-weight: 850;
    }


    /* =========================================================
       PANELS
    ========================================================= */

    .util-panel {
        height: 100%;

        background:
            linear-gradient(
                145deg,
                #FAF9F7 0%,
                #F8F6F2 100%
            );

        border: 1px solid var(--util-border);

        border-radius: 18px;

        box-shadow: var(--util-shadow);

        overflow: hidden;
    }

    .util-panel-body {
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

        background: var(--util-sage-soft);

        color: var(--util-sage-dark);

        font-size: 15px;
    }

    .panel-heading h2 {
        margin: 0;

        color: var(--util-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .panel-heading p {
        margin: 2px 0 0;

        color: var(--util-text-light);

        font-size: 10px;
    }


    /* =========================================================
       FORM
    ========================================================= */

    .util-form-label {
        margin-bottom: 7px;

        color: var(--util-text-medium);

        font-size: 12px;
        font-weight: 700;
    }

    .util-form-label i {
        margin-right: 5px;

        color: var(--util-sage);
    }

    .util-input,
    .util-select {
        min-height: 44px;

        border: 1px solid var(--util-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--util-peacock);

        font-size: 13px;

        box-shadow: none !important;
    }

    .util-input:focus,
    .util-select:focus {
        border-color: var(--util-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.13)
            !important;
    }


    /* =========================================================
       BUTTONS
    ========================================================= */

    .btn-util-primary {
        min-height: 44px;

        border: none;

        border-radius: 10px;

        background:
            linear-gradient(
                135deg,
                var(--util-sage),
                var(--util-sage-dark)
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

    .btn-util-primary:hover {
        color: #FFFFFF;

        transform: translateY(-1px);

        box-shadow:
            0 10px 20px rgba(98, 116, 96, 0.24);
    }

    .btn-util-cancel {
        min-height: 42px;

        border: 1px solid var(--util-border);

        border-radius: 10px;

        background: var(--util-latte-soft);

        color: var(--util-peacock);

        font-size: 13px;
        font-weight: 700;
    }

    .btn-util-cancel:hover {
        background: var(--util-latte-light);

        color: var(--util-peacock);
    }


    /* =========================================================
       LIST HEADER
    ========================================================= */

    .util-list-header {
        margin-bottom: 18px;

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 15px;
    }

    .util-list-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .util-list-icon {
        width: 36px;
        height: 36px;

        min-width: 36px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background: var(--util-latte-soft);

        color: #897864;
    }

    .util-list-title h2 {
        margin: 0;

        color: var(--util-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .util-list-title span {
        margin-top: 2px;

        display: block;

        color: var(--util-text-light);

        font-size: 10px;
    }


    /* =========================================================
       FILTERS
    ========================================================= */

    .util-filters {
        display: flex;
        gap: 8px;
    }

    .filter-select {
        width: 125px;
        min-height: 40px;

        border: 1px solid var(--util-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--util-peacock);

        font-size: 11px;
    }

    .search-box {
        position: relative;

        width: 165px;
    }

    .search-box i {
        position: absolute;

        top: 50%;
        left: 12px;

        transform: translateY(-50%);

        color: var(--util-text-light);

        font-size: 12px;

        pointer-events: none;
    }

    .search-box input {
        width: 100%;
        min-height: 40px;

        padding:
            8px 10px 8px 34px;

        border: 1px solid var(--util-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--util-peacock);

        font-size: 11px;

        outline: none;
    }

    .search-box input:focus,
    .filter-select:focus {
        border-color: var(--util-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.12);

        outline: none;
    }


    /* =========================================================
       TABLE
    ========================================================= */

    .util-table-wrap {
        overflow-x: auto;

        border: 1px solid var(--util-border);

        border-radius: 13px;
    }

    .util-table {
        width: 100%;

        min-width: 900px;

        margin: 0;

        border-collapse: separate;
        border-spacing: 0;
    }

    .util-table thead th {
        padding: 13px 14px;

        background: var(--util-peacock);

        color: #FAF9F7;

        border: none;

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.55px;

        white-space: nowrap;
    }

    .util-table tbody td {
        padding: 15px 14px;

        vertical-align: middle;

        background:
            rgba(250, 249, 247, 0.72);

        color: var(--util-text-medium);

        border-bottom: 1px solid #EAE5DD;

        font-size: 12px;
    }

    .util-table tbody tr:last-child td {
        border-bottom: none;
    }

    .util-table tbody tr:hover td {
        background: var(--util-sage-soft);
    }


    /* =========================================================
       TABLE ELEMENTS
    ========================================================= */

    .resident-name {
        color: var(--util-peacock);

        font-weight: 800;
    }

    .unit-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;

        padding: 6px 10px;

        border-radius: 20px;

        background: var(--util-latte-soft);

        color: #746653;

        font-size: 10px;
        font-weight: 750;
    }

    .type-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;

        padding: 6px 10px;

        border-radius: 20px;

        font-size: 10px;
        font-weight: 750;
    }

    .type-water {
        background: #E2EEEB;

        color: var(--util-water);
    }

    .type-electricity {
        background: var(--util-latte-soft);

        color: #887864;
    }

    .bill-amount {
        color: var(--util-peacock);

        font-weight: 800;

        white-space: nowrap;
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

    .status-paid {
        background: var(--util-sage-light);

        color: var(--util-sage-dark);
    }

    .status-paid::before {
        background: var(--util-sage-dark);
    }

    .status-pending {
        background: #F4EAD9;

        color: var(--util-warning);
    }

    .status-pending::before {
        background: var(--util-warning);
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

    .action-edit {
        background: var(--util-sage-soft);

        color: var(--util-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .action-edit:hover {
        background: var(--util-sage);

        color: #FFFFFF;
    }

    .action-delete {
        background: #F5E4E1;

        color: var(--util-danger);

        border: 1px solid #E7C5C0;
    }

    .action-delete:hover {
        background: var(--util-danger);

        color: #FFFFFF;
    }


    /* =========================================================
       EMPTY STATE
    ========================================================= */

    .empty-bills {
        padding: 45px 20px !important;

        text-align: center;

        color: var(--util-text-light) !important;
    }

    .empty-bills i {
        margin-bottom: 8px;

        display: block;

        color: var(--util-latte);

        font-size: 28px;
    }


    /* =========================================================
       RESPONSIVE
    ========================================================= */

    @media (max-width: 1199.98px) {

        .util-list-header {
            align-items: stretch;

            flex-direction: column;
        }

        .util-filters {
            width: 100%;
        }

        .search-box {
            flex: 1;

            width: auto;
        }
    }


    @media (max-width: 991.98px) {

        .util-page {
            padding: 22px 20px;
        }
    }


    @media (max-width: 767.98px) {

        .util-page {
            padding: 18px 14px;
        }

        .util-page-title {
            font-size: 15px;
        }

        .util-admin-text {
            display: none;
        }

        .page-heading h1 {
            font-size: 21px;
        }

        .util-panel-body {
            padding: 18px;
        }

        .util-filters {
            flex-direction: column;
        }

        .filter-select,
        .search-box {
            width: 100%;
        }
    }


    @media (max-width: 420px) {

        .util-page {
            padding-left: 11px;
            padding-right: 11px;
        }

        .util-page-title span {
            display: none;
        }

        .summary-card {
            padding: 15px;
        }

        .summary-value {
            font-size: 17px;
        }

        .util-panel-body {
            padding: 15px;
        }
    }
    /* DARK SUMMARY CARDS */
.summary-card.stat-dark {
    background: #102F30 !important;
    border: 1px solid #274746 !important;
    box-shadow: 0 8px 22px rgba(16, 47, 48, 0.18) !important;
}

/* Labels */
.summary-card.stat-dark .summary-label {
    color: #D8DDD8 !important;
}

/* Main values */
.summary-card.stat-dark .summary-value {
    color: #FFFFFF !important;
}

/* Icons */
.summary-card.stat-dark .summary-icon {
    background: #F7F7F3 !important;
    color: #60715F !important;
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

        <div class="util-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="util-page-title">

                <i class="bi bi-lightning-charge"></i>

                <span>
                    Utility Bill Management
                </span>

            </h5>

        </div>


        <div class="admin-info">

            <div class="util-admin-text">

                <div class="util-admin-name">
                    <?php
                    echo htmlspecialchars($admin_name);
                    ?>
                </div>

                <div class="util-admin-role">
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
    <div class="util-page">


        <!-- PAGE HEADING -->
        <div class="page-heading">

            <h1>
                Manage Utility Bills
            </h1>

            <p>
                Create, update and track water and electricity
                billing records for apartment residents.
            </p>

        </div>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <?php if ($error): ?>

            <div class="util-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?php
                    echo htmlspecialchars($error);
                    ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['added'])): ?>

            <div class="util-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Utility bill added successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['updated'])): ?>

            <div class="util-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Utility bill updated successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['deleted'])): ?>

            <div class="util-alert warning">

                <i class="bi bi-trash3-fill"></i>

                <span>
                    Utility bill deleted successfully.
                </span>

            </div>

        <?php endif; ?>

        <?php if (isset($_GET['utility_confirmed'])): ?>

<div class="util-alert success">

<i class="bi bi-check-circle-fill"></i>

<span>

Utility cash payment confirmed successfully.

</span>

</div>

<?php endif; ?>


        <?php if (isset($_GET['delete_error'])): ?>

            <div class="util-alert error">

                <i class="bi bi-exclamation-triangle-fill"></i>

                <span>
                    Unable to delete utility bill.
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY CARDS
        ================================================== -->
        <div class="row g-3 mb-4">


            <!-- WATER -->
            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon water">
                        <i class="bi bi-droplet-fill"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Total Water Bills
                        </div>

                        <div class="summary-value">
                            Rs.
                            <?php
                            echo number_format($total_water);
                            ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- ELECTRICITY -->
            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon electric">
                        <i class="bi bi-lightning-charge-fill"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Total Electricity
                        </div>

                        <div class="summary-value">
                            Rs.
                            <?php
                            echo number_format($total_electric);
                            ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- PAID -->
            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon paid">
                        <i class="bi bi-check-circle"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Paid Bills
                        </div>

                        <div class="summary-value">
                            <?php
                            echo $total_paid;
                            ?>
                            bills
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
                            Pending Bills
                        </div>

                        <div class="summary-value">
                            <?php
                            echo $total_pending;
                            ?>
                            bills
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

                <div class="util-panel">

                    <div class="util-panel-body">


                        <div class="panel-heading">

                            <div class="panel-heading-icon">

                                <i class="<?php
                                echo $edit_bill
                                    ? 'bi bi-pencil-square'
                                    : 'bi bi-plus-circle';
                                ?>"></i>

                            </div>

                            <div>

                                <h2>
                                    <?php
                                    echo $edit_bill
                                        ? 'Edit Utility Bill'
                                        : 'Add Utility Bill';
                                    ?>
                                </h2>

                                <p>
                                    <?php
                                    echo $edit_bill
                                        ? 'Update billing information'
                                        : 'Create a new utility record';
                                    ?>
                                </p>

                            </div>

                        </div>


                        <form method="POST">


                            <?php if ($edit_bill): ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?php
                                    echo (int)$edit_bill['id'];
                                    ?>"
                                >

                            <?php endif; ?>


                            <!-- RESIDENT -->
                            <div class="mb-3">

                                <label class="util-form-label">

                                    <i class="bi bi-person"></i>

                                    Resident

                                </label>

                                <select
                                    name="resident_id"
                                    id="residentSelect"
                                    class="form-select util-select"
                                    required
                                >

                                    <option value="">
                                        -- Select Resident --
                                    </option>

                                    <?php
                                    while (
                                        $all_residents &&
                                        $r = $all_residents->fetch_assoc()
                                    ):
                                    ?>

                                        <option
                                            value="<?php
                                            echo (int)$r['id'];
                                            ?>"
                                            data-unit="<?php
                                            echo (int)($r['unit_id'] ?? 0);
                                            ?>"
                                            <?php
                                            echo (
                                                $edit_bill &&
                                                (int)$edit_bill['resident_id']
                                                ===
                                                (int)$r['id']
                                            )
                                                ? 'selected'
                                                : '';
                                            ?>
                                        >
                                            <?php
                                            echo htmlspecialchars(
                                                $r['name']
                                            );
                                            ?>

                                            <?php
                                            if (
                                                isset($r['status']) &&
                                                $r['status'] === 'inactive'
                                            ) {
                                                echo ' (Inactive)';
                                            }
                                            ?>

                                        </option>

                                    <?php endwhile; ?>

                                </select>

                            </div>


                            <!-- UNIT -->
                            <div class="mb-3">

                                <label class="util-form-label">

                                    <i class="bi bi-building"></i>

                                    Unit

                                </label>

                                <select
                                    name="unit_id"
                                    id="unitSelect"
                                    class="form-select util-select"
                                    required
                                >

                                    <option value="">
                                        -- Select Unit --
                                    </option>

                                    <?php
                                    if ($all_units) {
                                        $all_units->data_seek(0);
                                    }

                                    while (
                                        $all_units &&
                                        $u = $all_units->fetch_assoc()
                                    ):
                                    ?>

                                        <option
                                            value="<?php
                                            echo (int)$u['id'];
                                            ?>"
                                            <?php
                                            echo (
                                                $edit_bill &&
                                                (int)$edit_bill['unit_id']
                                                ===
                                                (int)$u['id']
                                            )
                                                ? 'selected'
                                                : '';
                                            ?>
                                        >
                                            Unit
                                            <?php
                                            echo htmlspecialchars(
                                                $u['unit_number']
                                            );
                                            ?>
                                        </option>

                                    <?php endwhile; ?>

                                </select>

                            </div>


                            <!-- BILL TYPE -->
                            <div class="mb-3">

                                <label class="util-form-label">

                                    <i class="bi bi-grid"></i>

                                    Bill Type

                                </label>

                                <select
                                    name="type"
                                    class="form-select util-select"
                                    required
                                >

                                    <option
                                        value="water"
                                        <?php
                                        echo (
                                            $edit_bill &&
                                            $edit_bill['type'] === 'water'
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        Water
                                    </option>

                                    <option
                                        value="electricity"
                                        <?php
                                        echo (
                                            $edit_bill &&
                                            $edit_bill['type']
                                            === 'electricity'
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        Electricity
                                    </option>

                                </select>

                            </div>


                            <!-- AMOUNT -->
                            <div class="mb-3">

                                <label class="util-form-label">

                                    <i class="bi bi-currency-exchange"></i>

                                    Amount (Rs.)

                                </label>

                                <input
                                    type="number"
                                    name="amount"
                                    class="form-control util-input"
                                    min="0.01"
                                    step="0.01"
                                    value="<?php
                                    echo $edit_bill
                                        ? htmlspecialchars(
                                            $edit_bill['amount']
                                        )
                                        : '';
                                    ?>"
                                    required
                                >

                            </div>


                            <!-- MONTH -->
                            <div class="mb-3">

                                <label class="util-form-label">

                                    <i class="bi bi-calendar3"></i>

                                    Month

                                </label>

                                <input
                                    type="month"
                                    name="month"
                                    class="form-control util-input"
                                    value="<?php
                                    echo $edit_bill
                                        ? htmlspecialchars(
                                            $edit_bill['month']
                                        )
                                        : date('Y-m');
                                    ?>"
                                    required
                                >

                            </div>


                            <!-- STATUS -->
                            <div class="mb-3">

                                <label class="util-form-label">

                                    <i class="bi bi-circle-half"></i>

                                    Status

                                </label>

                                <select
                                    name="status"
                                    id="statusSelect"
                                    class="form-select util-select"
                                    required
                                >

                                    <option
                                        value="pending"
                                        <?php
                                        echo (
                                            $edit_bill &&
                                            $edit_bill['status']
                                            === 'pending'
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        Pending
                                    </option>

                                    <option
                                        value="paid"
                                        <?php
                                        echo (
                                            $edit_bill &&
                                            $edit_bill['status']
                                            === 'paid'
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        Paid
                                    </option>

                                </select>

                            </div>


                            <!-- PAID DATE -->
                            <div
                                class="mb-3"
                                id="paidDateDiv"
                                style="display:<?php
                                echo (
                                    $edit_bill &&
                                    $edit_bill['status'] === 'paid'
                                )
                                    ? 'block'
                                    : 'none';
                                ?>"
                            >

                                <label class="util-form-label">

                                    <i class="bi bi-calendar-check"></i>

                                    Paid Date

                                </label>

                                <input
                                    type="date"
                                    name="paid_date"
                                    id="paidDateInput"
                                    class="form-control util-input"
                                    value="<?php
                                    echo (
                                        $edit_bill &&
                                        !empty($edit_bill['paid_date'])
                                    )
                                        ? htmlspecialchars(
                                            $edit_bill['paid_date']
                                        )
                                        : '';
                                    ?>"
                                >

                            </div>


                            <!-- BUTTONS -->
                            <?php if ($edit_bill): ?>

                                <button
                                    type="submit"
                                    name="update_bill"
                                    class="btn btn-util-primary w-100"
                                >
                                    <i class="bi bi-check2-circle me-1"></i>
                                    Update Bill
                                </button>

                                <a
                                    href="utilities.php"
                                    class="btn btn-util-cancel w-100 mt-2"
                                >
                                    <i class="bi bi-x-lg me-1"></i>
                                    Cancel Edit
                                </a>

                            <?php else: ?>

                                <button
                                    type="submit"
                                    name="add_bill"
                                    class="btn btn-util-primary w-100"
                                >
                                    <i class="bi bi-plus-circle me-1"></i>
                                    Add Utility Bill
                                </button>

                            <?php endif; ?>


                        </form>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 BILLS LIST
            ================================================== -->
            <div class="col-xl-8 col-lg-7">

                <div class="util-panel">

                    <div class="util-panel-body">


                        <!-- LIST HEADER -->
                        <div class="util-list-header">


                            <div class="util-list-title">

                                <div class="util-list-icon">
                                    <i class="bi bi-receipt"></i>
                                </div>

                                <div>

                                    <h2>
                                        All Utility Bills
                                    </h2>

                                    <span>
                                        Water and electricity billing history
                                    </span>

                                </div>

                            </div>


                            <!-- FILTERS -->
                            <div class="util-filters">


                                <select
                                    id="filterType"
                                    class="form-select filter-select"
                                >

                                    <option value="">
                                        All Types
                                    </option>

                                    <option value="water">
                                        Water
                                    </option>

                                    <option value="electricity">
                                        Electricity
                                    </option>

                                </select>


                                <select
                                    id="filterStatus"
                                    class="form-select filter-select"
                                >

                                    <option value="">
                                        All Status
                                    </option>

                                    <option value="paid">
                                        Paid
                                    </option>

                                    <option value="pending">
                                        Pending
                                    </option>

                                </select>


                                <div class="search-box">

                                    <i class="bi bi-search"></i>

                                    <input
                                        type="text"
                                        id="searchInput"
                                        placeholder="Search bills..."
                                        autocomplete="off"
                                    >

                                </div>


                            </div>

                        </div>


                        <!-- TABLE -->
                        <div class="util-table-wrap">

                            <table
                                class="util-table"
                                id="billsTable"
                            >

                                <thead>

                                    <tr>
                                        <th>Resident</th>
                                        <th>Unit</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Month</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>

                                </thead>


                                <tbody>


                                <?php
                                if (
                                    $bills &&
                                    $bills->num_rows > 0
                                ):
                                ?>


                                    <?php
                                    while (
                                        $bill = $bills->fetch_assoc()
                                    ):
                                    ?>


                                        <tr
                                            data-type="<?php
                                            echo htmlspecialchars(
                                                strtolower($bill['type'])
                                            );
                                            ?>"
                                            data-status="<?php
                                            echo htmlspecialchars(
                                                strtolower($bill['status'])
                                            );
                                            ?>"
                                        >


                                            <!-- RESIDENT -->
                                            <td>

                                                <span class="resident-name">

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $bill['resident_name']
                                                        ?? 'Unknown Resident'
                                                    );
                                                    ?>

                                                </span>

                                            </td>


                                            <!-- UNIT -->
                                            <td>

                                                <?php
                                                if (
                                                    !empty(
                                                        $bill['unit_number']
                                                    )
                                                ):
                                                ?>

                                                    <span class="unit-badge">

                                                        <i class="bi bi-door-closed"></i>

                                                        Unit
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $bill['unit_number']
                                                        );
                                                        ?>

                                                    </span>

                                                <?php else: ?>

                                                    -

                                                <?php endif; ?>

                                            </td>


                                            <!-- TYPE -->
                                            <td>

                                                <?php
                                                if (
                                                    $bill['type'] === 'water'
                                                ):
                                                ?>

                                                    <span
                                                        class="type-badge type-water"
                                                    >

                                                        <i class="bi bi-droplet-fill"></i>

                                                        Water

                                                    </span>

                                                <?php else: ?>

                                                    <span
                                                        class="type-badge type-electricity"
                                                    >

                                                        <i class="bi bi-lightning-charge-fill"></i>

                                                        Electricity

                                                    </span>

                                                <?php endif; ?>

                                            </td>


                                            <!-- AMOUNT -->
                                            <td>

                                                <span class="bill-amount">

                                                    Rs.
                                                    <?php
                                                    echo number_format(
                                                        $bill['amount']
                                                    );
                                                    ?>

                                                </span>

                                            </td>


                                            <!-- MONTH -->
                                            <td>

                                                <?php
                                                if (
                                                    !empty($bill['month'])
                                                ) {

                                                    $monthDate =
                                                        DateTime::createFromFormat(
                                                            'Y-m',
                                                            $bill['month']
                                                        );

                                                    echo $monthDate
                                                        ? htmlspecialchars(
                                                            $monthDate->format(
                                                                'M Y'
                                                            )
                                                        )
                                                        : htmlspecialchars(
                                                            $bill['month']
                                                        );

                                                } else {

                                                    echo '-';
                                                }
                                                ?>

                                            </td>


                                            <!-- STATUS -->
                                            <td>

                                                <?php if ($bill['status'] === 'paid'): ?>

<span class="status-badge status-paid">
    Paid
</span>

<?php elseif (
    isset($bill['payment_status']) &&
    $bill['payment_status'] === 'awaiting_cash_confirmation'
): ?>

<span class="status-badge status-pending">
    Cash Verification
</span>

<?php else: ?>

<span class="status-badge status-pending">
    Pending
</span>

<?php endif; ?>

                                            </td>


                                            <!-- ACTIONS -->
                                            
<!-- ACTIONS -->

<td>

<div class="action-group">

<?php if (
    isset($bill['payment_status']) &&
    $bill['payment_status'] === 'awaiting_cash_confirmation'
): ?>

<a
href="confirm_utility_payment.php?id=<?php echo (int)$bill['id']; ?>"
class="action-btn action-edit"
title="Confirm Cash Payment"
onclick="return confirm('Confirm this utility payment?');"
>
<i class="bi bi-check-circle-fill"></i>
</a>

<?php endif; ?>

<a
href="utilities.php?edit=<?php echo (int)$bill['id']; ?>"
class="action-btn action-edit"
title="Edit"
>
<i class="bi bi-pencil-fill"></i>
</a>

<a
href="utilities.php?delete=<?php echo (int)$bill['id']; ?>"
class="action-btn action-delete"
title="Delete"
onclick="return confirm('Delete this utility bill?');"
>
<i class="bi bi-trash3-fill"></i>
</a>

</div>

</td>

                                    


                                    <?php endwhile; ?>


                                <?php else: ?>


                                    <tr>

                                        <td
                                            colspan="7"
                                            class="empty-bills"
                                        >

                                            <i class="bi bi-receipt"></i>

                                            No utility bills found.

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


<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const statusSelect =
            document.getElementById('statusSelect');

        const paidDateDiv =
            document.getElementById('paidDateDiv');

        const paidDateInput =
            document.getElementById('paidDateInput');

        const residentSelect =
            document.getElementById('residentSelect');

        const unitSelect =
            document.getElementById('unitSelect');

        const searchInput =
            document.getElementById('searchInput');

        const filterType =
            document.getElementById('filterType');

        const filterStatus =
            document.getElementById('filterStatus');


        /* =====================================================
           PAID DATE SHOW / HIDE
        ====================================================== */
        function updatePaidDateVisibility() {

            if (!statusSelect || !paidDateDiv) {
                return;
            }

            const isPaid =
                statusSelect.value === 'paid';

            paidDateDiv.style.display =
                isPaid ? 'block' : 'none';

            if (paidDateInput) {

                paidDateInput.required =
                    isPaid;

                if (!isPaid) {
                    paidDateInput.value = '';
                }
            }
        }


        if (statusSelect) {

            statusSelect.addEventListener(
                'change',
                updatePaidDateVisibility
            );

            updatePaidDateVisibility();
        }


        /* =====================================================
           AUTO SELECT RESIDENT UNIT
        ====================================================== */
        if (residentSelect && unitSelect) {

            residentSelect.addEventListener(
                'change',
                function () {

                    const selectedOption =
                        this.options[this.selectedIndex];

                    const unitId =
                        selectedOption.dataset.unit || '';

                    if (unitId && unitId !== '0') {

                        unitSelect.value = unitId;

                    } else {

                        unitSelect.value = '';
                    }
                }
            );
        }


        /* =====================================================
           EXACT TABLE FILTERING
        ====================================================== */
        function filterTable() {

            const search =
                searchInput
                    ? searchInput.value
                        .toLowerCase()
                        .trim()
                    : '';

            const selectedType =
                filterType
                    ? filterType.value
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
                    '#billsTable tbody tr'
                );

            rows.forEach(
                function (row) {

                    if (
                        row.querySelector('.empty-bills')
                    ) {
                        return;
                    }

                    const rowText =
                        row.innerText.toLowerCase();

                    const rowType =
                        (
                            row.dataset.type || ''
                        ).toLowerCase();

                    const rowStatus =
                        (
                            row.dataset.status || ''
                        ).toLowerCase();

                    const matchSearch =
                        rowText.includes(search);

                    const matchType =
                        selectedType === '' ||
                        rowType === selectedType;

                    const matchStatus =
                        selectedStatus === '' ||
                        rowStatus === selectedStatus;

                    row.style.display =
                        (
                            matchSearch &&
                            matchType &&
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


        if (filterType) {

            filterType.addEventListener(
                'change',
                filterTable
            );
        }


        if (filterStatus) {

            filterStatus.addEventListener(
                'change',
                filterTable
            );
        }

    }
);

</script>


</body>
</html>