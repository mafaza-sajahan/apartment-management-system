<?php
session_start();

require '../db.php';

date_default_timezone_set('Asia/Colombo');


/* =========================================================
   AUTHENTICATION
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'resident'
) {
    header('Location: ../login.php');
    exit;
}

$resident_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET ACTIVE RESIDENT
========================================================= */

$stmtUser = $conn->prepare(
    "SELECT id, name, email
     FROM users
     WHERE id = ?
       AND role = 'resident'
       AND status = 'active'
     LIMIT 1"
);

if (!$stmtUser) {
    die('Unable to load resident account.');
}

$stmtUser->bind_param("i", $resident_id);
$stmtUser->execute();

$userResult = $stmtUser->get_result();

if ($userResult->num_rows !== 1) {

    $stmtUser->close();

    session_unset();
    session_destroy();

    header('Location: ../login.php');
    exit;
}

$resident = $userResult->fetch_assoc();

$stmtUser->close();


/* =========================================================
   GET RESIDENT BOOKINGS

   JOIN units so resident can see unit information.
========================================================= */

$bookings = [];

$stmtBookings = $conn->prepare(
    "SELECT
        b.id,
        b.unit_id,
        b.duration_months,
        b.preferred_start_date,
        b.monthly_rent,
        b.advance_amount,
        b.status,
        b.resident_note,
        b.rejection_reason,
        b.approved_at,
        b.payment_deadline,
        b.created_at,
        b.updated_at,

        u.unit_number,
        u.bedrooms,
        u.bathrooms,
        u.status AS unit_status

     FROM bookings b

     INNER JOIN units u
        ON u.id = b.unit_id

     WHERE b.resident_id = ?

     ORDER BY
        b.created_at DESC,
        b.id DESC"
);

if (!$stmtBookings) {
    die('Unable to load booking records.');
}

$stmtBookings->bind_param(
    "i",
    $resident_id
);

$stmtBookings->execute();

$bookingResult =
    $stmtBookings->get_result();

while ($row = $bookingResult->fetch_assoc()) {
    $bookings[] = $row;
}

$stmtBookings->close();


/* =========================================================
   BOOKING COUNTS
========================================================= */

$totalBookings = count($bookings);

$pendingCount = 0;
$awaitingAdvanceCount = 0;
$confirmedCount = 0;

foreach ($bookings as $booking) {

    if ($booking['status'] === 'pending') {
        $pendingCount++;
    }

    if ($booking['status'] === 'awaiting_advance') {
        $awaitingAdvanceCount++;
    }

    if ($booking['status'] === 'confirmed') {
        $confirmedCount++;
    }
}


/* =========================================================
   USER DISPLAY DATA
========================================================= */

$residentName =
    $resident['name'] ?? 'Resident';

$nameParts = preg_split(
    '/\s+/',
    trim($residentName)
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
    $initials = 'R';
}


/* =========================================================
   HELPER FUNCTIONS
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


function bookingStatusIcon(string $status): string
{
    switch ($status) {

        case 'pending':
            return 'bi-hourglass-split';

        case 'awaiting_advance':
            return 'bi-credit-card';

        case 'confirmed':
            return 'bi-check-circle';

        case 'rejected':
            return 'bi-x-circle';

        case 'expired':
            return 'bi-clock-history';

        case 'cancelled':
            return 'bi-slash-circle';

        default:
            return 'bi-info-circle';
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


function formatDisplayDate(?string $date): string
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


function formatDisplayDateTime(?string $date): string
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
    My Bookings - Apartment Hub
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
   SUCCESS MESSAGE
========================================================= */

.alert-success-custom {
    margin-bottom: 20px;

    padding: 15px 17px;

    display: flex;
    align-items: flex-start;

    gap: 11px;

    background: var(--sage-soft);

    border:
        1px solid #D5E0D3;

    border-radius: 13px;

    color: var(--sage-dark);

    font-size: 10px;
    line-height: 1.6;
}

.alert-success-custom i {
    font-size: 16px;
}


/* =========================================================
   PAGE HEADER
========================================================= */

.bookings-header {
    margin-bottom: 22px;

    display: flex;
    align-items: flex-end;
    justify-content: space-between;

    gap: 18px;
}

.bookings-title h1 {
    margin: 0 0 6px;

    color: var(--peacock);

    font-size: 27px;
    font-weight: 800;

    letter-spacing: -0.8px;
}

.bookings-title p {
    margin: 0;

    color: var(--text-light);

    font-size: 10px;
    line-height: 1.6;
}

.browse-btn {
    min-height: 40px;

    padding: 10px 14px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 7px;

    border-radius: 10px;

    background: var(--peacock);

    color: #FFFFFF;

    font-size: 10px;
    font-weight: 750;

    text-decoration: none;
}

.browse-btn:hover {
    background: var(--peacock-soft);
    color: #FFFFFF;
}


/* =========================================================
   STATS
========================================================= */

.booking-stats {
    margin-bottom: 22px;

    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 13px;
}

/* =========================================================
   STATS
========================================================= */

.booking-stats{
    margin-bottom:22px;

    display:grid;

    grid-template-columns:repeat(4,minmax(0,1fr));

    gap:14px;
}

.stat-card{

    padding:18px;

    display:flex;
    align-items:center;

    gap:14px;

    background:linear-gradient(135deg,#183F40,#102F30);

    border:none;

    border-radius:15px;

    color:#fff;

    box-shadow:0 12px 28px rgba(16,47,48,.18);

    transition:.25s;
}

.stat-card:hover{

    transform:translateY(-3px);

    box-shadow:0 18px 35px rgba(16,47,48,.25);

}

.stat-icon{

    width:44px;
    height:44px;

    min-width:44px;

    display:flex;
    align-items:center;
    justify-content:center;

    border-radius:12px;

    background:rgba(255,255,255,.10);

    color:#DDE5DC;

    font-size:17px;
}

.stat-card strong{

    display:block;

    color:#FAF9F7;

    font-size:20px;

    font-weight:800;

    line-height:1;
}

.stat-card span{

    margin-top:5px;

    display:block;

    color:#C7D2CE;

    font-size:12px;

    font-weight:500;
}

/* =========================================================
   BOOKING LIST
========================================================= */

.booking-list {
    display: grid;

    gap: 16px;
}

.booking-card {
    overflow: hidden;

    background:
        rgba(255, 255, 255, 0.94);

    border:
        1px solid var(--border);

    border-radius: 16px;

    box-shadow:
        0 10px 28px
        rgba(16, 47, 48, 0.06);
}


/* =========================================================
   BOOKING CARD HEADER
========================================================= */

.booking-card-header {
    padding: 17px 18px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    background:
        linear-gradient(
            135deg,
            #FFFFFF,
            #F7F6F3
        );

    border-bottom:
        1px solid var(--border);
}

.booking-unit {
    display: flex;
    align-items: center;

    gap: 11px;
}

.booking-unit-icon {
    width: 40px;
    height: 40px;

    min-width: 40px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 11px;

    background: var(--peacock);

    color: #FFFFFF;

    font-size: 15px;
}

.booking-unit h3 {
    margin: 0;

    color: var(--peacock);

    font-size: 14px;
    font-weight: 800;
}

.booking-unit p {
    margin: 3px 0 0;

    color: var(--text-light);

    font-size: 8px;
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

    font-size: 8px;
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

.status-expired {
    background: #EFECE8;
    color: #756D64;
}

.status-cancelled {
    background: #F0EEEE;
    color: #756D70;
}

.status-default {
    background: #EFEFEF;
    color: #666666;
}


/* =========================================================
   BOOKING BODY
========================================================= */

.booking-card-body {
    padding: 18px;
}

.booking-details-grid {
    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 12px;
}

.detail-box {
    padding: 12px;

    background: var(--sage-soft);

    border-radius: 10px;
}

.detail-box span {
    display: block;

    color: var(--text-light);

    font-size: 7px;
    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}

.detail-box strong {
    margin-top: 4px;

    display: block;

    color: var(--peacock);

    font-size: 10px;
    font-weight: 750;

    word-break: break-word;
}


/* =========================================================
   DEADLINE PANEL
========================================================= */

.deadline-panel {
    margin-top: 15px;

    padding: 14px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    background: #FFF5E6;

    border:
        1px solid #EAD8B9;

    border-radius: 11px;
}

.deadline-info {
    display: flex;
    align-items: flex-start;

    gap: 9px;
}

.deadline-info i {
    color: #8A6428;

    font-size: 16px;
}

.deadline-info strong {
    display: block;

    color: #6E5227;

    font-size: 10px;
}

.deadline-info span {
    margin-top: 3px;

    display: block;

    color: #92764A;

    font-size: 8px;
}

.pay-btn {
    min-height: 37px;

    padding: 9px 12px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 6px;

    border-radius: 9px;

    background: var(--peacock);

    color: #FFFFFF;

    font-size: 9px;
    font-weight: 750;

    text-decoration: none;

    white-space: nowrap;
}

.pay-btn:hover {
    background: var(--peacock-soft);
    color: #FFFFFF;
}


/* =========================================================
   REJECTION
========================================================= */

.rejection-panel {
    margin-top: 15px;

    padding: 13px 14px;

    background: var(--red-soft);

    border:
        1px solid #E8CBC7;

    border-radius: 10px;
}

.rejection-panel strong {
    display: block;

    margin-bottom: 4px;

    color: var(--red);

    font-size: 9px;
}

.rejection-panel p {
    margin: 0;

    color: #815B57;

    font-size: 9px;
    line-height: 1.6;
}


/* =========================================================
   NOTE
========================================================= */

.note-panel {
    margin-top: 15px;

    padding-top: 14px;

    border-top:
        1px solid var(--border);
}

.note-panel strong {
    display: block;

    margin-bottom: 4px;

    color: var(--text-medium);

    font-size: 8px;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}

.note-panel p {
    margin: 0;

    color: var(--text-light);

    font-size: 9px;
    line-height: 1.6;

    white-space: pre-wrap;
}


/* =========================================================
   EMPTY STATE
========================================================= */

.empty-bookings {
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

    margin: 0 auto 15px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 17px;

    background: var(--sage-soft);

    color: var(--sage-dark);

    font-size: 23px;
}

.empty-bookings h3 {
    margin: 0 0 6px;

    color: var(--peacock);

    font-size: 16px;
    font-weight: 800;
}

.empty-bookings p {
    margin: 0 auto 15px;

    max-width: 420px;

    color: var(--text-light);

    font-size: 9px;
    line-height: 1.7;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1000px) {

    .booking-stats {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .booking-details-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 620px) {

    .bookings-header {
        align-items: stretch;
        flex-direction: column;
    }

    .browse-btn {
        align-self: flex-start;
    }

    .booking-card-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .deadline-panel {
        align-items: stretch;
        flex-direction: column;
    }

    .pay-btn {
        width: 100%;
    }
}

@media (max-width: 460px) {

    .booking-stats,
    .booking-details-grid {
        grid-template-columns: 1fr;
    }

    .bookings-title h1 {
        font-size: 22px;
    }
}

</style>

</head>


<body>


<?php require 'sidebar.php'; ?>


<div class="main-content">


    <!-- TOPBAR -->
    <div class="topbar">

        <h5>
            My Bookings
        </h5>


        <div class="user-info">


            <div class="user-details">

                <div class="user-name">

                    <?php
                    echo htmlspecialchars(
                        $residentName
                    );
                    ?>

                </div>

                <div class="user-role">
                    Resident
                </div>

            </div>


            <div class="user-avatar">

                <?php
                echo htmlspecialchars(
                    $initials
                );
                ?>

            </div>


        </div>

    </div>


    <!-- PAGE BODY -->
    <div class="page-body">


        <!-- SUCCESS MESSAGE -->
        <?php if (isset($_GET['submitted'])): ?>

            <div class="alert-success-custom">

                <i class="bi bi-check-circle-fill"></i>

                <div>

                    <strong>
                        Booking request submitted successfully.
                    </strong>

                    Your request is now waiting for
                    administrator review.

                </div>

            </div>

        <?php endif; ?>


        <!-- PAGE HEADER -->
        <div class="bookings-header">


            <div class="bookings-title">

                <h1>
                    My Bookings
                </h1>

                <p>
                    Track your apartment requests,
                    approvals, advance payment deadlines
                    and confirmed bookings.
                </p>

            </div>


            <a
                href="units.php"
                class="browse-btn"
            >

                <i class="bi bi-buildings"></i>

                Browse Units

            </a>


        </div>


        <!-- STATS -->
        <div class="booking-stats">


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-journal-text"></i>
                </div>

                <div>

                    <strong>
                        <?php echo $totalBookings; ?>
                    </strong>

                    <span>
                        Total Bookings
                    </span>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-hourglass-split"></i>
                </div>

                <div>

                    <strong>
                        <?php echo $pendingCount; ?>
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
                        <?php echo $awaitingAdvanceCount; ?>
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
                        <?php echo $confirmedCount; ?>
                    </strong>

                    <span>
                        Confirmed
                    </span>

                </div>

            </div>


        </div>


        <!-- BOOKINGS -->
        <?php if ($totalBookings > 0): ?>


            <div class="booking-list">


                <?php foreach ($bookings as $booking): ?>


                    <article class="booking-card">


                        <!-- HEADER -->
                        <div class="booking-card-header">


                            <div class="booking-unit">


                                <div class="booking-unit-icon">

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
                                        echo (int) $booking['id'];
                                        ?>

                                        · Requested
                                        <?php
                                        echo htmlspecialchars(
                                            formatDisplayDate(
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

                                <i class="bi <?php
                                echo htmlspecialchars(
                                    bookingStatusIcon(
                                        $booking['status']
                                    )
                                );
                                ?>"></i>

                                <?php
                                echo htmlspecialchars(
                                    bookingStatusLabel(
                                        $booking['status']
                                    )
                                );
                                ?>

                            </div>


                        </div>


                        <!-- BODY -->
                        <div class="booking-card-body">


                            <div class="booking-details-grid">


                                <div class="detail-box">

                                    <span>
                                        Stay Duration
                                    </span>

                                    <strong>

                                        <?php
                                        echo (int)
                                            $booking['duration_months'];
                                        ?>
                                        Months

                                    </strong>

                                </div>


                                <div class="detail-box">

                                    <span>
                                        Preferred Start
                                    </span>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            formatDisplayDate(
                                                $booking[
                                                    'preferred_start_date'
                                                ]
                                            )
                                        );
                                        ?>

                                    </strong>

                                </div>


                                <div class="detail-box">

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


                                <div class="detail-box">

                                    <span>
                                        Required Advance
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


                            <!-- AWAITING ADVANCE -->
                            <?php
                            if (
                                $booking['status']
                                === 'awaiting_advance'
                            ):
                            ?>

                                <div class="deadline-panel">


                                    <div class="deadline-info">

                                        <i class="bi bi-clock-fill"></i>

                                        <div>

                                            <strong>
                                                Advance payment required
                                            </strong>

                                            <span>

                                                Pay before:
                                                <?php
                                                echo htmlspecialchars(
                                                    formatDisplayDateTime(
                                                        $booking[
                                                            'payment_deadline'
                                                        ]
                                                    )
                                                );
                                                ?>

                                            </span>

                                        </div>

                                    </div>


                                    <a
                                        href="pay_advance.php?
                                        booking_id=<?php
                                        echo (int) $booking['id'];
                                        ?>"
                                        class="pay-btn"
                                    >

                                        Pay Advance

                                        <i class="bi bi-arrow-right"></i>

                                    </a>


                                </div>

                            <?php endif; ?>


                            <!-- REJECTION -->
                            <?php
                            if (
                                $booking['status'] === 'rejected'
                                &&
                                !empty(
                                    $booking['rejection_reason']
                                )
                            ):
                            ?>

                                <div class="rejection-panel">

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
                                        Your Note
                                    </strong>

                                    <p><?php
                                    echo htmlspecialchars(
                                        $booking['resident_note']
                                    );
                                    ?></p>

                                </div>

                            <?php endif; ?>


                        </div>


                    </article>


                <?php endforeach; ?>


            </div>


        <?php else: ?>


            <div class="empty-bookings">


                <div class="empty-icon">

                    <i class="bi bi-calendar2-plus"></i>

                </div>


                <h3>
                    No bookings yet
                </h3>


                <p>
                    Browse available apartment units and
                    submit your first booking request.
                </p>


                <a
                    href="units.php"
                    class="browse-btn"
                >

                    Browse Available Units

                    <i class="bi bi-arrow-right"></i>

                </a>


            </div>


        <?php endif; ?>


    </div>


</div>


</body>

</html>