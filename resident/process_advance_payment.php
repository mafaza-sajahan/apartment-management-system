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
   POST ONLY
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_bookings.php');
    exit;
}


/* =========================================================
   INPUT
========================================================= */

$booking_id = filter_input(
    INPUT_POST,
    'booking_id',
    FILTER_VALIDATE_INT
);

if (!$booking_id || $booking_id < 1) {
    header(
        'Location: my_bookings.php?error=invalid_booking'
    );
    exit;
}


/* =========================================================
   START TRANSACTION
========================================================= */

$conn->begin_transaction();

try {


    /* =====================================================
       1. VERIFY ACTIVE RESIDENT
    ===================================================== */

    $stmtResident = $conn->prepare(
        "SELECT
            id,
            name,
            email
         FROM users
         WHERE id = ?
           AND role = 'resident'
           AND status = 'active'
         LIMIT 1
         FOR UPDATE"
    );

    if (!$stmtResident) {
        throw new Exception(
            'Unable to verify resident.'
        );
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

        throw new Exception(
            'Resident account is invalid.'
        );
    }

    $resident =
        $residentResult->fetch_assoc();

    $stmtResident->close();


    /* =====================================================
       2. LOCK BOOKING

       Resident can only pay for own booking.
    ===================================================== */

    $stmtBooking = $conn->prepare(
        "SELECT
            id,
            resident_id,
            unit_id,
            duration_months,
            preferred_start_date,
            monthly_rent,
            advance_amount,
            status,
            approved_at,
            payment_deadline
         FROM bookings
         WHERE id = ?
           AND resident_id = ?
         LIMIT 1
         FOR UPDATE"
    );

    if (!$stmtBooking) {
        throw new Exception(
            'Unable to load booking.'
        );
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

        $conn->rollback();

        header(
            'Location: my_bookings.php?error=booking_not_found'
        );

        exit;
    }

    $booking =
        $bookingResult->fetch_assoc();

    $stmtBooking->close();


    /* =====================================================
       3. BOOKING STATE CHECK
    ===================================================== */

    if (
        $booking['status']
        !== 'awaiting_advance'
    ) {

        $conn->rollback();

        header(
            'Location: my_bookings.php?error=advance_not_available'
        );

        exit;
    }


    $unit_id =
        (int) $booking['unit_id'];

    $duration_months =
        (int) $booking['duration_months'];

    $monthly_rent =
        (float) $booking['monthly_rent'];

    $advance_amount =
        (float) $booking['advance_amount'];


    /* =====================================================
       4. VALIDATE DURATION

       Your system allows only 3 or 6 months.
    ===================================================== */

    if (
        !in_array(
            $duration_months,
            [3, 6],
            true
        )
    ) {
        throw new Exception(
            'Invalid booking duration.'
        );
    }


    /* =====================================================
       5. VALIDATE MONEY VALUES
    ===================================================== */

    if (
        $monthly_rent <= 0 ||
        $advance_amount <= 0
    ) {
        throw new Exception(
            'Invalid booking amount.'
        );
    }


    /* =====================================================
       6. RECHECK 50% ADVANCE

       Do not trust displayed browser amount.
    ===================================================== */

    $expectedAdvance =
        round(
            $monthly_rent * 0.50,
            2
        );

    if (
        abs(
            $advance_amount
            - $expectedAdvance
        ) > 0.01
    ) {
        throw new Exception(
            'Advance amount mismatch.'
        );
    }


    /* =====================================================
       7. CHECK DEADLINE
    ===================================================== */

    if (
        empty(
            $booking['payment_deadline']
        )
    ) {
        throw new Exception(
            'Payment deadline is missing.'
        );
    }


    $now =
        new DateTimeImmutable('now');


    $deadline =
        new DateTimeImmutable(
            $booking['payment_deadline']
        );


    if ($now > $deadline) {

        $conn->rollback();

        header(
            'Location: my_bookings.php?error=payment_deadline_expired'
        );

        exit;
    }


    /* =====================================================
       8. LOCK UNIT
    ===================================================== */

    $stmtUnit = $conn->prepare(
        "SELECT
            id,
            unit_number,
            rent_amount,
            status
         FROM units
         WHERE id = ?
         LIMIT 1
         FOR UPDATE"
    );

    if (!$stmtUnit) {
        throw new Exception(
            'Unable to verify unit.'
        );
    }

    $stmtUnit->bind_param(
        "i",
        $unit_id
    );

    $stmtUnit->execute();

    $unitResult =
        $stmtUnit->get_result();

    if ($unitResult->num_rows !== 1) {

        $stmtUnit->close();

        throw new Exception(
            'Unit does not exist.'
        );
    }

    $unit =
        $unitResult->fetch_assoc();

    $stmtUnit->close();


    /* Approved booking must own reserved unit */

    if ($unit['status'] !== 'reserved') {

        $conn->rollback();

        header(
            'Location: my_bookings.php?error=unit_not_reserved'
        );

        exit;
    }


    /* =====================================================
       9. PREVENT DUPLICATE ADVANCE PAYMENT
    ===================================================== */

    $stmtExistingPayment =
        $conn->prepare(
            "SELECT
                id,
                status
             FROM payments
             WHERE booking_id = ?
               AND resident_id = ?
               AND payment_type = 'advance'
             LIMIT 1
             FOR UPDATE"
        );

    if (!$stmtExistingPayment) {
        throw new Exception(
            'Unable to verify duplicate payment.'
        );
    }

    $stmtExistingPayment->bind_param(
        "ii",
        $booking_id,
        $resident_id
    );

    $stmtExistingPayment->execute();

    $existingPaymentResult =
        $stmtExistingPayment->get_result();

    if (
        $existingPaymentResult->num_rows > 0
    ) {

        $stmtExistingPayment->close();

        $conn->rollback();

        header(
            'Location: my_bookings.php?error=advance_payment_exists'
        );

        exit;
    }

    $stmtExistingPayment->close();


    /* =====================================================
       10. PREVENT DUPLICATE LEASE
    ===================================================== */

    $stmtExistingLease =
        $conn->prepare(
            "SELECT id
             FROM leases
             WHERE booking_id = ?
             LIMIT 1
             FOR UPDATE"
        );

    if (!$stmtExistingLease) {
        throw new Exception(
            'Unable to verify lease.'
        );
    }

    $stmtExistingLease->bind_param(
        "i",
        $booking_id
    );

    $stmtExistingLease->execute();

    $existingLeaseResult =
        $stmtExistingLease->get_result();

    if (
        $existingLeaseResult->num_rows > 0
    ) {

        $stmtExistingLease->close();

        $conn->rollback();

        header(
            'Location: my_bookings.php?error=lease_exists'
        );

        exit;
    }

    $stmtExistingLease->close();


    /* =====================================================
       11. CALCULATE LEASE DATES

       Example:
       Start: 15 Jul 2026
       Duration: 3 months
       End: 14 Oct 2026

       This avoids an extra day.
    ===================================================== */

    $startDate =
        new DateTimeImmutable(
            $booking['preferred_start_date']
        );


    $endDate =
        $startDate
            ->modify(
                '+' . $duration_months . ' months'
            )
            ->modify('-1 day');


    $start_date =
        $startDate->format(
            'Y-m-d'
        );

    $end_date =
        $endDate->format(
            'Y-m-d'
        );


    /* =====================================================
       12. DECIDE LEASE STATUS

       Future start:
       upcoming + unit reserved

       Today/past start:
       active + unit occupied
    ===================================================== */

    $today =
        new DateTimeImmutable('today');


    if ($startDate <= $today) {

        $lease_status =
            'active';

        $activated_at =
            $now->format(
                'Y-m-d H:i:s'
            );

    } else {

        $lease_status =
            'upcoming';

        $activated_at =
            null;
    }


    /* =====================================================
       13. CREATE DEMO TRANSACTION REFERENCE

       Academic localhost simulation only.
    ===================================================== */

    $transaction_reference =
        'ADV-'
        . date('YmdHis')
        . '-'
        . strtoupper(
            bin2hex(
                random_bytes(4)
            )
        );


    $paid_at =
        $now->format(
            'Y-m-d H:i:s'
        );


    /* =====================================================
       14. INSERT CONFIRMED ONLINE PAYMENT

       IMPORTANT:
       This simulates successful online payment.

       With a real gateway, this INSERT should happen
       only after verified gateway callback.
    ===================================================== */

    $payment_type =
        'advance';

    $payment_method =
        'online';

    $payment_status =
        'confirmed';


    $stmtPayment = $conn->prepare(
        "INSERT INTO payments (
            resident_id,
            payment_type,
            booking_id,
            rent_id,
            utility_bill_id,
            amount,
            payment_method,
            status,
            transaction_reference,
            paid_at,
            confirmed_by,
            confirmed_at
         )
         VALUES (
            ?,
            ?,
            ?,
            NULL,
            NULL,
            ?,
            ?,
            ?,
            ?,
            ?,
            NULL,
            ?
         )"
    );

    if (!$stmtPayment) {
        throw new Exception(
            'Unable to prepare payment.'
        );
    }


    $stmtPayment->bind_param(
        "isidsssss",
        $resident_id,
        $payment_type,
        $booking_id,
        $advance_amount,
        $payment_method,
        $payment_status,
        $transaction_reference,
        $paid_at,
        $paid_at
    );


    if (!$stmtPayment->execute()) {

        $stmtPayment->close();

        throw new Exception(
            'Payment record could not be created.'
        );
    }


    $payment_id =
        (int) $conn->insert_id;

    $stmtPayment->close();


    /* =====================================================
       15. CREATE LEASE
    ===================================================== */

    $stmtLease = $conn->prepare(
        "INSERT INTO leases (
            booking_id,
            resident_id,
            unit_id,
            start_date,
            end_date,
            duration_months,
            agreed_monthly_rent,
            status,
            activated_at,
            completed_at
         )
         VALUES (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            NULL
         )"
    );

    if (!$stmtLease) {
        throw new Exception(
            'Unable to prepare lease.'
        );
    }


    $stmtLease->bind_param(
        "iiissidss",
        $booking_id,
        $resident_id,
        $unit_id,
        $start_date,
        $end_date,
        $duration_months,
        $monthly_rent,
        $lease_status,
        $activated_at
    );


    if (!$stmtLease->execute()) {

        $stmtLease->close();

        throw new Exception(
            'Lease could not be created.'
        );
    }


    $lease_id =
        (int) $conn->insert_id;

    $stmtLease->close();
$startDate = new DateTime($start_date);

    for ($i = 0; $i < $duration_months; $i++) {

   $billingMonth = $startDate->format('Y-m-01');

// Set every rent due on the 30th of the month
$dueDate = $startDate->format('Y-m') . '-30';

    $stmtRent = $conn->prepare("
        INSERT INTO rents
        (
            lease_id,
            resident_id,
            unit_id,
            amount,
            billing_month,
            due_date,
            status
        )
        VALUES
        (?, ?, ?, ?, ?, ?, 'pending')
    ");

    $stmtRent->bind_param(
        "iiidss",
        $lease_id,
        $resident_id,
        $unit_id,
        $monthly_rent,
        $billingMonth,
        $dueDate
    );

    $stmtRent->execute();

    $startDate->modify('+1 month');
}


    /* =====================================================
       16. CONFIRM BOOKING
    ===================================================== */

    $stmtBookingUpdate =
        $conn->prepare(
            "UPDATE bookings
             SET status = 'confirmed'
             WHERE id = ?
               AND resident_id = ?
               AND status = 'awaiting_advance'"
        );

    if (!$stmtBookingUpdate) {
        throw new Exception(
            'Unable to confirm booking.'
        );
    }


    $stmtBookingUpdate->bind_param(
        "ii",
        $booking_id,
        $resident_id
    );


    if (
        !$stmtBookingUpdate->execute()
    ) {

        $stmtBookingUpdate->close();

        throw new Exception(
            'Booking confirmation failed.'
        );
    }


    if (
        $stmtBookingUpdate->affected_rows
        !== 1
    ) {

        $stmtBookingUpdate->close();

        throw new Exception(
            'Booking state changed during payment.'
        );
    }

    $stmtBookingUpdate->close();


    /* =====================================================
       17. UPDATE UNIT + USER

       ACTIVE LEASE:
       reserved -> occupied
       resident linked to unit

       UPCOMING LEASE:
       unit stays reserved
       user not linked yet
    ===================================================== */

    if ($lease_status === 'active') {


        /* Unit becomes occupied */

        $stmtUnitUpdate =
            $conn->prepare(
                "UPDATE units
                 SET status = 'occupied'
                 WHERE id = ?
                   AND status = 'reserved'"
            );

        if (!$stmtUnitUpdate) {
            throw new Exception(
                'Unable to occupy unit.'
            );
        }

        $stmtUnitUpdate->bind_param(
            "i",
            $unit_id
        );

        if (!$stmtUnitUpdate->execute()) {

            $stmtUnitUpdate->close();

            throw new Exception(
                'Unit occupancy update failed.'
            );
        }


        if (
            $stmtUnitUpdate->affected_rows
            !== 1
        ) {

            $stmtUnitUpdate->close();

            throw new Exception(
                'Reserved unit state changed.'
            );
        }

        $stmtUnitUpdate->close();


        /* Link resident to unit */

        $stmtUserUpdate =
            $conn->prepare(
                "UPDATE users
                 SET
                    unit_id = ?,
                    moving_date = ?
                 WHERE id = ?
                   AND role = 'resident'
                   AND status = 'active'"
            );

        if (!$stmtUserUpdate) {
            throw new Exception(
                'Unable to link resident to unit.'
            );
        }

        $stmtUserUpdate->bind_param(
            "isi",
            $unit_id,
            $start_date,
            $resident_id
        );

        if (!$stmtUserUpdate->execute()) {

            $stmtUserUpdate->close();

            throw new Exception(
                'Resident unit assignment failed.'
            );
        }

        $stmtUserUpdate->close();


    } else {


        /* Upcoming lease:
           Keep reserved.

           We still re-check it safely.
        */

        $stmtKeepReserved =
            $conn->prepare(
                "UPDATE units
                 SET status = 'reserved'
                 WHERE id = ?
                   AND status = 'reserved'"
            );

        if (!$stmtKeepReserved) {
            throw new Exception(
                'Unable to maintain reservation.'
            );
        }

        $stmtKeepReserved->bind_param(
            "i",
            $unit_id
        );

        if (!$stmtKeepReserved->execute()) {

            $stmtKeepReserved->close();

            throw new Exception(
                'Reservation state failed.'
            );
        }

        $stmtKeepReserved->close();
    }


    /* =====================================================
       18. CREATE RESIDENT NOTIFICATION
    ===================================================== */

    if ($lease_status === 'active') {

        $notification_message =
            'Your advance payment for Unit '
            . $unit['unit_number']
            . ' was successful. '
            . 'Your booking is confirmed and '
            . 'your lease is now active.';

    } else {

        $notification_message =
            'Your advance payment for Unit '
            . $unit['unit_number']
            . ' was successful. '
            . 'Your booking is confirmed and '
            . 'your lease will start on '
            . $startDate->format('d M Y')
            . '.';
    }


    $notification_type =
        'payment';


    $stmtNotification =
        $conn->prepare(
            "INSERT INTO notifications (
                user_id,
                message,
                type,
                is_read
             )
             VALUES (
                ?,
                ?,
                ?,
                0
             )"
        );

    if (!$stmtNotification) {
        throw new Exception(
            'Unable to create notification.'
        );
    }


    $stmtNotification->bind_param(
        "iss",
        $resident_id,
        $notification_message,
        $notification_type
    );


    if (!$stmtNotification->execute()) {

        $stmtNotification->close();

        throw new Exception(
            'Notification could not be created.'
        );
    }

    $stmtNotification->close();

    /* =====================================================
   19. CREATE UNIQUE RECEIPT

   One payment = one receipt.
   payment_id is UNIQUE in receipts.
===================================================== */

$receipt_number =
    'RCP-'
    . date('Ymd')
    . '-'
    . str_pad(
        (string) $payment_id,
        6,
        '0',
        STR_PAD_LEFT
    )
    . '-'
    . strtoupper(
        bin2hex(
            random_bytes(2)
        )
    );


/* =====================================================
   INSERT RECEIPT
===================================================== */

$stmtReceipt = $conn->prepare(
    "INSERT INTO receipts (
        payment_id,
        receipt_number
     )
     VALUES (?, ?)"
);

if (!$stmtReceipt) {
    throw new Exception(
        'Unable to prepare receipt.'
    );
}


$stmtReceipt->bind_param(
    "is",
    $payment_id,
    $receipt_number
);


if (!$stmtReceipt->execute()) {

    $stmtReceipt->close();

    throw new Exception(
        'Receipt could not be created.'
    );
}


$receipt_id =
    (int) $conn->insert_id;

$stmtReceipt->close();



    $conn->commit();


    /* =====================================================
       20. SUCCESS REDIRECT
    ===================================================== */

    header(
    'Location: payment_success.php?receipt_id='
    . $receipt_id
);

exit;



} catch (Throwable $e) {


    /* =====================================================
       ROLLBACK
    ===================================================== */

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Do not expose database details.
    }


    /* =====================================================
       INTERNAL LOG
    ===================================================== */

    error_log(
        'Advance payment error: '
        . $e->getMessage()
    );


    /* =====================================================
       SAFE REDIRECT
    ===================================================== */

    header(
        'Location: my_bookings.php?error=advance_payment_failed'
    );

    exit;
}