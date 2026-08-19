<?php
session_start();

require '../db.php';

/* =========================================================
   TIMEZONE
========================================================= */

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
   VALIDATE UNIT ID
========================================================= */

$unit_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$unit_id || $unit_id < 1) {
    header('Location: units.php');
    exit;
}


/* =========================================================
   GET RESIDENT
========================================================= */

$stmtUser = $conn->prepare(
    "SELECT
        id,
        name,
        email,
        phone
     FROM users
     WHERE id = ?
       AND role = 'resident'
       AND status = 'active'
     LIMIT 1"
);

if (!$stmtUser) {
    die('Unable to load resident account.');
}

$stmtUser->bind_param(
    "i",
    $resident_id
);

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
   GET AVAILABLE UNIT

   IMPORTANT:
   Resident cannot open reserved, occupied
   or maintenance units through URL manipulation.
========================================================= */

$stmtUnit = $conn->prepare(
    "SELECT
        id,
        unit_number,
        bedrooms,
        bathrooms,
        rent_amount,
        status
     FROM units
     WHERE id = ?
       AND status = 'available'
     LIMIT 1"
);

if (!$stmtUnit) {
    die('Unable to load unit details.');
}

$stmtUnit->bind_param(
    "i",
    $unit_id
);

$stmtUnit->execute();

$unitResult = $stmtUnit->get_result();

if ($unitResult->num_rows !== 1) {

    $stmtUnit->close();

    header('Location: units.php?unavailable=1');
    exit;
}

$unit = $unitResult->fetch_assoc();

$stmtUnit->close();


/* =========================================================
   CALCULATIONS
========================================================= */

$monthlyRent =
    (float) $unit['rent_amount'];

$advanceAmount =
    $monthlyRent * 0.50;


/* =========================================================
   CHECK RESIDENT'S OPEN BOOKING

   Prevents confusing duplicate active requests.
========================================================= */

$hasOpenBooking = false;

$stmtBooking = $conn->prepare(
    "SELECT id
     FROM bookings
     WHERE resident_id = ?
       AND status IN (
           'pending',
           'awaiting_advance',
           'confirmed'
       )
     LIMIT 1"
);

if (!$stmtBooking) {
    die('Unable to verify booking eligibility.');
}

$stmtBooking->bind_param(
    "i",
    $resident_id
);

$stmtBooking->execute();

$stmtBooking->store_result();

$hasOpenBooking =
    $stmtBooking->num_rows > 0;

$stmtBooking->close();


/* =========================================================
   PAGE DATA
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
        substr(
            $nameParts[0],
            0,
            1
        )
    );
}

if (count($nameParts) > 1) {
    $initials .= strtoupper(
        substr(
            $nameParts[
                count($nameParts) - 1
            ],
            0,
            1
        )
    );
}

if ($initials === '') {
    $initials = 'R';
}

$today =
    date('Y-m-d');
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
    Unit Details - Apartment Hub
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

/* =========================================================
   PAGE VARIABLES
========================================================= */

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

    --snow: #FAF9F7;
    --white: #FFFFFF;

    --border: #DDD7CE;

    --text: #102F30;
    --text-medium: #596762;
    --text-light: #8A918C;

    --danger: #A8574F;
    --danger-soft: #F5E4E1;
}


/* =========================================================
   BACK LINK
========================================================= */

.back-link {
    margin-bottom: 18px;

    display: inline-flex;
    align-items: center;

    gap: 7px;

    color: var(--text-medium);

    font-size: 10px;
    font-weight: 650;

    text-decoration: none;
}

.back-link:hover {
    color: var(--peacock);
}


/* =========================================================
   PAGE GRID
========================================================= */

.details-layout {
    display: grid;

    grid-template-columns:
        minmax(0, 1.08fr)
        minmax(330px, 0.72fr);

    gap: 20px;

    align-items: start;
}


/* =========================================================
   UNIT DETAILS CARD
========================================================= */

.unit-details-card {
    overflow: hidden;

    background:
        rgba(255, 255, 255, 0.94);

    border:
        1px solid var(--border);

    border-radius: 18px;

    box-shadow:
        0 12px 32px
        rgba(16, 47, 48, 0.07);
}


/* =========================================================
   UNIT HERO
========================================================= */

.unit-hero {
    position: relative;

    min-height: 220px;

    padding: 28px;

    display: flex;
    align-items: flex-end;
    justify-content: space-between;

    gap: 20px;

    overflow: hidden;

    background:
        linear-gradient(
            145deg,
            var(--peacock) 0%,
            var(--peacock-soft) 62%,
            #274746 100%
        );
}

.unit-hero::before {
    content: '';

    position: absolute;

    width: 250px;
    height: 250px;

    right: -80px;
    top: -100px;

    border-radius: 50%;

    background:
        rgba(179, 166, 146, 0.14);
}

.unit-hero::after {
    content: '';

    position: absolute;

    width: 160px;
    height: 160px;

    left: -65px;
    bottom: -80px;

    border-radius: 50%;

    background:
        rgba(221, 229, 220, 0.08);
}

.hero-content {
    position: relative;
    z-index: 2;
}

.hero-kicker {
    margin-bottom: 8px;

    color:
        rgba(255, 255, 255, 0.50);

    font-size: 9px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 1.2px;
}

.hero-unit-number {
    color: #FFFFFF;

    font-size: 42px;
    font-weight: 800;

    letter-spacing: -1.5px;

    line-height: 1;
}

.hero-subtitle {
    margin-top: 8px;

    color:
        rgba(255, 255, 255, 0.55);

    font-size: 10px;
}

.hero-badge {
    position: relative;
    z-index: 2;

    padding: 8px 12px;

    display: inline-flex;
    align-items: center;

    gap: 6px;

    border-radius: 22px;

    background:
        rgba(221, 229, 220, 0.14);

    border:
        1px solid
        rgba(221, 229, 220, 0.14);

    color: #DDE5DC;

    font-size: 9px;
    font-weight: 750;
}

.hero-badge-dot {
    width: 6px;
    height: 6px;

    border-radius: 50%;

    background: #C7D2C4;
}


/* =========================================================
   UNIT BODY
========================================================= */

.unit-details-body {
    padding: 22px;
}

.section-heading {
    margin-bottom: 14px;

    color: var(--peacock);

    font-size: 13px;
    font-weight: 800;
}

.features-grid {
    margin-bottom: 22px;

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 12px;
}

.feature-item {
    padding: 14px;

    display: flex;
    align-items: center;

    gap: 11px;

    background: var(--sage-soft);

    border:
        1px solid #DCE4DA;

    border-radius: 12px;
}

.feature-icon {
    width: 37px;
    height: 37px;

    min-width: 37px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--sage-dark);

    font-size: 15px;
}

.feature-text span {
    display: block;

    color: var(--text-light);

    font-size: 8px;

    text-transform: uppercase;

    letter-spacing: 0.6px;
}

.feature-text strong {
    margin-top: 3px;

    display: block;

    color: var(--peacock);

    font-size: 13px;
    font-weight: 750;
}


/* =========================================================
   PRICE PANEL
========================================================= */

.price-panel {
    padding: 17px;

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 12px;

    background: var(--latte-soft);

    border:
        1px solid var(--latte-light);

    border-radius: 13px;
}

.price-item span {
    display: block;

    color: var(--text-light);

    font-size: 8px;

    text-transform: uppercase;

    letter-spacing: 0.6px;
}

.price-item strong {
    margin-top: 4px;

    display: block;

    color: var(--peacock);

    font-size: 16px;
    font-weight: 800;
}

.price-item small {
    color: var(--text-light);

    font-size: 8px;
}


/* =========================================================
   BOOKING CARD
========================================================= */

.booking-card {
    padding: 22px;

    background:
        rgba(255, 255, 255, 0.94);

    border:
        1px solid var(--border);

    border-radius: 18px;

    box-shadow:
        0 12px 32px
        rgba(16, 47, 48, 0.07);
}

.booking-card-header {
    margin-bottom: 19px;
}

.booking-card-header h2 {
    margin: 0 0 5px;

    color: var(--peacock);

    font-size: 18px;
    font-weight: 800;

    letter-spacing: -0.4px;
}

.booking-card-header p {
    margin: 0;

    color: var(--text-light);

    font-size: 10px;
    line-height: 1.6;
}


/* =========================================================
   FORM
========================================================= */

.form-group {
    margin-bottom: 15px;
}

.form-label-custom {
    margin-bottom: 6px;

    display: block;

    color: var(--text-medium);

    font-size: 9px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.7px;
}

.form-control-custom,
.form-select-custom {
    width: 100%;
    min-height: 44px;

    padding: 10px 12px;

    border:
        1px solid var(--border);

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--peacock);

    font-family:
        'Inter',
        sans-serif;

    font-size: 11px;

    outline: none;

    transition:
        border-color 0.2s ease,
        box-shadow 0.2s ease;
}

.form-control-custom:focus,
.form-select-custom:focus {
    border-color: var(--sage);

    box-shadow:
        0 0 0 3px
        rgba(98, 116, 96, 0.12);
}

textarea.form-control-custom {
    min-height: 88px;

    resize: vertical;
}


/* =========================================================
   BOOKING SUMMARY
========================================================= */

.booking-summary {
    margin-bottom: 16px;

    padding: 14px;

    background: var(--sage-soft);

    border:
        1px solid #D8E1D6;

    border-radius: 11px;
}

.summary-row {
    padding: 5px 0;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 12px;

    font-size: 9px;
}

.summary-row span {
    color: var(--text-light);
}

.summary-row strong {
    color: var(--peacock);

    font-weight: 750;

    text-align: right;
}


/* =========================================================
   SUBMIT BUTTON
========================================================= */

.submit-booking-btn {
    width: 100%;
    min-height: 45px;

    display: flex;
    align-items: center;
    justify-content: center;

    gap: 8px;

    border: none;

    border-radius: 11px;

    background:
        linear-gradient(
            135deg,
            var(--peacock),
            var(--peacock-soft)
        );

    color: #FFFFFF;

    font-family:
        'Inter',
        sans-serif;

    font-size: 11px;
    font-weight: 750;

    cursor: pointer;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease;
}

.submit-booking-btn:hover {
    transform:
        translateY(-1px);

    box-shadow:
        0 9px 20px
        rgba(16, 47, 48, 0.17);
}


/* =========================================================
   OPEN BOOKING WARNING
========================================================= */

.booking-warning {
    padding: 16px;

    display: flex;
    align-items: flex-start;

    gap: 10px;

    background: var(--latte-soft);

    border:
        1px solid var(--latte-light);

    border-radius: 12px;

    color: var(--text-medium);

    font-size: 10px;
    line-height: 1.6;
}

.booking-warning i {
    margin-top: 1px;

    color: var(--latte-dark);

    font-size: 15px;
}

.booking-warning strong {
    color: var(--peacock);
}

.warning-link {
    margin-top: 11px;

    display: inline-flex;
    align-items: center;

    gap: 6px;

    color: var(--sage-dark);

    font-size: 10px;
    font-weight: 750;

    text-decoration: none;
}

.warning-link:hover {
    color: var(--peacock);
}


/* =========================================================
   PROCESS NOTE
========================================================= */

.process-note {
    margin-top: 15px;

    padding-top: 14px;

    border-top:
        1px solid var(--border);

    color: var(--text-light);

    font-size: 9px;
    line-height: 1.6;
}

.process-note strong {
    color: var(--text-medium);
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1050px) {

    .details-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 560px) {

    .unit-hero {
        min-height: 180px;

        padding: 22px;
    }

    .hero-unit-number {
        font-size: 34px;
    }

    .features-grid,
    .price-panel {
        grid-template-columns: 1fr;
    }

    .unit-details-body,
    .booking-card {
        padding: 17px;
    }
}

</style>

</head>


<body>


<!-- =========================================================
     SIDEBAR
========================================================= -->

<?php require 'sidebar.php'; ?>


<!-- =========================================================
     MAIN CONTENT
========================================================= -->

<div class="main-content">


    <!-- TOPBAR -->
    <div class="topbar">


        <h5>
            Unit Details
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


    <!-- =====================================================
         PAGE BODY
    ====================================================== -->

    <div class="page-body">


        <a
            href="units.php"
            class="back-link"
        >
            <i class="bi bi-arrow-left"></i>

            Back to available units
        </a>


        <div class="details-layout">


            <!-- =============================================
                 LEFT - UNIT DETAILS
            ============================================== -->

            <section class="unit-details-card">


                <!-- HERO -->
                <div class="unit-hero">


                    <div class="hero-content">


                        <div class="hero-kicker">
                            Apartment Unit
                        </div>


                        <div class="hero-unit-number">

                            <?php
                            echo htmlspecialchars(
                                $unit['unit_number']
                            );
                            ?>

                        </div>


                        <div class="hero-subtitle">
                            Available for booking request
                        </div>


                    </div>


                    <div class="hero-badge">

                        <span class="hero-badge-dot"></span>

                        Available

                    </div>


                </div>


                <!-- BODY -->
                <div class="unit-details-body">


                    <div class="section-heading">
                        Unit Overview
                    </div>


                    <!-- FEATURES -->
                    <div class="features-grid">


                        <div class="feature-item">

                            <div class="feature-icon">
                                <i class="bi bi-door-closed"></i>
                            </div>

                            <div class="feature-text">

                                <span>
                                    Bedrooms
                                </span>

                                <strong>
                                    <?php
                                    echo (int)
                                        $unit['bedrooms'];
                                    ?>
                                </strong>

                            </div>

                        </div>


                        <div class="feature-item">

                            <div class="feature-icon">
                                <i class="bi bi-droplet"></i>
                            </div>

                            <div class="feature-text">

                                <span>
                                    Bathrooms
                                </span>

                                <strong>
                                    <?php
                                    echo (int)
                                        $unit['bathrooms'];
                                    ?>
                                </strong>

                            </div>

                        </div>


                    </div>


                    <!-- PRICE -->
                    <div class="price-panel">


                        <div class="price-item">

                            <span>
                                Monthly Rent
                            </span>

                            <strong>

                                Rs.
                                <?php
                                echo number_format(
                                    $monthlyRent,
                                    2
                                );
                                ?>

                            </strong>

                            <small>
                                per month
                            </small>

                        </div>


                        <div class="price-item">

                            <span>
                                Required Advance
                            </span>

                            <strong>

                                Rs.
                                <?php
                                echo number_format(
                                    $advanceAmount,
                                    2
                                );
                                ?>

                            </strong>

                            <small>
                                50% of one month rent
                            </small>

                        </div>


                    </div>


                </div>


            </section>


            <!-- =============================================
                 RIGHT - BOOKING REQUEST
            ============================================== -->

            <aside class="booking-card">


                <div class="booking-card-header">

                    <h2>
                        Request this unit
                    </h2>

                    <p>
                        Choose your preferred stay duration
                        and expected starting date.
                    </p>

                </div>


                <?php if ($hasOpenBooking): ?>


                    <!-- OPEN BOOKING WARNING -->
                    <div class="booking-warning">

                        <i class="bi bi-info-circle-fill"></i>

                        <div>

                            <strong>
                                You already have an active booking process.
                            </strong>

                            <div>
                                Complete, cancel or wait for the current
                                booking process before requesting another unit.
                            </div>

                            <a
                                href="bookings.php"
                                class="warning-link"
                            >
                                View My Bookings

                                <i class="bi bi-arrow-right"></i>
                            </a>

                        </div>

                    </div>


                <?php else: ?>


                    <!-- BOOKING FORM -->
                    <form
                        method="POST"
                        action="submit_booking.php"
                    >


                        <!-- UNIT ID -->
                        <input
                            type="hidden"
                            name="unit_id"
                            value="<?php
                            echo (int) $unit['id'];
                            ?>"
                        >


                        <!-- DURATION -->
                        <div class="form-group">

                            <label
                                for="duration_months"
                                class="form-label-custom"
                            >
                                Stay Duration
                            </label>

                            <select
                                id="duration_months"
                                name="duration_months"
                                class="form-select-custom"
                                required
                            >

                                <option value="">
                                    Select duration
                                </option>

                                <option value="3">
                                    3 Months
                                </option>

                                <option value="6">
                                    6 Months
                                </option>

                            </select>

                        </div>


                        <!-- START DATE -->
                        <div class="form-group">

                            <label
                                for="preferred_start_date"
                                class="form-label-custom"
                            >
                                Preferred Start Date
                            </label>

                            <input
                                type="date"
                                id="preferred_start_date"
                                name="preferred_start_date"
                                class="form-control-custom"
                                min="<?php
                                echo htmlspecialchars(
                                    $today
                                );
                                ?>"
                                required
                            >

                        </div>


                        <!-- NOTE -->
                        <div class="form-group">

                            <label
                                for="resident_note"
                                class="form-label-custom"
                            >
                                Note
                                <span
                                    style="
                                        text-transform:none;
                                        font-weight:500;
                                    "
                                >
                                    (Optional)
                                </span>
                            </label>

                            <textarea
                                id="resident_note"
                                name="resident_note"
                                class="form-control-custom"
                                maxlength="500"
                                placeholder="Add any useful information for the administrator..."
                            ></textarea>

                        </div>


                        <!-- SUMMARY -->
                        <div class="booking-summary">


                            <div class="summary-row">

                                <span>
                                    Unit
                                </span>

                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $unit['unit_number']
                                    );
                                    ?>
                                </strong>

                            </div>


                            <div class="summary-row">

                                <span>
                                    Monthly Rent
                                </span>

                                <strong>

                                    Rs.
                                    <?php
                                    echo number_format(
                                        $monthlyRent,
                                        2
                                    );
                                    ?>

                                </strong>

                            </div>


                            <div class="summary-row">

                                <span>
                                    Advance after approval
                                </span>

                                <strong>

                                    Rs.
                                    <?php
                                    echo number_format(
                                        $advanceAmount,
                                        2
                                    );
                                    ?>

                                </strong>

                            </div>


                        </div>


                        <!-- SUBMIT -->
                        <button
                            type="submit"
                            class="submit-booking-btn"
                        >

                            Submit Booking Request

                            <i class="bi bi-arrow-right"></i>

                        </button>


                    </form>


                    <!-- PROCESS NOTE -->
                    <div class="process-note">

                        <strong>
                            What happens next?
                        </strong>

                        Your request will first be reviewed by the
                        administrator. If approved, the unit becomes
                        reserved and you receive a 24-hour window to
                        complete the 50% advance payment online.

                    </div>


                <?php endif; ?>


            </aside>


        </div>


    </div>


</div>


</body>

</html>