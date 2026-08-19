<?php
session_start();

/* =========================================================
   SRI LANKA TIMEZONE
========================================================= */
date_default_timezone_set('Asia/Colombo');

require '../db.php';


/* =========================================================
   ADMIN SECURITY
========================================================= */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}


/* =========================================================
   SELECTED MONTH
========================================================= */
$selected_month = isset($_GET['month'])
    ? trim($_GET['month'])
    : date('Y-m');

$month_object = DateTime::createFromFormat('!Y-m', $selected_month);

if (
    !$month_object ||
    $month_object->format('Y-m') !== $selected_month
) {
    $selected_month = date('Y-m');
    $month_object = DateTime::createFromFormat('!Y-m', $selected_month);
}

$month_start = $month_object->format('Y-m-01');
$month_end   = $month_object->format('Y-m-t');
$month_name  = $month_object->format('F Y');
$month_alt   = $month_object->format('F Y');


/* =========================================================
   HELPER FUNCTION
========================================================= */
function getSingleValue($conn, $sql, $column = 'total')
{
    $result = $conn->query($sql);

    if ($result) {
        $row = $result->fetch_assoc();
        return $row[$column] ?? 0;
    }

    return 0;
}


/* =========================================================
   RENT COLLECTED
========================================================= */
$rent_collected = getSingleValue(
    $conn,
    "
    SELECT COALESCE(SUM(amount), 0) AS total
    FROM rents
    WHERE status = 'paid'
    AND paid_date IS NOT NULL
    AND paid_date != '0000-00-00'
    AND paid_date BETWEEN '$month_start' AND '$month_end'
    "
);


/* =========================================================
   RENT PENDING
========================================================= */
$rent_pending = getSingleValue(
    $conn,
    "
    SELECT COALESCE(SUM(amount), 0) AS total
    FROM rents
    WHERE status = 'pending'
    AND due_date IS NOT NULL
    AND due_date != '0000-00-00'
    AND due_date BETWEEN '$month_start' AND '$month_end'
    "
);


/* =========================================================
   RENT OVERDUE
========================================================= */
$rent_overdue = getSingleValue(
    $conn,
    "
    SELECT COALESCE(SUM(amount), 0) AS total
    FROM rents
    WHERE status = 'overdue'
    AND due_date IS NOT NULL
    AND due_date != '0000-00-00'
    AND due_date BETWEEN '$month_start' AND '$month_end'
    "
);


/* =========================================================
   RENT COUNTS
========================================================= */
$rent_paid_count = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM rents
    WHERE status = 'paid'
    AND paid_date IS NOT NULL
    AND paid_date != '0000-00-00'
    AND paid_date BETWEEN '$month_start' AND '$month_end'
    "
);

$rent_pend_count = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM rents
    WHERE status = 'pending'
    AND due_date IS NOT NULL
    AND due_date != '0000-00-00'
    AND due_date BETWEEN '$month_start' AND '$month_end'
    "
);

$rent_over_count = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM rents
    WHERE status = 'overdue'
    AND due_date IS NOT NULL
    AND due_date != '0000-00-00'
    AND due_date BETWEEN '$month_start' AND '$month_end'
    "
);


/* =========================================================
   COLLECTION RATE
   Based consistently on rents DUE in the selected month.
   Note: $rent_paid_count above remains payment activity for
   the selected month and is used by the Rent Collected card.
========================================================= */
/* =========================================================
   COLLECTION RATE (AMOUNT BASED)
========================================================= */

$total_due_amount =
    $rent_collected +
    $rent_pending +
    $rent_overdue;

$collection_rate =
    $total_due_amount > 0
        ? round(($rent_collected / $total_due_amount) * 100)
        : 0;


/* =========================================================
   WATER
========================================================= */
$water_collected = getSingleValue(
    $conn,
    "
    SELECT COALESCE(SUM(amount), 0) AS total
    FROM utility_bills
    WHERE type = 'water'
    AND status = 'paid'
    AND (
        month = '$selected_month'
        OR month = '$month_alt'
    )
    "
);

$water_pending_amt = getSingleValue(
    $conn,
    "
    SELECT COALESCE(SUM(amount), 0) AS total
    FROM utility_bills
    WHERE type = 'water'
    AND status = 'pending'
    AND (
        month = '$selected_month'
        OR month = '$month_alt'
    )
    "
);


/* =========================================================
   ELECTRICITY
========================================================= */
$elec_collected = getSingleValue(
    $conn,
    "
    SELECT COALESCE(SUM(amount), 0) AS total
    FROM utility_bills
    WHERE type = 'electricity'
    AND status = 'paid'
    AND (
        month = '$selected_month'
        OR month = '$month_alt'
    )
    "
);

$elec_pending_amt = getSingleValue(
    $conn,
    "
    SELECT COALESCE(SUM(amount), 0) AS total
    FROM utility_bills
    WHERE type = 'electricity'
    AND status = 'pending'
    AND (
        month = '$selected_month'
        OR month = '$month_alt'
    )
    "
);


/* =========================================================
   UTILITY COUNTS
========================================================= */
$bills_paid_count = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM utility_bills
    WHERE status = 'paid'
    AND (
        month = '$selected_month'
        OR month = '$month_alt'
    )
    "
);

$bills_pending_count = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM utility_bills
    WHERE status = 'pending'
    AND (
        month = '$selected_month'
        OR month = '$month_alt'
    )
    "
);


/* =========================================================
   UTILITY TOTALS
========================================================= */
$total_water_all =
    $water_collected +
    $water_pending_amt;

$total_elec_all =
    $elec_collected +
    $elec_pending_amt;


/* =========================================================
   COMPLAINTS - SELECTED MONTH
========================================================= */
$complaints_total = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM requests
    WHERE type = 'complaint'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);

$complaints_pending = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM requests
    WHERE type = 'complaint'
    AND status = 'pending'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);

$complaints_progress = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM requests
    WHERE type = 'complaint'
    AND status = 'in progress'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);

$complaints_done = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM requests
    WHERE type = 'complaint'
    AND status = 'completed'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);


/* =========================================================
   MAINTENANCE - SELECTED MONTH
========================================================= */
$maintenance_total = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM requests
    WHERE type = 'maintenance'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);

$maintenance_pending = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM requests
    WHERE type = 'maintenance'
    AND status = 'pending'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);

$maintenance_progress = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM requests
    WHERE type = 'maintenance'
    AND status = 'in progress'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);

$maintenance_done = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM requests
    WHERE type = 'maintenance'
    AND status = 'completed'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);


/* =========================================================
   EMERGENCY ALERTS - SELECTED MONTH
========================================================= */
$emergency_total = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM emergency_alerts
    WHERE created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);

$emergency_new = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM emergency_alerts
    WHERE status = 'new'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);

$emergency_ack = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM emergency_alerts
    WHERE status = 'acknowledged'
    AND created_at >= '$month_start 00:00:00'
    AND created_at < DATE_ADD('$month_end 00:00:00', INTERVAL 1 DAY)
    "
);


/* =========================================================
   BUILDING
========================================================= */

$total_residents = getSingleValue(
    $conn,
    "
    SELECT COUNT(DISTINCT resident_id) AS total
    FROM leases
    WHERE status = 'active'
    "
);

$active_residents = getSingleValue(
    $conn,
    "
    SELECT COUNT(DISTINCT resident_id) AS total
    FROM leases
    WHERE status='active'
    "
);

$total_units = getSingleValue(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM units
    "
);

$occupied_units = getSingleValue(
    $conn,
    "
    SELECT COUNT(DISTINCT unit_id) AS total
    FROM leases
    WHERE status='active'
    "
);

    $vacant_units = $total_units - $occupied_units;

    $occupancy_rate = $total_units > 0
    ? round(($occupied_units / $total_units) * 100)
    : 0;


/* =========================================================
   TOTAL INCOME
========================================================= */
$total_income =
    $rent_collected +
    $water_collected +
    $elec_collected;


/* =========================================================
   RENT BREAKDOWN
========================================================= */
$rent_breakdown = $conn->query("
    SELECT
        rents.id,
        rents.resident_id,
        rents.unit_id,
        rents.amount,
        rents.due_date,
        rents.paid_date,
        rents.status AS rent_status,
        users.name AS resident_name,
        units.unit_number
    FROM rents
    LEFT JOIN users
        ON rents.resident_id = users.id
    LEFT JOIN units
        ON rents.unit_id = units.id
    WHERE
        (
            rents.status = 'paid'
            AND rents.paid_date IS NOT NULL
            AND rents.paid_date != '0000-00-00'
            AND rents.paid_date
                BETWEEN '$month_start' AND '$month_end'
        )
        OR
        (
            rents.status IN ('pending', 'overdue')
            AND rents.due_date IS NOT NULL
            AND rents.due_date != '0000-00-00'
            AND rents.due_date
                BETWEEN '$month_start' AND '$month_end'
        )
    ORDER BY rents.id DESC
");


/* =========================================================
   UTILITY BREAKDOWN
========================================================= */
$utility_breakdown = $conn->query("
    SELECT
        utility_bills.id,
        utility_bills.resident_id,
        utility_bills.unit_id,
        utility_bills.type AS bill_type,
        utility_bills.amount,
        utility_bills.month AS bill_month,
        utility_bills.status AS bill_status,
        users.name AS resident_name,
        units.unit_number
    FROM utility_bills
    LEFT JOIN users
        ON utility_bills.resident_id = users.id
    LEFT JOIN units
        ON utility_bills.unit_id = units.id
    WHERE
        utility_bills.month = '$selected_month'
        OR utility_bills.month = '$month_alt'
    ORDER BY utility_bills.id DESC
");


/* =========================================================
   ADMIN DETAILS
========================================================= */
$admin_name = $_SESSION['name'] ?? 'Admin';

$admin_initial = strtoupper(
    substr($admin_name, 0, 1)
);

$generated_time = date('d M Y · H:i');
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
    Monthly Report - Apartment Hub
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
   NEW APARTMENT HUB THEME
========================================================= */

:root {

    --dark: #102F30;
    --dark-soft: #183F40;

    --sage: #627460;
    --sage-dark: #4F6150;
    --sage-card: #AAB5A5;
    --sage-card-hover: #9EAA99;
    --sage-light: #DDE5DC;
    --sage-soft: #EEF3ED;

    --latte: #B3A692;
    --latte-dark: #8C7D69;
    --latte-light: #EAE4DB;
    --latte-soft: #F3EFE9;

    --snow: #FAF9F7;
    --white: #FFFFFF;
    --page: #F5F3EF;

    --border: #DDD7CE;

    --text: #102F30;
    --text-medium: #596762;
    --text-light: #8A918C;

    --danger: #A8574F;
    --warning: #A27B43;

    --shadow:
        0 6px 20px rgba(16, 47, 48, 0.07);

    --shadow-hover:
        0 15px 35px rgba(16, 47, 48, 0.12);
}


/* =========================================================
   BODY
========================================================= */

body {

    margin: 0;

    background:
        linear-gradient(
            135deg,
            #F5F3EF 0%,
            #FAF9F7 55%,
            #F2EFEA 100%
        );

    color: var(--text);

    font-family:
        'Segoe UI',
        Arial,
        sans-serif;
}


/* =========================================================
   TOPBAR CONTENT
========================================================= */

.report-topbar-left {

    display: flex;

    align-items: center;

    gap: 12px;

    min-width: 0;
}


.report-page-title {

    margin: 0;

    display: flex;

    align-items: center;

    gap: 9px;

    color: var(--dark);

    font-size: 18px;

    font-weight: 750;
}


.report-page-title i {
    color: var(--sage);
}


.report-admin-name {

    color: var(--dark);

    font-size: 13px;

    font-weight: 700;
}


.report-admin-role {

    margin-top: 1px;

    color: var(--dark);

    font-size: 11px;
}


/* =========================================================
   PAGE
========================================================= */

.report-page {

    padding: 28px;

    max-width: 1700px;

    margin: 0 auto;
}


/* =========================================================
   SCREEN HEADER
========================================================= */

.report-header {

    margin-bottom: 25px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;
}


.report-heading h1 {

    margin: 0 0 5px;

    color: var(--dark);

    font-size: 25px;

    font-weight: 800;

    letter-spacing: -0.45px;
}


.report-heading p {

    margin: 0;

    color: var(--text-medium);

    font-size: 13px;
}


/* =========================================================
   CONTROLS
========================================================= */

.report-controls {

    display: flex;

    align-items: center;

    gap: 9px;
}


.month-form {

    display: flex;

    align-items: center;

    gap: 8px;
}


.month-input {

    min-height: 42px;

    border:
        1px solid var(--border);

    border-radius: 10px;

    background: var(--white);

    color: var(--dark);

    font-size: 12px;

    box-shadow: none !important;
}


.month-input:focus {

    border-color: var(--sage);

    box-shadow:
        0 0 0 3px
        rgba(98, 116, 96, 0.13)
        !important;
}


.btn-view-report {

    min-height: 42px;

    padding: 8px 15px;

    border: none;

    border-radius: 10px;

    background:
        linear-gradient(
            135deg,
            var(--sage),
            var(--sage-dark)
        );

    color: var(--white);

    font-size: 12px;

    font-weight: 750;

    white-space: nowrap;

    box-shadow:
        0 7px 16px
        rgba(98, 116, 96, 0.18);

    transition: 0.2s ease;
}


.btn-view-report:hover {

    color: var(--white);

    transform: translateY(-1px);
}


.btn-print {

    min-height: 42px;

    padding: 8px 15px;

    border:
        1px solid var(--border);

    border-radius: 10px;

    background: var(--latte-soft);

    color: var(--dark);

    font-size: 12px;

    font-weight: 750;

    white-space: nowrap;

    transition: 0.2s ease;
}


.btn-print:hover {

    background: var(--latte-light);

    color: var(--dark);
}


/* =========================================================
   PRINT-ONLY HEADER
========================================================= */

.print-report-header {

    display: none;

    margin-bottom: 20px;

    padding: 20px 22px;

    background:
        linear-gradient(
            135deg,
            var(--dark),
            var(--dark-soft)
        );

    color: var(--white);

    border-radius: 16px;
}


.print-brand-row {

    display: flex;

    justify-content: space-between;

    align-items: center;

    gap: 20px;
}


.print-brand {

    display: flex;

    align-items: center;

    gap: 13px;
}


.print-logo {

    width: 48px;

    height: 48px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: var(--sage-card);

    color: var(--dark);

    border-radius: 13px;

    font-size: 22px;
}


.print-brand h2 {

    margin: 0;

    color: var(--white);

    font-size: 20px;

    font-weight: 800;
}


.print-brand p {

    margin: 3px 0 0;

    color: #D7E0DC;

    font-size: 9px;
}


.print-period {

    text-align: right;
}


.print-period strong {

    display: block;

    font-size: 15px;
}


.print-period span {

    color: #D7E0DC;

    font-size: 9px;
}


/* =========================================================
   SUMMARY CARDS
========================================================= */

.summary-card {

    height: 100%;

    min-height: 145px;

    padding: 20px;

    position: relative;

    overflow: hidden;

    border-radius: 17px;

    transition:
        transform 0.22s ease,
        box-shadow 0.22s ease;
}


.summary-card:hover {

    transform: translateY(-3px);

    box-shadow: var(--shadow-hover);
}


.summary-card::after {

    content: "";

    position: absolute;

    width: 85px;

    height: 85px;

    top: -32px;

    right: -27px;

    border-radius: 50%;

    background:
        rgba(255, 255, 255, 0.05);
}


.summary-card.stat-dark {

    background:
        linear-gradient(
            145deg,
            #102F30,
            #183F40
        );

    border:
        1px solid #274746;

    box-shadow:
        0 8px 22px
        rgba(16, 47, 48, 0.18);
}


.summary-top {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 10px;
}


.summary-icon {

    width: 42px;

    height: 42px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 12px;

    background: #F7F7F3;

    color: var(--sage);

    font-size: 17px;
}


.card-label {

    margin-top: 15px;

    color: #C9D2CE;

    font-size: 10px;

    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.65px;
}


.card-value {

    margin-top: 4px;

    color: var(--white);

    font-size: 22px;

    font-weight: 850;

    letter-spacing: -0.35px;
}


.card-small {

    margin-top: 6px;

    color: #AEBDB7;

    font-size: 11px;
}


/* =========================================================
   PROGRESS
========================================================= */

.report-progress {

    height: 7px;

    margin-top: 12px;

    overflow: hidden;

    background:
        rgba(255, 255, 255, 0.18);

    border-radius: 20px;
}


.report-progress-bar {

    height: 100%;

    background: var(--sage-light);

    border-radius: 20px;
}


/* =========================================================
   SECTION CARD
========================================================= */

.section-card {

    height: 100%;

    background:
        linear-gradient(
            145deg,
            #FAF9F7,
            #F8F6F2
        );

    border:
        1px solid var(--border);

    border-radius: 18px;

    box-shadow: var(--shadow);

    overflow: hidden;
}


.section-body {

    padding: 24px;
}


.section-heading {

    margin-bottom: 20px;

    display: flex;

    align-items: center;

    gap: 11px;
}


.section-heading-icon {

    width: 38px;

    height: 38px;

    min-width: 38px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 11px;

    background: var(--sage-soft);

    color: var(--sage-dark);

    font-size: 16px;
}


.section-heading h2 {

    margin: 0;

    color: var(--dark);

    font-size: 16px;

    font-weight: 800;
}


.section-heading p {

    margin: 2px 0 0;

    color: var(--text-light);

    font-size: 10px;
}


/* =========================================================
   SAGE MINI CARDS
========================================================= */

.mini-stat {

    height: 100%;

    padding: 16px;

    background: var(--sage-card);

    border:
        1px solid #98A593;

    border-radius: 13px;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease,
        background 0.2s ease;
}


.mini-stat:hover {

    transform: translateY(-2px);

    background: var(--sage-card-hover);

    box-shadow:
        0 8px 18px
        rgba(16, 47, 48, 0.12);
}


.mini-stat-icon {

    width: 34px;

    height: 34px;

    margin-bottom: 11px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 9px;

    background:
        rgba(255, 255, 255, 0.58);

    color: var(--dark);

    font-size: 14px;
}


.mini-stat small {

    color: #334A45;

    font-size: 10px;

    font-weight: 700;
}


.mini-stat h4 {

    margin: 4px 0 0;

    color: var(--dark);

    font-size: 20px;

    font-weight: 850;
}


.mini-detail {

    margin-top: 5px;

    display: block;

    color: #40544F;

    font-size: 10px;
}


/* =========================================================
   TABLES
========================================================= */

.report-table-wrap {

    overflow-x: auto;

    border:
        1px solid var(--border);

    border-radius: 13px;
}


.report-table {

    width: 100%;

    min-width: 760px;

    margin: 0;

    border-collapse: separate;

    border-spacing: 0;
}


.report-table thead th {

    padding: 13px 14px;

    background: var(--dark);

    color: var(--snow);

    border: none;

    font-size: 10px;

    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.55px;

    white-space: nowrap;
}


.report-table tbody td {

    padding: 14px;

    vertical-align: middle;

    background:
        rgba(250, 249, 247, 0.72);

    color: var(--text-medium);

    border-bottom:
        1px solid #EAE5DD;

    font-size: 12px;
}


.report-table tbody tr:last-child td {
    border-bottom: none;
}


.report-table tbody tr:hover td {
    background: var(--sage-soft);
}


.resident-name {

    color: var(--dark);

    font-weight: 800;
}


.amount-text {

    color: var(--dark);

    font-weight: 800;

    white-space: nowrap;
}


/* =========================================================
   BADGES
========================================================= */

.unit-badge,
.type-badge,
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


.unit-badge {

    background: var(--latte-soft);

    color: #746653;
}


.type-water {

    background: #E2EEEB;

    color: #527B78;
}


.type-electricity {

    background: var(--latte-soft);

    color: #887864;
}


.status-badge::before {

    content: "";

    width: 6px;

    height: 6px;

    border-radius: 50%;
}


.status-paid {

    background: var(--sage-light);

    color: var(--sage-dark);
}


.status-paid::before {
    background: var(--sage-dark);
}


.status-pending {

    background: #F4EAD9;

    color: var(--warning);
}


.status-pending::before {
    background: var(--warning);
}


.status-overdue {

    background: #F5E4E1;

    color: var(--danger);
}


.status-overdue::before {
    background: var(--danger);
}


/* =========================================================
   EMPTY
========================================================= */

.empty-state {

    padding: 42px 20px !important;

    text-align: center;

    color:
        var(--text-light) !important;
}


.empty-state i {

    margin-bottom: 8px;

    display: block;

    color: var(--latte);

    font-size: 27px;
}


/* =========================================================
   REPORT FOOTER
========================================================= */

.report-footer {

    margin-top: 20px;

    padding: 15px 18px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 15px;

    background: var(--latte-soft);

    border:
        1px solid var(--border);

    border-radius: 13px;

    color: var(--text-medium);

    font-size: 10px;
}


.report-footer strong {
    color: var(--dark);
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 991.98px) {

    .report-page {
        padding: 22px 20px;
    }

    .report-header {

        align-items: stretch;

        flex-direction: column;
    }

    .report-controls {
        width: 100%;
    }

    .month-form {
        flex: 1;
    }

    .month-input {
        flex: 1;
    }
}


@media (max-width: 767.98px) {

    .report-page {
        padding: 18px 14px;
    }

    .report-page-title {
        font-size: 15px;
    }

    .report-admin-text {
        display: none;
    }

    .report-heading h1 {
        font-size: 21px;
    }

    .report-controls {

        align-items: stretch;

        flex-direction: column;
    }

    .month-form {

        align-items: stretch;

        flex-direction: column;
    }

    .month-input,
    .btn-view-report,
    .btn-print {

        width: 100%;
    }

    .section-body {
        padding: 18px;
    }

    .report-footer {

        align-items: flex-start;

        flex-direction: column;
    }
}


@media (max-width: 420px) {

    .report-page {

        padding-left: 11px;

        padding-right: 11px;
    }

    .report-page-title span {
        display: none;
    }

    .summary-card {
        padding: 17px;
    }

    .card-value {
        font-size: 19px;
    }

    .section-body {
        padding: 15px;
    }
}


/* =========================================================
   CLEAN OVERVIEW SECTIONS
========================================================= */

.overview-section {
    background: linear-gradient(
        145deg,
        #FAF9F7,
        #F8F6F2
    );
    border: 1px solid var(--border);
    border-radius: 18px;
    box-shadow: var(--shadow);
    overflow: hidden;
}

.overview-section-body {
    padding: 24px;
}

/* Header */
.overview-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}

.overview-header-icon {
    width: 40px;
    height: 40px;
    min-width: 40px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 11px;

    background: var(--sage-soft);
    color: var(--sage-dark);

    font-size: 17px;
}

.overview-header h2 {
    margin: 0;
    color: var(--dark);
    font-size: 16px;
    font-weight: 800;
}

.overview-header p {
    margin: 3px 0 0;
    color: var(--text-light);
    font-size: 10px;
}

/* =========================================================
   BUILDING GRID - 5 CLEAN CARDS
========================================================= */

.building-overview-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

/* =========================================================
   SERVICE GRID - 6 CLEAN CARDS
========================================================= */
.service-overview-grid{

    display:grid;

    grid-template-columns:repeat(4,minmax(0,1fr));

    gap:14px;

}

/* =========================================================
   OVERVIEW CARD
========================================================= */

.overview-stat-card {
    min-width: 0;
    min-height: 165px;

    padding: 17px;

    display: flex;
    flex-direction: column;
    justify-content: space-between;

    background: var(--sage-card);

    border: 1px solid #98A593;
    border-radius: 14px;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease,
        background 0.2s ease;
}

.overview-stat-card:hover {
    transform: translateY(-2px);
    background: var(--sage-card-hover);

    box-shadow:
        0 8px 18px rgba(16, 47, 48, 0.12);
}

/* Top row */
.overview-stat-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}

.overview-stat-icon {
    width: 42px;
    height: 42px;
    min-width: 36px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background: rgba(255, 255, 255, 0.62);
    color: var(--dark);

    font-size: 15px;
}

/* Main content */
.overview-stat-content {
    margin-top: 14px;
}

.overview-stat-label {
    display: block;

    color: #334A45;

    font-size: 10px;
    font-weight: 750;

    line-height: 1.3;
}

.overview-stat-value {
    margin: 5px 0 0;

    color: var(--dark);

    font-size: 23px;
    font-weight: 850;

    line-height: 1;
}

/* Bottom detail */
.overview-stat-detail {
    margin-top: 10px;

    color: #40544F;

    font-size: 12px;
    line-height: 1.4;
}

/* Small status pill */
.overview-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;

    padding: 4px 8px;

    border-radius: 20px;

    background: rgba(255, 255, 255, 0.48);

    color: var(--dark);

    font-size: 12px;
    font-weight: 700;
}

/* Emergency variation */
.overview-stat-card.emergency-card {
    background: #B89D94;
    border-color: #A98D84;
}

.overview-stat-card.emergency-card:hover {
    background: #AE9188;
}

/* Completed variation */
.overview-stat-card.completed-card {
    background: #B8C2B3;
    border-color: #A5B19F;
}

/* =========================================================
   RESPONSIVE OVERVIEW
========================================================= */

@media (max-width: 1199.98px) {

    .building-overview-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .service-overview-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 767.98px) {

    .overview-section-body {
        padding: 18px;
    }

    .building-overview-grid,
    .service-overview-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 480px) {

    .building-overview-grid,
    .service-overview-grid {
        grid-template-columns: 1fr;
    }

    .overview-stat-card {
        min-height: 125px;
    }
}
/* =========================================================
   CLEAN OVERVIEW SECTIONS
========================================================= */

.overview-section {
    background: linear-gradient(
        145deg,
        #FAF9F7,
        #F8F6F2
    );
    border: 1px solid var(--border);
    border-radius: 18px;
    box-shadow: var(--shadow);
    overflow: hidden;
}

.overview-section-body {
    padding: 24px;
}

/* Header */
.overview-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}

.overview-header-icon {
    width: 40px;
    height: 40px;
    min-width: 40px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 11px;

    background: var(--sage-soft);
    color: var(--sage-dark);

    font-size: 17px;
}

.overview-header h2 {
    margin: 0;
    color: var(--dark);
    font-size: 16px;
    font-weight: 800;
}

.overview-header p {
    margin: 3px 0 0;
    color: var(--sage-dark);
    font-size: 10px;
}

/* =========================================================
   BUILDING GRID - 5 CLEAN CARDS
========================================================= */

.building-overview-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
    min-width: 0;
    min-height: 125px;
    font-size: 12px;
}

/* =========================================================
   SERVICE GRID - 6 CLEAN CARDS
========================================================= */

.service-overview-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

/* =========================================================
   OVERVIEW CARD
========================================================= */

.overview-stat-card {
    min-width: 0;
    min-height: 145px;

    padding: 17px;

    display: flex;
    flex-direction: column;
    justify-content: space-between;

    background: var(--sage-card);

    border: 1px solid #98A593;
    border-radius: 14px;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease,
        background 0.2s ease;
}

.overview-stat-card:hover {
    transform: translateY(-2px);
    background: var(--sage-card-hover);

    box-shadow:
        0 8px 18px rgba(16, 47, 48, 0.12);
}

/* Top row */
.overview-stat-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}

.overview-stat-icon {
    width: 36px;
    height: 36px;
    min-width: 36px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background: rgba(255, 255, 255, 0.62);
    color: var(--dark);

    font-size: 15px;
}

/* Main content */
.overview-stat-content {
    margin-top: 14px;
}

.overview-stat-label {
    display: block;

    color: #15211e;

    font-size: 10px;
    font-weight: 750;

    line-height: 1.3;
}

.overview-stat-value {
    margin: 5px 0 0;

    color: var(--dark);

    font-size: 23px;
    font-weight: 850;

    line-height: 1;
}

/* Bottom detail */
.overview-stat-detail {
    margin-top: 10px;

    color: #40544F;

    font-size: 10px;
    line-height: 1.4;
}

/* Small status pill */
.overview-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;

    padding: 4px 8px;

    border-radius: 20px;

    background: rgba(255, 255, 255, 0.48);

    color: var(--dark);

    font-size: 9px;
    font-weight: 700;
}

/* Emergency variation */
.overview-stat-card.emergency-card {
    background: #B89D94;
    border-color: #A98D84;
}

.overview-stat-card.emergency-card:hover {
    background: #AE9188;
}

/* Completed variation */
.overview-stat-card.completed-card {
    background: #B8C2B3;
    border-color: #A5B19F;
}

/* =========================================================
   RESPONSIVE OVERVIEW
========================================================= */

@media (max-width: 1199.98px) {

    .building-overview-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .service-overview-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 767.98px) {

    .overview-section-body {
        padding: 18px;
    }

    .building-overview-grid,
    .service-overview-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 480px) {

    .building-overview-grid,
    .service-overview-grid {
        grid-template-columns: 1fr;
    }

    .overview-stat-card {
        min-height: 125px;
    }
}


/* =========================================================
   PROFESSIONAL A4 PRINT
========================================================= */

@media print {

    @page {

        size: A4 portrait;

        margin: 10mm;
    }


    * {

        -webkit-print-color-adjust:
            exact !important;

        print-color-adjust:
            exact !important;
    }


    .sidebar,
    .topbar,
    .no-print,
    .sidebar-overlay {

        display: none !important;
    }


    .main-content {

        margin-left: 0 !important;

        width: 100% !important;
    }


    body {

        background:
            #FFFFFF !important;
    }


    .report-page {

        max-width: none !important;

        padding: 0 !important;

        margin: 0 !important;
    }


    .print-report-header {

        display: block !important;
    }


    .report-header {

        margin-bottom: 14px;
    }


    .report-heading h1 {

        font-size: 19px !important;
    }


    .report-heading p {

        font-size: 9px !important;
    }


    .summary-card {

        min-height: 115px !important;

        padding: 14px !important;

        box-shadow: none !important;

        break-inside: avoid;

        page-break-inside: avoid;
    }


    .summary-card.stat-dark {

        background:
            #102F30 !important;

        border-color:
            #274746 !important;
    }


    .summary-icon {

        width: 34px !important;

        height: 34px !important;

        font-size: 14px !important;
    }


    .card-label {

        margin-top: 9px !important;

        font-size: 8px !important;
    }


    .card-value {

        font-size: 16px !important;
    }


    .card-small {

        font-size: 8px !important;
    }


    .section-card {

        box-shadow: none !important;

        break-inside: avoid;

        page-break-inside: avoid;
    }


    .section-body {

        padding: 15px !important;
    }


    .section-heading {

        margin-bottom: 12px !important;
    }


    .section-heading-icon {

        width: 32px !important;

        height: 32px !important;

        min-width: 32px !important;
    }


    .section-heading h2 {

        font-size: 13px !important;
    }


    .section-heading p {

        font-size: 8px !important;
    }


    .mini-stat {

        padding: 11px !important;

        background:
            #AAB5A5 !important;

        border-color:
            #98A593 !important;

        box-shadow: none !important;

        break-inside: avoid;
    }


    .mini-stat-icon {

        width: 28px !important;

        height: 28px !important;

        margin-bottom: 7px !important;
    }


    .mini-stat h4 {

        font-size: 16px !important;
    }


    .mini-stat small,
    .mini-detail {

        font-size: 8px !important;
    }


    .report-table-wrap {

        overflow: visible !important;
    }


    .report-table {

        min-width: 0 !important;

        width: 100% !important;
    }


    .report-table thead {

        display: table-header-group;
    }


    .report-table thead th {

        padding:
            7px 6px !important;

        background:
            #102F30 !important;

        color:
            #FFFFFF !important;

        font-size:
            7px !important;
    }


    .report-table tbody td {

        padding:
            7px 6px !important;

        font-size:
            8px !important;
    }


    .report-table tr {

        break-inside: avoid;

        page-break-inside: avoid;
    }


    .unit-badge,
    .type-badge,
    .status-badge {

        padding:
            4px 6px !important;

        font-size:
            7px !important;
    }


    .report-footer {

        margin-top: 12px;

        padding: 9px 11px;

        font-size: 8px;

        break-inside: avoid;
    }
}
.overview-section {
    box-shadow: none !important;
    break-inside: avoid;
    page-break-inside: avoid;
}

.overview-section-body {
    padding: 14px !important;
}

.overview-header {
    margin-bottom: 11px !important;
}

.overview-header-icon {
    width: 31px !important;
    height: 31px !important;
    min-width: 31px !important;
    font-size: 13px !important;
}

.overview-header h2 {
    font-size: 15px !important;
}

.overview-header p {
    font-size: 12px !important;
}

.building-overview-grid {
    grid-template-columns:
        repeat(5, minmax(0, 1fr)) !important;

    gap: 7px !important;
}

.service-overview-grid {
    grid-template-columns:
        repeat(3, minmax(0, 1fr)) !important;

    gap: 7px !important;
}

.overview-stat-card {
    min-height: 92px !important;
    padding: 9px !important;

    background: #AAB5A5 !important;

    border-color: #98A593 !important;

    box-shadow: none !important;

    break-inside: avoid;
    page-break-inside: avoid;
}

.overview-stat-card.completed-card {
    background: #B8C2B3 !important;
}

.overview-stat-card.emergency-card {
    background: #B89D94 !important;
    border-color: #A98D84 !important;
}

.overview-stat-icon {
    width: 30px !important;
    height: 30px !important;
    min-width: 25px !important;

    font-size: 11px !important;
}

.overview-pill {
    padding: 3px 5px !important;
    font-size: 12px !important;
}

.overview-stat-content {
    margin-top: 7px !important;
}

.overview-stat-label {
    font-size: 12px !important;
}

.overview-stat-value {
    margin-top: 3px !important;
    font-size: 20px !important;
}

.overview-stat-detail {
    margin-top: 6px !important;
    font-size: 12px !important;
}


@media(max-width:1199px){

.service-overview-grid{

grid-template-columns:repeat(2,1fr);

}

}

@media(max-width:767px){

.service-overview-grid{

grid-template-columns:1fr;

}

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

        <div class="report-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>


            <h5 class="report-page-title">

                <i class="bi bi-bar-chart-line"></i>

                <span>
                    Monthly Report
                </span>

            </h5>

        </div>


        <div class="admin-info">

            <div class="report-admin-text">

                <div class="report-admin-name">
                    <?php
                    echo htmlspecialchars($admin_name);
                    ?>
                </div>

                <div class="report-admin-role">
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
         PAGE
    ====================================================== -->
    <div class="report-page">


        <!-- =================================================
             PRINT HEADER
        ================================================== -->
        <div class="print-report-header">

            <div class="print-brand-row">

                <div class="print-brand">

                    <div class="print-logo">
                        <i class="bi bi-buildings"></i>
                    </div>

                    <div>

                        <h2>
                            Apartment Hub
                        </h2>

                        <p>
                            Property Management System
                            · Nawalapitiya
                        </p>

                    </div>

                </div>


                <div class="print-period">

                    <strong>
                        <?php
                        echo htmlspecialchars($month_name);
                        ?>
                    </strong>

                    <span>
                        Monthly Management Report
                    </span>

                </div>

            </div>

        </div>


        <!-- =================================================
             REPORT HEADER
        ================================================== -->
        <div class="report-header">

            <div class="report-heading">

                <h1>

                    <?php
                    echo htmlspecialchars($month_name);
                    ?>

                    Report

                </h1>

                <p>
                    Financial, building and service management
                    overview for the selected month.
                </p>

            </div>


            <div class="report-controls no-print">


                <form
                    action="reports.php"
                    method="GET"
                    class="month-form"
                >

                    <input
                        type="month"
                        name="month"
                        class="form-control month-input"
                        value="<?php
                        echo htmlspecialchars($selected_month);
                        ?>"
                        required
                    >


                </form>


                <button
                    type="button"
                    onclick="window.print()"
                    class="btn btn-print"
                >

                    <i class="bi bi-printer me-1"></i>

                    Print

                </button>

            </div>

        </div>




        <!-- =================================================
             FINANCIAL SUMMARY
        ================================================== -->
        <div class="row g-3 mb-4">


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon">
                        <i class="bi bi-wallet2"></i>
                    </div>

                    <div class="card-label">
                        Total Income
                    </div>

                    <div class="card-value">

                        Rs.
                        <?php
                        echo number_format(
                            (float)$total_income
                        );
                        ?>

                    </div>

                    <div class="card-small">
                        Paid rent + paid utilities
                    </div>

                </div>

            </div>


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>

                    <div class="card-label">
                        Rent Collected
                    </div>

                    <div class="card-value">

                        Rs.
                        <?php
                        echo number_format(
                            (float)$rent_collected
                        );
                        ?>

                    </div>

                    <div class="card-small">

                        <?php
                        echo (int)$rent_paid_count;
                        ?>

                        paid records

                    </div>

                </div>

            </div>


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon">
                        <i class="bi bi-hourglass-split"></i>
                    </div>

                    <div class="card-label">
                        Pending Rent
                    </div>

                    <div class="card-value">

                        Rs.
                        <?php
                        echo number_format(
                            (float)$rent_pending
                        );
                        ?>

                    </div>

                    <div class="card-small">

                        <?php
                        echo (int)$rent_pend_count;
                        ?>

                        pending records

                    </div>

                </div>

            </div>


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>

                    <div class="card-label">
                        Overdue Rent
                    </div>

                    <div class="card-value">

                        Rs.
                        <?php
                        echo number_format(
                            (float)$rent_overdue
                        );
                        ?>

                    </div>

                    <div class="card-small">

                        <?php
                        echo (int)$rent_over_count;
                        ?>

                        overdue records

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             SECOND SUMMARY
        ================================================== -->
        <div class="row g-3 mb-4">


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>

                    <div class="card-label">
                        Collection Rate
                    </div>

                    <div class="card-value">

                        <?php
                        echo (int)$collection_rate;
                        ?>%

                    </div>

                    <div class="report-progress">

                        <div
                            class="report-progress-bar"
                            style="width:<?php
                            echo min(
                                100,
                                max(
                                    0,
                                    (int)$collection_rate
                                )
                            );
                            ?>%;"
                        ></div>

                    </div>

                </div>

            </div>


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon">
                        <i class="bi bi-droplet-fill"></i>
                    </div>

                    <div class="card-label">
                        Paid Water
                    </div>

                    <div class="card-value">

                        Rs.
                        <?php
                        echo number_format(
                            (float)$water_collected
                        );
                        ?>

                    </div>

                    <div class="card-small">

                        Total billed:
                        Rs.
                        <?php
                        echo number_format(
                            (float)$total_water_all
                        );
                        ?>

                    </div>

                </div>

            </div>


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon">
                        <i class="bi bi-lightning-charge-fill"></i>
                    </div>

                    <div class="card-label">
                        Paid Electricity
                    </div>

                    <div class="card-value">

                        Rs.
                        <?php
                        echo number_format(
                            (float)$elec_collected
                        );
                        ?>

                    </div>

                    <div class="card-small">

                        Total billed:
                        Rs.
                        <?php
                        echo number_format(
                            (float)$total_elec_all
                        );
                        ?>

                    </div>

                </div>

            </div>


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon">
                        <i class="bi bi-receipt"></i>
                    </div>

                    <div class="card-label">
                        Utility Bills
                    </div>

                    <div class="card-value">

                        <?php
                        echo (int)$bills_paid_count;
                        ?>

                        Paid

                    </div>

                    <div class="card-small">

                        <?php
                        echo (int)$bills_pending_count;
                        ?>

                        pending bills

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
     BUILDING OVERVIEW
================================================= -->

<div class="overview-section mb-4">

    <div class="overview-section-body">

        <div class="overview-header">

            <div class="overview-header-icon">
                <i class="bi bi-buildings"></i>
            </div>

            <div>
                <h2>Building Overview</h2>
                <p>Current apartment occupancy and resident information</p>
            </div>

        </div>

        <div class="building-overview-grid">

            <!-- Total Residents -->

            <div class="overview-stat-card">

                <div class="overview-stat-top">

                    <div class="overview-stat-icon">
                        <i class="bi bi-people-fill"></i>
                    </div>

                    <span class="overview-pill">
                        Residents
                    </span>

                </div>

                <div class="overview-stat-content">

                    <span class="overview-stat-label">
Current Residents                    </span>

                    <div class="overview-stat-value">
                        <?= $total_residents ?>
                    </div>

                </div>

                <div class="overview-stat-detail">
                    Registered residents
                </div>

            </div>

            <!-- Active Residents -->

            <div class="overview-stat-card completed-card">

                <div class="overview-stat-top">

                    <div class="overview-stat-icon">
                        <i class="bi bi-person-check-fill"></i>
                    </div>

                    <span class="overview-pill">
                        Active
                    </span>

                </div>

                <div class="overview-stat-content">

                    <span class="overview-stat-label">
                        Active Residents
                    </span>

                    <div class="overview-stat-value">
                        <?= $active_residents ?>
                    </div>

                </div>

                <div class="overview-stat-detail">
                    Currently living
                </div>

            </div>

            <!-- Total Units -->

            <div class="overview-stat-card">

                <div class="overview-stat-top">

                    <div class="overview-stat-icon">
                        <i class="bi bi-house-door-fill"></i>
                    </div>

                    <span class="overview-pill">
                        Units
                    </span>

                </div>

                <div class="overview-stat-content">

                    <span class="overview-stat-label">
                        Total Units
                    </span>

                    <div class="overview-stat-value">
                        <?= $total_units ?>
                    </div>

                </div>

                <div class="overview-stat-detail">
                    Apartment units
                </div>

            </div>

            <!-- Occupied -->

            <div class="overview-stat-card completed-card">

                <div class="overview-stat-top">

                    <div class="overview-stat-icon">
                        <i class="bi bi-house-check-fill"></i>
                    </div>

                    <span class="overview-pill">
                        Occupied
                    </span>

                </div>

                <div class="overview-stat-content">

                    <span class="overview-stat-label">
                        Occupied Units
                    </span>

                    <div class="overview-stat-value">
                        <?= $occupied_units ?>
                    </div>

                </div>

                <div class="overview-stat-detail">
                    Currently occupied
                </div>

            </div>

            <!-- Vacant -->

            <div class="overview-stat-card">

                <div class="overview-stat-top">

                    <div class="overview-stat-icon">
                        <i class="bi bi-door-open-fill"></i>
                    </div>

                    <span class="overview-pill">
                        Available
                    </span>

                </div>

                <div class="overview-stat-content">

                    <span class="overview-stat-label">
                        Vacant Units
                    </span>

                    <div class="overview-stat-value">
                        <?= $vacant_units ?>
                    </div>

                </div>

                <div class="overview-stat-detail">
                    Ready for booking
                </div>

            </div>

        </div>

    </div>

</div>


<!-- =================================================
     SYSTEM OVERVIEW
================================================= -->

<div class="overview-section mb-4">

    <div class="overview-section-body">

        <div class="overview-header">

            <div class="overview-header-icon">
                <i class="bi bi-clipboard-data"></i>
            </div>

            <div>
                <h2>System Overview</h2>
                <p>Service requests and operational activity for the selected month</p>
            </div>

        </div>

        <div class="service-overview-grid">

            <!-- Complaints -->

            <div class="overview-stat-card">

                <div class="overview-stat-top">

                    <div class="overview-stat-icon">
                        <i class="bi bi-chat-left-text-fill"></i>
                    </div>

                    <span class="overview-pill">
                        Complaints
                    </span>

                </div>

                <div class="overview-stat-content">

                    <span class="overview-stat-label">
                        Complaint Requests
                    </span>

                    <div class="overview-stat-value">
                        <?= $complaints_total ?>
                    </div>

                </div>

                <div class="overview-stat-detail">
                    Submitted this month
                </div>

            </div>


            <!-- Maintenance -->

            <div class="overview-stat-card">

                <div class="overview-stat-top">

                    <div class="overview-stat-icon">
                        <i class="bi bi-tools"></i>
                    </div>

                    <span class="overview-pill">
                        Maintenance
                    </span>

                </div>

                <div class="overview-stat-content">

                    <span class="overview-stat-label">
                        Maintenance Requests
                    </span>

                    <div class="overview-stat-value">
                        <?= $maintenance_total ?>
                    </div>

                </div>

                <div class="overview-stat-detail">
                    Submitted this month
                </div>

            </div>


            <!-- Emergency -->

            <div class="overview-stat-card emergency-card">

                <div class="overview-stat-top">

                    <div class="overview-stat-icon">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>

                    <span class="overview-pill">
                        Emergency
                    </span>

                </div>

                <div class="overview-stat-content">

                    <span class="overview-stat-label">
                        Emergency Alerts
                    </span>

                    <div class="overview-stat-value">
                        <?= $emergency_total ?>
                    </div>

                </div>

                <div class="overview-stat-detail">
                    Alerts received
                </div>

            </div>


            <!-- Completed -->

            <div class="overview-stat-card completed-card">

                <div class="overview-stat-top">

                    <div class="overview-stat-icon">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>

                    <span class="overview-pill">
                        Completed
                    </span>

                </div>

                <div class="overview-stat-content">

                    <span class="overview-stat-label">
                        Completed Requests
                    </span>

                    <div class="overview-stat-value">
                        <?= $complaints_done + $maintenance_done ?>
                    </div>

                </div>

                <div class="overview-stat-detail">
                    Successfully resolved
                </div>

            </div>

        </div>

    </div>

</div>




        <!-- =================================================
             RENT BREAKDOWN
        ================================================== -->
        <div class="section-card mb-4">

            <div class="section-body">

                <div class="section-heading">

                    <div class="section-heading-icon">
                        <i class="bi bi-cash-coin"></i>
                    </div>

                    <div>

                        <h2>
                            Rent Breakdown
                        </h2>

                        <p>

                            <?php
                            echo htmlspecialchars($month_name);
                            ?>

                            activity: payments received plus rents due

                        </p>

                    </div>

                </div>


                <div class="report-table-wrap">

                    <table class="report-table">

                        <thead>

                            <tr>

                                <th>Resident</th>

                                <th>Unit</th>

                                <th>Amount</th>

                                <th>Due Date</th>

                                <th>Paid Date</th>

                                <th>Status</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php
                        if (
                            $rent_breakdown &&
                            $rent_breakdown->num_rows > 0
                        ):
                        ?>

                            <?php
                            while (
                                $rent =
                                    $rent_breakdown->fetch_assoc()
                            ):
                            ?>

                                <?php
                                $rent_status = strtolower(
                                    $rent['rent_status']
                                    ?? 'pending'
                                );

                                $rent_class = 'status-pending';

                                if ($rent_status === 'paid') {
                                    $rent_class = 'status-paid';
                                } elseif ($rent_status === 'overdue') {
                                    $rent_class = 'status-overdue';
                                }
                                ?>


                                <tr>

                                    <td>

                                        <span class="resident-name">

                                            <?php
                                            echo htmlspecialchars(
                                                $rent['resident_name']
                                                ?? 'N/A'
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <span class="unit-badge">

                                            <i class="bi bi-door-closed"></i>

                                            Unit

                                            <?php
                                            echo htmlspecialchars(
                                                $rent['unit_number']
                                                ?? 'N/A'
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <span class="amount-text">

                                            Rs.

                                            <?php
                                            echo number_format(
                                                (float)$rent['amount']
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?php
                                        if (
                                            !empty($rent['due_date']) &&
                                            $rent['due_date'] !== '0000-00-00'
                                        ) {

                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $rent['due_date']
                                                )
                                            );

                                        } else {

                                            echo '-';
                                        }
                                        ?>

                                    </td>


                                    <td>

                                        <?php
                                        if (
                                            !empty($rent['paid_date']) &&
                                            $rent['paid_date'] !== '0000-00-00'
                                        ) {

                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $rent['paid_date']
                                                )
                                            );

                                        } else {

                                            echo '-';
                                        }
                                        ?>

                                    </td>


                                    <td>

                                        <span
                                            class="status-badge <?php
                                            echo $rent_class;
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                ucfirst($rent_status)
                                            );
                                            ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endwhile; ?>


                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="6"
                                    class="empty-state"
                                >

                                    <i class="bi bi-cash-stack"></i>

                                    No rent records found for

                                    <?php
                                    echo htmlspecialchars($month_name);
                                    ?>.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <!-- =================================================
             UTILITY BREAKDOWN
        ================================================== -->
        <div class="section-card mb-4">

            <div class="section-body">

                <div class="section-heading">

                    <div class="section-heading-icon">
                        <i class="bi bi-lightning-charge"></i>
                    </div>

                    <div>

                        <h2>
                            Utility Bill Breakdown
                        </h2>

                        <p>

                            <?php
                            echo htmlspecialchars($month_name);
                            ?>

                            utility records

                        </p>

                    </div>

                </div>


                <div class="report-table-wrap">

                    <table class="report-table">

                        <thead>

                            <tr>

                                <th>Resident</th>

                                <th>Unit</th>

                                <th>Type</th>

                                <th>Amount</th>

                                <th>Month</th>

                                <th>Status</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php
                        if (
                            $utility_breakdown &&
                            $utility_breakdown->num_rows > 0
                        ):
                        ?>

                            <?php
                            while (
                                $bill =
                                    $utility_breakdown->fetch_assoc()
                            ):
                            ?>

                                <?php
                                $bill_type = strtolower(
                                    $bill['bill_type']
                                    ?? ''
                                );

                                $bill_status = strtolower(
                                    $bill['bill_status']
                                    ?? 'pending'
                                );

                                $bill_class =
                                    $bill_status === 'paid'
                                        ? 'status-paid'
                                        : 'status-pending';
                                ?>


                                <tr>


                                    <td>

                                        <span class="resident-name">

                                            <?php
                                            echo htmlspecialchars(
                                                $bill['resident_name']
                                                ?? 'N/A'
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <span class="unit-badge">

                                            <i class="bi bi-door-closed"></i>

                                            Unit

                                            <?php
                                            echo htmlspecialchars(
                                                $bill['unit_number']
                                                ?? 'N/A'
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?php
                                        if ($bill_type === 'water'):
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


                                    <td>

                                        <span class="amount-text">

                                            Rs.

                                            <?php
                                            echo number_format(
                                                (float)$bill['amount']
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?php
                                        $displayMonth =
                                            DateTime::createFromFormat(
                                                '!Y-m',
                                                $bill['bill_month']
                                            );

                                        if (
                                            $displayMonth &&
                                            $displayMonth->format('Y-m')
                                                === $bill['bill_month']
                                        ) {

                                            echo htmlspecialchars(
                                                $displayMonth->format(
                                                    'M Y'
                                                )
                                            );

                                        } else {

                                            echo htmlspecialchars(
                                                $bill['bill_month']
                                                ?? 'N/A'
                                            );
                                        }
                                        ?>

                                    </td>


                                    <td>

                                        <span
                                            class="status-badge <?php
                                            echo $bill_class;
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                ucfirst($bill_status)
                                            );
                                            ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endwhile; ?>


                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="6"
                                    class="empty-state"
                                >

                                    <i class="bi bi-receipt"></i>

                                    No utility bills found for

                                    <?php
                                    echo htmlspecialchars($month_name);
                                    ?>.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <!-- =================================================
             REPORT FOOTER
        ================================================== -->
        <div class="report-footer">

            <div>

                <strong>
                    Apartment Hub
                </strong>

                · Monthly Management Report

Confidential • Internal Use Only

            </div>


            <div>

                Generated by

                <strong>
                    <?php
                    echo htmlspecialchars($admin_name);
                    ?>
                </strong>

                ·

                <?php
                echo htmlspecialchars($generated_time);
                ?>

                · Asia/Colombo

            </div>

        </div>


    </div>

</div>


</body>

</html>