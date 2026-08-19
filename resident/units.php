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
   GET RESIDENT DETAILS
========================================================= */

$resident = null;

$stmtUser = $conn->prepare(
    "SELECT id, name, email, phone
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
   GET AVAILABLE UNITS
========================================================= */

$availableUnits = [];

$stmtUnits = $conn->prepare(
    "SELECT
        id,
        unit_number,
        bedrooms,
        bathrooms,
        rent_amount,
        status
     FROM units
     WHERE status = 'available'
     ORDER BY
        CAST(unit_number AS UNSIGNED) ASC,
        unit_number ASC"
);

if (!$stmtUnits) {
    die('Unable to load available units.');
}

$stmtUnits->execute();

$unitResult = $stmtUnits->get_result();

while ($row = $unitResult->fetch_assoc()) {
    $availableUnits[] = $row;
}

$stmtUnits->close();


/* =========================================================
   PAGE DATA
========================================================= */

$availableCount = count($availableUnits);

$residentName = $resident['name'] ?? 'Resident';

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
    Browse Units - Apartment Hub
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
}


/* =========================================================
   PAGE HEADER
========================================================= */

.units-page-header {
    margin-bottom: 24px;

    display: flex;
    align-items: flex-end;
    justify-content: space-between;

    gap: 20px;
}

.units-page-title {
    min-width: 0;
}

.units-kicker {
    margin-bottom: 7px;

    display: inline-flex;
    align-items: center;

    gap: 7px;

    color: var(--sage-dark);

    font-size: 10px;
    font-weight: 800;

    text-transform: uppercase;

    letter-spacing: 1px;
}

.units-page-title h1 {
    margin: 0 0 6px;

    color: var(--peacock);

    font-size: 27px;
    font-weight: 800;

    letter-spacing: -0.8px;
}

.units-page-title p {
    margin: 0;

    color: var(--text-light);

    font-size: 11px;
    line-height: 1.6;
}


/* =========================================================
   AVAILABLE COUNT
========================================================= */

.available-summary {
    min-width: 170px;

    padding: 13px 15px;

    display: flex;
    align-items: center;

    gap: 11px;

    background:
        rgba(255, 255, 255, 0.88);

    border:
        1px solid var(--border);

    border-radius: 14px;

    box-shadow:
        0 8px 22px
        rgba(16, 47, 48, 0.05);
}

.available-summary-icon {
    width: 39px;
    height: 39px;

    min-width: 39px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 11px;

    background: var(--sage-soft);

    color: var(--sage-dark);

    font-size: 16px;
}

.available-summary strong {
    display: block;

    color: var(--peacock);

    font-size: 18px;
    font-weight: 800;

    line-height: 1;
}

.available-summary span {
    margin-top: 4px;

    display: block;

    color: var(--text-light);

    font-size: 9px;
}


/* =========================================================
   INFORMATION BANNER
========================================================= */

.booking-info {
    margin-bottom: 24px;

    padding: 16px 18px;

    display: flex;
    align-items: flex-start;

    gap: 12px;

    background:
        linear-gradient(
            135deg,
            var(--peacock),
            var(--peacock-soft)
        );

    border-radius: 15px;

    color: #FFFFFF;

    box-shadow:
        0 12px 28px
        rgba(16, 47, 48, 0.12);
}

.booking-info-icon {
    width: 37px;
    height: 37px;

    min-width: 37px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background:
        rgba(255, 255, 255, 0.11);

    color: #DDE5DC;

    font-size: 15px;
}

.booking-info strong {
    margin-bottom: 4px;

    display: block;

    font-size: 11px;
    font-weight: 750;
}

.booking-info p {
    margin: 0;

    color:
        rgba(255, 255, 255, 0.62);

    font-size: 10px;
    line-height: 1.6;
}


/* =========================================================
   UNITS GRID
========================================================= */

.units-grid {
    display: grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap: 18px;
}


/* =========================================================
   UNIT CARD
========================================================= */

.unit-card {
    position: relative;

    min-width: 0;

    overflow: hidden;

    background:
        rgba(255, 255, 255, 0.92);

    border:
        1px solid var(--border);

    border-radius: 17px;

    box-shadow:
        0 10px 28px
        rgba(16, 47, 48, 0.06);

    transition:
        transform 0.22s ease,
        box-shadow 0.22s ease,
        border-color 0.22s ease;
}

.unit-card:hover {
    transform:
        translateY(-4px);

    border-color:
        #C8D2C6;

    box-shadow:
        0 16px 36px
        rgba(16, 47, 48, 0.10);
}


/* =========================================================
   CARD TOP
========================================================= */

.unit-card-top {
    position: relative;

    min-height: 125px;

    padding: 20px;

    display: flex;
    align-items: flex-end;
    justify-content: space-between;

    gap: 15px;

    overflow: hidden;

    background:
        linear-gradient(
            145deg,
            #102F30 0%,
            #183F40 100%
        );
}

.unit-card-top::before {
    content: '';

    position: absolute;

    width: 130px;
    height: 130px;

    right: -48px;
    top: -50px;

    border-radius: 50%;

    background:
        rgba(179, 166, 146, 0.13);
}

.unit-card-top::after {
    content: '';

    position: absolute;

    width: 80px;
    height: 80px;

    left: -30px;
    bottom: -38px;

    border-radius: 50%;

    background:
        rgba(221, 229, 220, 0.08);
}

.unit-number-wrap {
    position: relative;
    z-index: 2;
}

.unit-label {
    margin-bottom: 5px;

    color:
        rgba(255, 255, 255, 0.48);

    font-size: 9px;
    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: 0.9px;
}

.unit-number {
    color: #FFFFFF;

    font-size: 29px;
    font-weight: 800;

    letter-spacing: -1px;

    line-height: 1;
}

.available-badge {
    position: relative;
    z-index: 2;

    padding: 7px 10px;

    display: inline-flex;
    align-items: center;

    gap: 5px;

    border-radius: 20px;

    background:
        rgba(221, 229, 220, 0.14);

    border:
        1px solid
        rgba(221, 229, 220, 0.14);

    color: #DDE5DC;

    font-size: 9px;
    font-weight: 750;
}

.available-dot {
    width: 6px;
    height: 6px;

    border-radius: 50%;

    background: #C7D2C4;
}


/* =========================================================
   CARD BODY
========================================================= */

.unit-card-body {
    padding: 18px;
}

.unit-features {
    margin-bottom: 18px;

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 10px;
}

.feature-box {
    padding: 11px;

    display: flex;
    align-items: center;

    gap: 8px;

    background: var(--sage-soft);

    border-radius: 10px;
}

.feature-icon {
    width: 29px;
    height: 29px;

    min-width: 29px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 8px;

    background: #FFFFFF;

    color: var(--sage-dark);

    font-size: 12px;
}

.feature-text span {
    display: block;

    color: var(--text-light);

    font-size: 8px;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}

.feature-text strong {
    margin-top: 2px;

    display: block;

    color: var(--peacock);

    font-size: 11px;
    font-weight: 750;
}


/* =========================================================
   RENT
========================================================= */

.unit-rent {
    margin-bottom: 16px;

    padding-top: 15px;

    display: flex;
    align-items: flex-end;
    justify-content: space-between;

    gap: 10px;

    border-top:
        1px solid var(--border);
}

.rent-label {
    color: var(--text-light);

    font-size: 9px;
}

.rent-amount {
    margin-top: 3px;

    color: var(--peacock);

    font-size: 18px;
    font-weight: 800;

    letter-spacing: -0.4px;
}

.rent-amount small {
    color: var(--text-light);

    font-size: 9px;
    font-weight: 500;
}

.advance-preview {
    text-align: right;
}

.advance-preview span {
    display: block;

    color: var(--text-light);

    font-size: 8px;
}

.advance-preview strong {
    margin-top: 2px;

    display: block;

    color: var(--latte-dark);

    font-size: 10px;
    font-weight: 750;
}


/* =========================================================
   VIEW BUTTON
========================================================= */

.view-unit-btn {
    width: 100%;
    min-height: 42px;

    display: flex;
    align-items: center;
    justify-content: center;

    gap: 7px;

    border:
        1px solid var(--peacock);

    border-radius: 10px;

    background: var(--peacock);

    color: #FFFFFF;

    font-size: 10px;
    font-weight: 750;

    text-decoration: none;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease,
        background 0.2s ease;
}

.view-unit-btn:hover {
    transform:
        translateY(-1px);

    background:
        var(--peacock-soft);

    color: #FFFFFF;

    box-shadow:
        0 8px 18px
        rgba(16, 47, 48, 0.15);
}


/* =========================================================
   EMPTY STATE
========================================================= */

.empty-units {
    padding: 55px 25px;

    text-align: center;

    background:
        rgba(255, 255, 255, 0.88);

    border:
        1px solid var(--border);

    border-radius: 17px;

    box-shadow:
        0 10px 28px
        rgba(16, 47, 48, 0.05);
}

.empty-icon {
    width: 62px;
    height: 62px;

    margin: 0 auto 16px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 18px;

    background: var(--latte-soft);

    color: var(--latte-dark);

    font-size: 24px;
}

.empty-units h3 {
    margin: 0 0 7px;

    color: var(--peacock);

    font-size: 17px;
    font-weight: 800;
}

.empty-units p {
    max-width: 430px;

    margin: 0 auto;

    color: var(--text-light);

    font-size: 10px;
    line-height: 1.7;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1150px) {

    .units-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {

    .units-page-header {
        align-items: stretch;
        flex-direction: column;
    }

    .available-summary {
        min-width: 0;
    }

    .units-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {

    .units-page-title h1 {
        font-size: 22px;
    }

    .booking-info {
        padding: 14px;
    }

    .unit-card-top {
        min-height: 112px;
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
            Browse Units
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


        <!-- PAGE HEADER -->
        <div class="units-page-header">


            <div class="units-page-title">


                <div class="units-kicker">

                    <i class="bi bi-buildings"></i>

                    Apartment Availability

                </div>


                <h1>
                    Find your next home
                </h1>


                <p>
                    Explore currently available apartment units
                    and view full details before submitting a
                    booking request.
                </p>


            </div>


            <div class="available-summary">


                <div class="available-summary-icon">

                    <i class="bi bi-door-open"></i>

                </div>


                <div>

                    <strong>

                        <?php
                        echo $availableCount;
                        ?>

                    </strong>

                    <span>
                        Available
                        <?php
                        echo $availableCount === 1
                            ? 'unit'
                            : 'units';
                        ?>
                    </span>

                </div>


            </div>


        </div>


        <!-- BOOKING INFO -->
        <div class="booking-info">


            <div class="booking-info-icon">

                <i class="bi bi-info-circle"></i>

            </div>


            <div>

                <strong>
                    How booking works
                </strong>

                <p>
                    View a unit, select a 3 or 6 month stay
                    and submit your request. After admin approval,
                    you will have 24 hours to complete the required
                    50% advance payment online.
                </p>

            </div>


        </div>


        <!-- =================================================
             AVAILABLE UNITS
        ================================================== -->

        <?php if ($availableCount > 0): ?>


            <div class="units-grid">


                <?php foreach ($availableUnits as $unit): ?>

                    <?php

                    $rentAmount =
                        (float) $unit['rent_amount'];

                    $advanceAmount =
                        $rentAmount * 0.50;

                    ?>


                    <article class="unit-card">


                        <!-- CARD TOP -->
                        <div class="unit-card-top">


                            <div class="unit-number-wrap">

                                <div class="unit-label">
                                    Apartment Unit
                                </div>

                                <div class="unit-number">

                                    <?php
                                    echo htmlspecialchars(
                                        $unit['unit_number']
                                    );
                                    ?>

                                </div>

                            </div>


                            <div class="available-badge">

                                <span class="available-dot"></span>

                                Available

                            </div>


                        </div>


                        <!-- CARD BODY -->
                        <div class="unit-card-body">


                            <!-- FEATURES -->
                            <div class="unit-features">


                                <div class="feature-box">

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


                                <div class="feature-box">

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


                            <!-- RENT -->
                            <div class="unit-rent">


                                <div>

                                    <div class="rent-label">
                                        Monthly Rent
                                    </div>

                                    <div class="rent-amount">

                                        Rs.
                                        <?php
                                        echo number_format(
                                            $rentAmount,
                                            2
                                        );
                                        ?>

                                        <small>
                                            / month
                                        </small>

                                    </div>

                                </div>


                                <div class="advance-preview">

                                    <span>
                                        50% Advance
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


                            <!-- VIEW DETAILS -->
                            <a
                                href="unit_details.php?id=<?php
                                echo (int) $unit['id'];
                                ?>"
                                class="view-unit-btn"
                            >

                                View Unit Details

                                <i class="bi bi-arrow-right"></i>

                            </a>


                        </div>


                    </article>


                <?php endforeach; ?>


            </div>


        <?php else: ?>


            <!-- EMPTY STATE -->
            <div class="empty-units">


                <div class="empty-icon">

                    <i class="bi bi-house-x"></i>

                </div>


                <h3>
                    No units available right now
                </h3>


                <p>
                    All apartment units are currently reserved,
                    occupied or unavailable for maintenance.
                    Please check again later.
                </p>


            </div>


        <?php endif; ?>


    </div>


</div>


</body>

</html>