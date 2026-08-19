<?php
session_start();

require '../db.php';

date_default_timezone_set('Asia/Colombo');


/* =========================================================
   RESIDENT AUTHENTICATION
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
   GET BOOKING ID
========================================================= */

$booking_id = filter_input(
    INPUT_GET,
    'booking_id',
    FILTER_VALIDATE_INT
);

if (!$booking_id || $booking_id < 1) {
    header('Location: my_bookings.php?error=invalid_booking');
    exit;
}


/* =========================================================
   GET ACTIVE RESIDENT
========================================================= */

$stmtResident = $conn->prepare(
    "SELECT
        id,
        name,
        email
     FROM users
     WHERE id = ?
       AND role = 'resident'
       AND status = 'active'
     LIMIT 1"
);

if (!$stmtResident) {
    die('Unable to load resident account.');
}

$stmtResident->bind_param(
    "i",
    $resident_id
);

$stmtResident->execute();

$residentResult =
    $stmtResident->get_result();

if ($residentResult->num_rows !== 1) {

    $stmtResident->close();

    session_unset();
    session_destroy();

    header('Location: ../login.php');
    exit;
}

$resident =
    $residentResult->fetch_assoc();

$stmtResident->close();


/* =========================================================
   GET RESIDENT'S BOOKING
========================================================= */

$stmtBooking = $conn->prepare(
    "SELECT
        b.id,
        b.resident_id,
        b.unit_id,
        b.duration_months,
        b.preferred_start_date,
        b.monthly_rent,
        b.advance_amount,
        b.status,
        b.approved_at,
        b.payment_deadline,

        u.unit_number,
        u.bedrooms,
        u.bathrooms,
        u.status AS unit_status

     FROM bookings b

     INNER JOIN units u
        ON u.id = b.unit_id

     WHERE b.id = ?
       AND b.resident_id = ?

     LIMIT 1"
);

if (!$stmtBooking) {
    die('Unable to load booking.');
}

$stmtBooking->bind_param(
    "ii",
    $booking_id,
    $resident_id
);

$stmtBooking->execute();

$bookingResult =
    $stmtBooking->get_result();

if ($bookingResult->num_rows !== 1) {

    $stmtBooking->close();

    header(
        'Location: my_bookings.php?error=booking_not_found'
    );

    exit;
}

$booking =
    $bookingResult->fetch_assoc();

$stmtBooking->close();


/* =========================================================
   BOOKING MUST AWAIT ADVANCE
========================================================= */

if ($booking['status'] !== 'awaiting_advance') {

    header(
        'Location: my_bookings.php?error=advance_not_available'
    );

    exit;
}


/* =========================================================
   UNIT MUST STILL BE RESERVED
========================================================= */

if ($booking['unit_status'] !== 'reserved') {

    header(
        'Location: my_bookings.php?error=unit_not_reserved'
    );

    exit;
}


/* =========================================================
   CHECK DEADLINE
========================================================= */

if (empty($booking['payment_deadline'])) {

    header(
        'Location: my_bookings.php?error=deadline_missing'
    );

    exit;
}

$now =
    new DateTimeImmutable('now');

$deadline =
    new DateTimeImmutable(
        $booking['payment_deadline']
    );

$isExpired =
    $now > $deadline;


/* =========================================================
   CHECK EXISTING ADVANCE PAYMENT
========================================================= */

$stmtPayment = $conn->prepare(
    "SELECT
        id,
        status,
        transaction_reference,
        paid_at
     FROM payments
     WHERE booking_id = ?
       AND resident_id = ?
       AND payment_type = 'advance'
     ORDER BY id DESC
     LIMIT 1"
);

if (!$stmtPayment) {
    die('Unable to verify payment status.');
}

$stmtPayment->bind_param(
    "ii",
    $booking_id,
    $resident_id
);

$stmtPayment->execute();

$paymentResult =
    $stmtPayment->get_result();

$existingPayment = null;

if ($paymentResult->num_rows === 1) {
    $existingPayment =
        $paymentResult->fetch_assoc();
}

$stmtPayment->close();


/* =========================================================
   DISPLAY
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
    Pay Advance - Apartment Hub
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
    --sage-soft: #EEF3ED;

    --latte: #B3A692;
    --latte-dark: #887864;
    --latte-light: #EAE4DB;
    --latte-soft: #F3EFE9;

    --border: #DDD7CE;

    --text-medium: #596762;
    --text-light: #8A918C;

    --red: #A8574F;
    --red-soft: #F5E4E1;
}

.back-link {
    margin-bottom: 18px;

    display: inline-flex;
    align-items: center;

    gap: 7px;

    color: var(--text-medium);

    font-size: 10px;
    font-weight: 700;

    text-decoration: none;
}

.payment-layout {
    display: grid;

    grid-template-columns:
        minmax(0, 0.9fr)
        minmax(340px, 0.65fr);

    gap: 20px;

    align-items: start;
}

.summary-card,
.payment-card {
    background:
        rgba(255, 255, 255, 0.95);

    border:
        1px solid var(--border);

    border-radius: 17px;

    box-shadow:
        0 10px 28px
        rgba(16, 47, 48, 0.06);
}

.summary-header {
    padding: 21px;

    background:
        linear-gradient(
            135deg,
            var(--peacock),
            var(--peacock-soft)
        );

    border-radius:
        16px 16px 0 0;

    color: #FFFFFF;
}

.summary-header span {
    color:
        rgba(255, 255, 255, 0.58);

    font-size: 8px;

    text-transform: uppercase;

    letter-spacing: 0.7px;
}

.summary-header h2 {
    margin: 5px 0 0;

    font-size: 22px;
    font-weight: 800;
}

.summary-body {
    padding: 19px;
}

.info-grid {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 11px;
}

.info-box {
    padding: 12px;

    background: var(--sage-soft);

    border-radius: 10px;
}

.info-box span {
    display: block;

    color: var(--text-light);

    font-size: 7px;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}

.info-box strong {
    margin-top: 4px;

    display: block;

    color: var(--peacock);

    font-size: 10px;
    font-weight: 750;
}

.advance-box {
    margin-top: 14px;

    padding: 17px;

    background: var(--latte-soft);

    border:
        1px solid var(--latte-light);

    border-radius: 12px;
}

.advance-box span {
    color: var(--text-light);

    font-size: 8px;

    text-transform: uppercase;
}

.advance-box strong {
    margin-top: 5px;

    display: block;

    color: var(--peacock);

    font-size: 24px;
    font-weight: 800;
}

.advance-box p {
    margin: 5px 0 0;

    color: var(--text-light);

    font-size: 8px;
}

.deadline-box {
    margin-top: 14px;

    padding: 13px;

    display: flex;
    align-items: flex-start;

    gap: 9px;

    background: #FFF3DD;

    border:
        1px solid #EBD7AF;

    border-radius: 10px;

    color: #80622E;

    font-size: 9px;
    line-height: 1.6;
}

.expired-box {
    background: var(--red-soft);

    border-color: #E7CBC7;

    color: var(--red);
}

.payment-card {
    padding: 21px;
}

.payment-icon {
    width: 48px;
    height: 48px;

    margin-bottom: 14px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 13px;

    background: var(--sage-soft);

    color: var(--sage-dark);

    font-size: 19px;
}

.payment-card h2 {
    margin: 0 0 6px;

    color: var(--peacock);

    font-size: 18px;
    font-weight: 800;
}

.payment-card > p {
    margin: 0 0 17px;

    color: var(--text-light);

    font-size: 9px;
    line-height: 1.7;
}

.secure-box {
    margin-bottom: 15px;

    padding: 12px;

    display: flex;
    align-items: flex-start;

    gap: 9px;

    background: var(--sage-soft);

    border-radius: 10px;

    color: var(--sage-dark);

    font-size: 9px;
    line-height: 1.6;
}

.pay-btn {
    width: 100%;
    min-height: 44px;

    border: none;

    border-radius: 10px;

    background: var(--peacock);

    color: #FFFFFF;

    font-family:
        'Inter',
        sans-serif;

    font-size: 10px;
    font-weight: 750;

    cursor: pointer;
}

.pay-btn:hover {
    background: var(--peacock-soft);
}

.pay-btn:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

@media (max-width: 900px) {

    .payment-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 500px) {

    .info-grid {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>


<?php require 'sidebar.php'; ?>


<div class="main-content">


    <div class="topbar">

        <h5>
            Advance Payment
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


    <div class="page-body">


        <a
            href="my_bookings.php"
            class="back-link"
        >
            <i class="bi bi-arrow-left"></i>
            Back to My Bookings
        </a>


        <div class="payment-layout">


            <!-- SUMMARY -->
            <section class="summary-card">


                <div class="summary-header">

                    <span>
                        Approved Booking
                    </span>

                    <h2>
                        Unit
                        <?php
                        echo htmlspecialchars(
                            $booking['unit_number']
                        );
                        ?>
                    </h2>

                </div>


                <div class="summary-body">


                    <div class="info-grid">


                        <div class="info-box">

                            <span>
                                Duration
                            </span>

                            <strong>
                                <?php
                                echo (int)
                                    $booking['duration_months'];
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
                                echo date(
                                    'd M Y',
                                    strtotime(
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
                                Bedrooms
                            </span>

                            <strong>
                                <?php
                                echo (int)
                                    $booking['bedrooms'];
                                ?>
                            </strong>

                        </div>


                    </div>


                    <div class="advance-box">

                        <span>
                            Advance Payment Due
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

                        <p>
                            50% of the agreed first-month rent.
                        </p>

                    </div>


                    <div
                        class="deadline-box <?php
                        echo $isExpired
                            ? 'expired-box'
                            : '';
                        ?>"
                    >

                        <i class="bi bi-clock-fill"></i>

                        <div>

                            <?php if ($isExpired): ?>

                                The 24-hour advance payment
                                deadline has passed.

                            <?php else: ?>

                                Payment deadline:
                                <strong>
                                    <?php
                                    echo date(
                                        'd M Y, h:i A',
                                        strtotime(
                                            $booking[
                                                'payment_deadline'
                                            ]
                                        )
                                    );
                                    ?>
                                </strong>

                            <?php endif; ?>

                        </div>

                    </div>


                </div>


            </section>


            <!-- PAYMENT -->
            <aside class="payment-card">


                <div class="payment-icon">
                    <i class="bi bi-credit-card"></i>
                </div>


                <h2>
                    Pay Advance Online
                </h2>


                <p>
                    Complete the advance payment to confirm
                    your apartment booking.
                </p>


                <div class="secure-box">

                    <i class="bi bi-shield-check"></i>

                    <div>
                        The booking amount and resident identity
                        are verified again on the server before
                        payment confirmation.
                    </div>

                </div>


                <?php if ($existingPayment): ?>


                    <div class="deadline-box">

                        <i class="bi bi-info-circle-fill"></i>

                        <div>
                            An advance payment record already
                            exists for this booking.
                            Current status:
                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    $existingPayment['status']
                                );
                                ?>
                            </strong>
                        </div>

                    </div>


                <?php elseif ($isExpired): ?>


                    <button
                        type="button"
                        class="pay-btn"
                        disabled
                    >
                        Payment Deadline Expired
                    </button>


                <?php else: ?>


                    <form action="card_payment.php?type=advance&id=<?php echo (int)$booking['id']; ?>"
      method="POST"
      onsubmit="return confirm('Proceed with the online advance payment of Rs. <?php echo number_format((float)$booking['advance_amount'], 2); ?>?');">


          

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
                            class="pay-btn"
                        >
                            <i class="bi bi-lock-fill"></i>

                            Pay Rs.
                            <?php
                            echo number_format(
                                (float)
                                $booking['advance_amount'],
                                2
                            );
                            ?>

                        </button>


                    </form>


                <?php endif; ?>


            </aside>


        </div>


    </div>


</div>


</body>

</html>