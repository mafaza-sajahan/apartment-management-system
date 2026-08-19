<?php
session_start();

require '../db.php';

date_default_timezone_set('Asia/Colombo');


/* =========================================================
   ADMIN AUTHENTICATION
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

$admin_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET ACTIVE ADMIN
========================================================= */

$stmtAdmin = $conn->prepare(
    "SELECT id, name, email
     FROM users
     WHERE id = ?
       AND role = 'admin'
       AND status = 'active'
     LIMIT 1"
);

if (!$stmtAdmin) {
    die('Unable to load administrator account.');
}

$stmtAdmin->bind_param(
    "i",
    $admin_id
);

$stmtAdmin->execute();

$adminResult = $stmtAdmin->get_result();

if ($adminResult->num_rows !== 1) {

    $stmtAdmin->close();

    session_unset();
    session_destroy();

    header('Location: ../login.php');
    exit;
}

$admin = $adminResult->fetch_assoc();

$stmtAdmin->close();




/* =========================================================
   FILTER
========================================================= */

$allowedFilters = [
    'all',
    'pending',
    'awaiting_advance',
    'confirmed',
    'rejected',
    'expired',
    'cancelled'
];

$filter = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');

if (
    !in_array(
        $filter,
        $allowedFilters,
        true
    )
) {
    $filter = 'all';
}


/* =========================================================
   GET BOOKING COUNTS
========================================================= */

$counts = [
    'all' => 0,
    'pending' => 0,
    'awaiting_advance' => 0,
    'confirmed' => 0,
    'rejected' => 0,
    'expired' => 0,
    'cancelled' => 0
];

$countResult = $conn->query(
    "SELECT
        status,
        COUNT(*) AS total
     FROM bookings
     GROUP BY status"
);

if ($countResult) {

    while ($row = $countResult->fetch_assoc()) {

        $status = $row['status'];
        $total = (int) $row['total'];

        if (array_key_exists($status, $counts)) {
            $counts[$status] = $total;
        }

        $counts['all'] += $total;
    }
}


/* =========================================================
   GET BOOKINGS
========================================================= */

$bookings = [];

$baseSql =
    "SELECT
        b.id,
        b.resident_id,
        b.unit_id,
        b.duration_months,
        b.preferred_start_date,
        b.monthly_rent,
        b.advance_amount,
        b.status,
        b.resident_note,
        b.rejection_reason,
        b.approved_by,
        b.approved_at,
        b.payment_deadline,
        b.created_at,
        b.updated_at,

        r.name AS resident_name,
        r.email AS resident_email,
        r.phone AS resident_phone,

        u.unit_number,
        u.bedrooms,
        u.bathrooms,
        u.rent_amount AS current_unit_rent,
        u.status AS unit_status,

        a.name AS approved_by_name

     FROM bookings b

     INNER JOIN users r
        ON r.id = b.resident_id

     INNER JOIN units u
        ON u.id = b.unit_id

     LEFT JOIN users a
        ON a.id = b.approved_by";


$where = [];
$params = [];
$types = "";

if ($filter !== 'all') {
    $where[] = "b.status = ?";
    $params[] = $filter;
    $types .= "s";
}

if ($search !== "") {
    $where[] = "(
        r.name LIKE ?
        OR u.unit_number LIKE ?
        OR b.id LIKE ?
    )";

    $keyword = "%{$search}%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;

    $types .= "sss";
}

$sql = $baseSql;

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= "
 ORDER BY
    CASE b.status
        WHEN 'pending' THEN 1
        WHEN 'awaiting_advance' THEN 2
        WHEN 'confirmed' THEN 3
        WHEN 'rejected' THEN 4
        WHEN 'expired' THEN 5
        WHEN 'cancelled' THEN 6
        ELSE 7
    END,
    b.created_at DESC,
    b.id DESC";

$stmtBookings = $conn->prepare($sql);

if (!$stmtBookings) {
    die('Unable to load booking requests.');
}

if (!empty($params)) {
    $stmtBookings->bind_param($types, ...$params);
}

$stmtBookings->execute();

$bookingResult = $stmtBookings->get_result();

while ($row = $bookingResult->fetch_assoc()) {
    $bookings[] = $row;
}

$stmtBookings->close();

/* =========================================================
   DISPLAY DATA
========================================================= */

$adminName =
    $admin['name'] ?? 'Administrator';

$nameParts = preg_split(
    '/\s+/',
    trim($adminName)
);

$initials = '';

if (!empty($nameParts[0])) {
    $initials .= strtoupper(
        substr($nameParts[0], 0, 1)
    );
}

if (count($nameParts) > 1) {
    $initials .= strtoupper(
        substr(
            $nameParts[count($nameParts) - 1],
            0,
            1
        )
    );
}

if ($initials === '') {
    $initials = 'A';
}


/* =========================================================
   HELPERS
========================================================= */

function bookingStatusLabel(string $status): string
{
    switch ($status) {

        case 'pending':
            return 'Pending Review';

        case 'awaiting_advance':
            return 'Awaiting Advance';

        case 'confirmed':
            return 'Confirmed';

        case 'rejected':
            return 'Rejected';

        case 'expired':
            return 'Expired';

        case 'cancelled':
            return 'Cancelled';

        default:
            return ucfirst(
                str_replace('_', ' ', $status)
            );
    }
}


function bookingStatusClass(string $status): string
{
    switch ($status) {

        case 'pending':
            return 'status-pending';

        case 'awaiting_advance':
            return 'status-awaiting';

        case 'confirmed':
            return 'status-confirmed';

        case 'rejected':
            return 'status-rejected';

        case 'expired':
            return 'status-expired';

        case 'cancelled':
            return 'status-cancelled';

        default:
            return 'status-default';
    }
}


function formatDateValue(?string $date): string
{
    if (
        $date === null ||
        $date === ''
    ) {
        return '—';
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return '—';
    }

    return date(
        'd M Y',
        $timestamp
    );
}


function formatDateTimeValue(?string $date): string
{
    if (
        $date === null ||
        $date === ''
    ) {
        return '—';
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return '—';
    }

    return date(
        'd M Y, h:i A',
        $timestamp
    );
}


function filterLabel(string $filter): string
{
    switch ($filter) {

        case 'all':
            return 'All Requests';

        case 'pending':
            return 'Pending Review';

        case 'awaiting_advance':
            return 'Awaiting Advance';

        case 'confirmed':
            return 'Confirmed';

        case 'rejected':
            return 'Rejected';

        case 'expired':
            return 'Expired';

        case 'cancelled':
            return 'Cancelled';

        default:
            return 'All Requests';
    }
}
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
    Booking Requests - Apartment Hub
</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
    rel="stylesheet"
>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>


<style>

:root {
    --peacock: #102F30;
    --peacock-soft: #183F40;

    --sage: #627460;
    --sage-dark: #4F6150;
    --sage-light: #DDE5DC;
    --sage-soft: #EEF3ED;

    --latte: #B3A692;
    --latte-dark: #887864;
    --latte-light: #EAE4DB;
    --latte-soft: #F3EFE9;

    --white: #FFFFFF;
    --border: #DDD7CE;

    --text: #102F30;
    --text-medium: #596762;
    --text-light: #8A918C;

    --red: #A8574F;
    --red-soft: #F5E4E1;
}


/* =========================================================
   PAGE HEADER
========================================================= */

.booking-page-header {
    margin-bottom: 21px;

    display: flex;
    align-items: flex-end;
    justify-content: space-between;

    gap: 18px;
}

.booking-page-title h1 {
    margin: 0 0 6px;

    color: var(--peacock);

    font-size: 27px;
    font-weight: 800;

    letter-spacing: -0.8px;
}

.booking-page-title p {
    margin: 0;

    color: var(--sage-dark);

    font-size: 10px;
    line-height: 1.6;
}


/* =========================================================
   ALERTS
========================================================= */

.alert-custom {
    margin-bottom: 18px;

    padding: 14px 16px;

    display: flex;
    align-items: flex-start;

    gap: 10px;

    border-radius: 12px;

    font-size: 10px;
    line-height: 1.6;
}

.alert-success-custom {
    background: var(--sage-soft);

    border:
        1px solid #D4DFD2;

    color: var(--sage-dark);
}

.alert-error-custom {
    background: var(--red-soft);

    border:
        1px solid #E7CBC7;

    color: var(--red);
}


/* =========================================================
   STATS
========================================================= */

.booking-stats {
    margin-bottom: 20px;

    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 12px;
}

.stat-card {
    padding: 15px;

    display: flex;
    align-items: center;

    gap: 11px;

    
    background:linear-gradient(135deg,#183F40,#102F30);
    border:none;
    color:white;
}

    .stat-card strong{
    color:#FAF9F7;
}

.stat-card span{
    color:#C8D2CE;
}

.stat-icon{
    background:rgba(255,255,255,.08);
    color:#DDE5DC;



    border:
        1px solid var(--border);

    border-radius: 13px;

    box-shadow:
        0 8px 22px
        rgba(16, 47, 48, 0.05);
}

.stat-icon {
    width: 38px;
    height: 38px;

    min-width: 38px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background: var(--sage-soft);

    color: var(--sage-dark);

    font-size: 15px;
}

.stat-card strong {
    display: block;

    color: var(--sage-light);

    font-size: 18px;
    font-weight: 800;

    line-height: 1;
}

.stat-card span {
    margin-top: 4px;

    display: block;

    color: var(--text-light);

    font-size: 12px;
}


/* =========================================================
   FILTERS
========================================================= */

.filter-bar {
    margin-bottom: 19px;

    padding: 10px;

    display: flex;
    align-items: center;

    gap: 7px;

    overflow-x: auto;

    background:
        rgba(255, 255, 255, 0.92);

    border:
        1px solid var(--border);

    border-radius: 13px;
}

.filter-link {
    padding: 8px 11px;

    display: inline-flex;
    align-items: center;

    gap: 6px;

    border-radius: 9px;

    color: var(--text-medium);

    font-size: 12px;
    font-weight: 700;

    text-decoration: none;

    white-space: nowrap;
}

.filter-link:hover {
    background: var(--sage-soft);
    color: var(--peacock);
}

.filter-link.active {
    background: var(--peacock);
    color: #FFFFFF;
}

.filter-count {
    min-width: 18px;
    height: 18px;

    padding: 0 5px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    border-radius: 20px;

    background:
        rgba(255, 255, 255, 0.16);

    font-size: 15px;
}


/* =========================================================
   BOOKING LIST
========================================================= */

.booking-list {
    display: grid;

    gap: 15px;
}

.booking-card{
    background: linear-gradient(135deg,#183F40,#102F30);
    border:none;
    color:#FAF9F7;
    box-shadow:0 12px 30px rgba(16,47,48,.18);


    border-radius: 16px;

    box-shadow:
        0 10px 28px
        rgba(16, 47, 48, 0.06);
}


/* =========================================================
   CARD HEADER
========================================================= */

.booking-card-header {
    padding: 16px 18px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    .booking-card-header{
    background:transparent;
    border-bottom:1px solid rgba(255,255,255,.08);
}

   
}

.booking-main-info {
    display: flex;
    align-items: center;

    gap: 11px;
}

.booking-icon {
    width: 41px;
    height: 41px;

    min-width: 41px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 11px;

    background: var(--peacock);

    color: #FFFFFF;

    font-size: 15px;
}


  .booking-main-info h3{
    color:#FAF9F7;


    font-size: 14px;
    font-weight: 800;
}

.booking-main-info p{
    color:#C9D3CF;


    font-size: 12px;
}


/* =========================================================
   STATUS
========================================================= */

.status-badge {
    padding: 7px 10px;

    display: inline-flex;
    align-items: center;

    gap: 5px;

    border-radius: 20px;

    font-size: 12px;
    font-weight: 750;
}

.status-pending {
    background: var(--latte-soft);
    color: var(--latte-dark);
}

.status-awaiting {
    background: #FFF1D9;
    color: #8A6428;
}

.status-confirmed {
    background: var(--sage-soft);
    color: var(--sage-dark);
}

.status-rejected {
    background: var(--red-soft);
    color: var(--red);
}

.status-expired,
.status-cancelled,
.status-default {
    background: #EFECE8;
    color: #756D64;
}


/* =========================================================
   CARD BODY
========================================================= */

.booking-card-body {
    padding: 18px;
}

.info-grid {
    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 11px;
}

.info-box {
    padding: 12px;

    background:rgba(255,255,255,.08);
    border:1px solid rgba(255,255,255,.08);

    border-radius: 10px;
}

.info-box span {
    display: block;

    color: var(--text-light);

    font-size: 12px;
    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}

.info-box strong {
    margin-top: 4px;

    display: block;

    color: var(--peacock);

    font-size: 12px;
    font-weight: 750;

    word-break: break-word;
}


/* =========================================================
   RESIDENT PANEL
========================================================= */

.resident-panel {
    margin-top: 14px;

    padding: 14px;

    display: grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap: 12px;

    background:rgba(255,255,255,.05);
    border:1px solid rgba(255,255,255,.08);

    border:
        1px solid var(--latte-light);

    border-radius: 11px;
}

.resident-item span {
    display: block;

    color: var(--text-light);

    font-size: 7px;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}

.resident-item strong {
    margin-top: 4px;

    display: block;

    color: var(--peacock);

    font-size: 12px;
    font-weight: 700;

    word-break: break-word;
}

.resident-item span{
    color:#AAB5A5;
}

.resident-item strong{
    color:#FAF9F7;
}

.note-panel{
    background:rgba(255,255,255,.05);
    border:1px solid rgba(255,255,255,.08);
}

.note-panel strong{
    color:#DDE5DC;
}

.note-panel p{
    color:#F5F3EF;
}

.meta-panel{
    border-top:1px solid rgba(255,255,255,.08);
    color:#BFCBC6;
}

/* =========================================================
   NOTE
========================================================= */

.note-panel {
    margin-top: 14px;

    padding: 12px 14px;

    border:
        1px solid var(--border);

    border-radius: 10px;

    background: #FBFAF8;
}

.note-panel strong {
    display: block;

    margin-bottom: 4px;

    color: var(--text-medium);

    font-size: 8px;

    text-transform: uppercase;
}

.note-panel p {
    margin: 0;

    color: var(--text-medium);

    font-size: 12px;
    line-height: 1.6;
}


/* =========================================================
   ACTIONS
========================================================= */

.booking-actions {
    margin-top: 15px;

    padding-top: 15px;

    display: flex;
    align-items: center;
    justify-content: flex-end;

    gap: 8px;

    border-top:
        1px solid var(--border);
}

.action-btn {
    min-height: 38px;

    padding: 9px 13px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 6px;

    border-radius: 9px;

    font-family:
        'Inter',
        sans-serif;

    font-size: 12px;
    font-weight: 750;

    text-decoration: none;

    cursor: pointer;
}

.approve-btn {
    border: none;

    background: var(--peacock);

    color: #FFFFFF;
}

.approve-btn:hover {
    background: var(--peacock-soft);
    color: #FFFFFF;
}

.reject-btn {
    border:
        1px solid #E2C3BE;

    background: var(--red-soft);

    color: var(--red);
}

.reject-btn:hover {
    background: #EDD6D2;
    color: var(--red);
}


/* =========================================================
   META PANEL
========================================================= */

.meta-panel {
    margin-top: 14px;

    padding-top: 13px;

    display: flex;
    flex-wrap: wrap;

    gap: 15px;

    border-top:
        1px solid var(--border);

    color: var(--text-light);

    font-size: 12px;
}


/* =========================================================
   EMPTY
========================================================= */

.empty-state {
    padding: 55px 25px;

    text-align: center;

    background:
        rgba(255, 255, 255, 0.92);

    border:
        1px solid var(--border);

    border-radius: 16px;
}

.empty-icon {
    width: 62px;
    height: 62px;

    margin: 0 auto 14px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 17px;

    background: var(--sage-soft);

    color: var(--sage-dark);

    font-size: 23px;
}

.empty-state h3 {
    margin: 0 0 6px;

    color: var(--peacock);

    font-size: 16px;
    font-weight: 800;
}

.empty-state p {
    margin: 0;

    color: var(--text-light);

    font-size: 12px;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1050px) {

    .booking-stats,
    .info-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {

    .booking-card-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .resident-panel {
        grid-template-columns: 1fr;
    }

    .booking-actions {
        align-items: stretch;
        flex-direction: column;
    }

    .action-btn {
        width: 100%;
    }
}

@media (max-width: 480px) {

    .booking-stats,
    .info-grid {
        grid-template-columns: 1fr;
    }

    .booking-page-title h1 {
        font-size: 22px;
    }
}
.info-box span{
    color:#AAB5A5;
}

.info-box strong{
    color:#FAF9F7;
}

.form-control{
    background:#183F40;
    color:#fff;
    border:1px solid #2F5556;
}

.form-control::placeholder{
    color:#B8C5BF;
}

/* TOPBAR */

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.parking-topbar-left{
    display:flex;
    align-items:center;
    gap:12px;
}

.parking-page-title{
    margin:0;
    display:flex;
    align-items:center;
    gap:10px;
    color:#102F30;
    font-size:18px;
    font-weight:700;
}

.parking-page-title i{
    color:#627460;
}

.admin-info{
    display:flex;
    align-items:center;
    gap:15px;
}

.parking-admin-text{
    text-align:right;
}

.parking-admin-name{
    font-size:14px;
    font-weight:700;
    color:#102F30;
}

.parking-admin-role{
    font-size:12px;
    color:#8A918C;
}

.admin-avatar{
    width:46px;
    height:46px;
    border-radius:50%;
    background:#163435;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:700;
}

</style>

</head>


<body>


<?php require 'sidebar.php'; ?>


<div class="main-content">


    <!-- TOPBAR -->
   <div class="topbar">

    <div class="parking-topbar-left">

        <button
            type="button"
            class="mobile-menu-btn"
            onclick="toggleAdminSidebar()">

            <i class="bi bi-list"></i>

        </button>

        <h5 class="parking-page-title">

            <i class="bi bi-journal-check"></i>

            <span>Booking Management</span>

        </h5>

    </div>

    <div class="admin-info">

        <div class="parking-admin-text">

            <div class="parking-admin-name">
                <?= htmlspecialchars($adminName); ?>
            </div>

            <div class="parking-admin-role">
                Administrator
            </div>

        </div>

        <div class="admin-avatar">
            <?= htmlspecialchars($initials); ?>
        </div>

    </div>

</div>


    <!-- PAGE BODY -->
    <div class="page-body">


        <!-- SUCCESS / ERROR MESSAGES -->

        <?php if (isset($_GET['approved'])): ?>

            <div
                class="
                    alert-custom
                    alert-success-custom
                "
            >
                <i class="bi bi-check-circle-fill"></i>

                <div>
                    Booking approved successfully.
                    The unit is now reserved and the
                    24-hour advance payment period has started.
                </div>
            </div>

        <?php endif; ?>


        <?php if (isset($_GET['rejected'])): ?>

            <div
                class="
                    alert-custom
                    alert-success-custom
                "
            >
                <i class="bi bi-check-circle-fill"></i>

                <div>
                    Booking request rejected successfully.
                </div>
            </div>

        <?php endif; ?>


        <?php if (isset($_GET['error'])): ?>

            <div
                class="
                    alert-custom
                    alert-error-custom
                "
            >
                <i class="bi bi-exclamation-circle-fill"></i>

                <div>
                    The requested booking action
                    could not be completed.
                </div>
            </div>

        <?php endif; ?>


        <!-- HEADER -->
        <div class="booking-page-header">

            <div class="booking-page-title">

                <h1>
                    Booking Requests
                </h1>

                <p>
                    Review apartment requests and manage
                    approval, advance payment and confirmation status.
                </p>

            </div>

        </div>


        <!-- STATS -->
        <div class="booking-stats">


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-journal-text"></i>
                </div>

                <div>

                    <strong>
                        <?php echo $counts['all']; ?>
                    </strong>

                    <span>
                        Total Requests
                    </span>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-hourglass-split"></i>
                </div>

                <div>

                    <strong>
                        <?php echo $counts['pending']; ?>
                    </strong>

                    <span>
                        Pending Review
                    </span>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-credit-card"></i>
                </div>

                <div>

                    <strong>
                        <?php
                        echo $counts['awaiting_advance'];
                        ?>
                    </strong>

                    <span>
                        Awaiting Advance
                    </span>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-check-circle"></i>
                </div>

                <div>

                    <strong>
                        <?php echo $counts['confirmed']; ?>
                    </strong>

                    <span>
                        Confirmed
                    </span>

                </div>

            </div>


        </div>

        <!-- SEARCH BAR -->
<form method="GET" class="mb-3">

    <div class="row g-2">

        <div class="col-md-8">

            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search by Booking ID, Resident Name or Unit Number..."
                value="<?= htmlspecialchars($search) ?>"
            >

        </div>

        <div class="col-md-4 d-flex gap-2">

            <button
                type="submit"
                class="btn btn-primary"
            >
                <i class="bi bi-search"></i>
                Search
            </button>

            <a
                href="bookings.php"
                class="btn btn-outline-secondary"
            >
                <i class="bi bi-arrow-clockwise"></i>
                Clear
            </a>

            <a
                href="dashboard.php"
                class="btn btn-outline-dark"
            >
                <i class="bi bi-arrow-left"></i>
                Back
            </a>

        </div>

    </div>

</form>


        <!-- FILTER BAR -->
        <div class="filter-bar">


            <?php
            $filterItems = [
                'all' => 'All',
                'pending' => 'Pending',
                'awaiting_advance' => 'Awaiting Advance',
                'confirmed' => 'Confirmed',
                'rejected' => 'Rejected',
                'expired' => 'Expired',
                'cancelled' => 'Cancelled'
            ];
            ?>


            <?php
            foreach (
                $filterItems as
                $filterKey => $filterText
            ):
            ?>

                <a
                    href="bookings.php?status=<?php
                    echo urlencode($filterKey);
                    ?>"
                    class="filter-link <?php
                    echo
                        $filter === $filterKey
                        ? 'active'
                        : '';
                    ?>"
                >

                    <?php
                    echo htmlspecialchars(
                        $filterText
                    );
                    ?>

                    <span class="filter-count">

                        <?php
                        echo
                            $counts[$filterKey]
                            ?? 0;
                        ?>

                    </span>

                </a>

            <?php endforeach; ?>


        </div>


        <!-- BOOKING LIST -->
        <?php if (count($bookings) > 0): ?>


            <div class="booking-list">


                <?php foreach ($bookings as $booking): ?>


                    <article class="booking-card">


                        <!-- CARD HEADER -->
                        <div class="booking-card-header">


                            <div class="booking-main-info">


                                <div class="booking-icon">

                                    <i class="bi bi-building"></i>

                                </div>


                                <div>

                                    <h3>

                                        Unit
                                        <?php
                                        echo htmlspecialchars(
                                            $booking['unit_number']
                                        );
                                        ?>

                                    </h3>

                                    <p>

                                        Booking #
                                        <?php
                                        echo (int)
                                            $booking['id'];
                                        ?>

                                        · Submitted
                                        <?php
                                        echo htmlspecialchars(
                                            formatDateValue(
                                                $booking['created_at']
                                            )
                                        );
                                        ?>

                                    </p>

                                </div>


                            </div>


                            <div
                                class="status-badge <?php
                                echo htmlspecialchars(
                                    bookingStatusClass(
                                        $booking['status']
                                    )
                                );
                                ?>"
                            >

                                <?php
                                echo htmlspecialchars(
                                    bookingStatusLabel(
                                        $booking['status']
                                    )
                                );
                                ?>

                            </div>


                        </div>


                        <!-- CARD BODY -->
                        <div class="booking-card-body">


                            <!-- BOOKING DETAILS -->
                            <div class="info-grid">


                                <div class="info-box">

                                    <span>
                                        Duration
                                    </span>

                                    <strong>

                                        <?php
                                        echo (int)
                                            $booking[
                                                'duration_months'
                                            ];
                                        ?>
                                        Months

                                    </strong>

                                </div>


                                <div class="info-box">

                                    <span>
                                        Preferred Start
                                    </span>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            formatDateValue(
                                                $booking[
                                                    'preferred_start_date'
                                                ]
                                            )
                                        );
                                        ?>

                                    </strong>

                                </div>


                                <div class="info-box">

                                    <span>
                                        Monthly Rent
                                    </span>

                                    <strong>

                                        Rs.
                                        <?php
                                        echo number_format(
                                            (float)
                                            $booking['monthly_rent'],
                                            2
                                        );
                                        ?>

                                    </strong>

                                </div>


                                <div class="info-box">

                                    <span>
                                        Advance
                                    </span>

                                    <strong>

                                        Rs.
                                        <?php
                                        echo number_format(
                                            (float)
                                            $booking['advance_amount'],
                                            2
                                        );
                                        ?>

                                    </strong>

                                </div>


                            </div>


                            <!-- RESIDENT DETAILS -->
                            <div class="resident-panel">


                                <div class="resident-item">

                                    <span>
                                        Resident
                                    </span>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            $booking[
                                                'resident_name'
                                            ]
                                        );
                                        ?>

                                    </strong>

                                </div>


                                <div class="resident-item">

                                    <span>
                                        Email
                                    </span>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            $booking[
                                                'resident_email'
                                            ]
                                        );
                                        ?>

                                    </strong>

                                </div>


                                <div class="resident-item">

                                    <span>
                                        Phone
                                    </span>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            $booking[
                                                'resident_phone'
                                            ]
                                            ?? '—'
                                        );
                                        ?>

                                    </strong>

                                </div>


                            </div>


                            <!-- RESIDENT NOTE -->
                            <?php
                            if (
                                !empty(
                                    $booking['resident_note']
                                )
                            ):
                            ?>

                                <div class="note-panel">

                                    <strong>
                                        Resident Note
                                    </strong>

                                    <p>
                                        <?php
                                        echo nl2br(
                                            htmlspecialchars(
                                                $booking[
                                                    'resident_note'
                                                ]
                                            )
                                        );
                                        ?>
                                    </p>

                                </div>

                            <?php endif; ?>


                            <!-- REJECTION REASON -->
                            <?php
                            if (
                                $booking['status'] === 'rejected'
                                &&
                                !empty(
                                    $booking['rejection_reason']
                                )
                            ):
                            ?>

                                <div class="note-panel">

                                    <strong>
                                        Rejection Reason
                                    </strong>

                                    <p>
                                        <?php
                                        echo nl2br(
                                            htmlspecialchars(
                                                $booking[
                                                    'rejection_reason'
                                                ]
                                            )
                                        );
                                        ?>
                                    </p>

                                </div>

                            <?php endif; ?>


                            <!-- META -->
                            <?php
                            if (
                                $booking['status']
                                !== 'pending'
                            ):
                            ?>

                                <div class="meta-panel">


                                    <?php
                                    if (
                                        !empty(
                                            $booking['approved_at']
                                        )
                                    ):
                                    ?>

                                        <span>

                                            Approved:
                                            <?php
                                            echo htmlspecialchars(
                                                formatDateTimeValue(
                                                    $booking[
                                                        'approved_at'
                                                    ]
                                                )
                                            );
                                            ?>

                                        </span>

                                    <?php endif; ?>


                                    <?php
                                    if (
                                        !empty(
                                            $booking[
                                                'payment_deadline'
                                            ]
                                        )
                                    ):
                                    ?>

                                        <span>

                                            Payment deadline:
                                            <?php
                                            echo htmlspecialchars(
                                                formatDateTimeValue(
                                                    $booking[
                                                        'payment_deadline'
                                                    ]
                                                )
                                            );
                                            ?>

                                        </span>

                                    <?php endif; ?>


                                </div>

                            <?php endif; ?>


                            <!-- PENDING ACTIONS ONLY -->
                            <?php
                            if (
                                $booking['status']
                                === 'pending'
                            ):
                            ?>
                            

                                <div class="booking-actions">


                                    <form
                                        method="POST"
                                        action="approve_booking.php"
                                        style="margin:0;"
                                        onsubmit="
                                            return confirm(
                                                'Approve this booking request? The unit will be reserved and the resident will receive 24 hours to pay the advance.'
                                            );
                                        "
                                    >

                                        <input
                                            type="hidden"
                                            name="booking_id"
                                            value="<?php
                                            echo (int)
                                                $booking['id'];
                                            ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="
                                                action-btn
                                                approve-btn
                                            "
                                        >

                                            <i class="bi bi-check-lg"></i>

                                            Approve

                                        </button>

                                    </form>


                                    <a
                                        href="reject_booking.php?booking_id=<?php
                                        echo (int)
                                            $booking['id'];
                                        ?>"
                                        class="
                                            action-btn
                                            reject-btn
                                        "
                                    >

                                        <i class="bi bi-x-lg"></i>

                                        Reject

                                    </a>


                                </div>

                            <?php endif; ?>

                            <?php if ($booking['status'] === 'confirmed'): ?>

<div class="booking-actions">

    <a
        href="create_lease.php?booking_id=<?php echo (int)$booking['id']; ?>"
        class="action-btn approve-btn"
    >
        <i class="bi bi-file-earmark-plus"></i>
        Create Lease
    </a>

    <a
        href="print_receipt.php?booking_id=<?php echo (int)$booking['id']; ?>"
        class="action-btn reject-btn"
    >
        <i class="bi bi-printer"></i>
        Print Receipt
    </a>

</div>

<?php endif; ?>


                        </div>


                    </article>


                <?php endforeach; ?>


            </div>


        <?php else: ?>


            <div class="empty-state">


                <div class="empty-icon">
                    <i class="bi bi-inbox"></i>
                </div>


                <h3>
                    No booking requests found
                </h3>


                <p>
                    There are currently no bookings under
                    the “<?php
                    echo htmlspecialchars(
                        filterLabel($filter)
                    );
                    ?>” filter.
                </p>


            </div>


        <?php endif; ?>


    </div>


</div>


</body>

</html>