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
   POST ONLY
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: bookings.php');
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

$rejection_reason = trim(
    $_POST['rejection_reason'] ?? ''
);


/* =========================================================
   VALIDATION
========================================================= */

if (!$booking_id || $booking_id < 1) {
    header(
        'Location: bookings.php?error=invalid_booking'
    );
    exit;
}

$reasonLength =
    mb_strlen($rejection_reason);

if (
    $reasonLength < 5 ||
    $reasonLength > 1000
) {
    header(
        'Location: reject_booking.php?booking_id='
        . $booking_id
        . '&error=invalid_reason'
    );
    exit;
}


/* =========================================================
   TRANSACTION
========================================================= */

$conn->begin_transaction();

try {


    /* =====================================================
       1. VERIFY ACTIVE ADMIN
    ===================================================== */

    $stmtAdmin = $conn->prepare(
        "SELECT id
         FROM users
         WHERE id = ?
           AND role = 'admin'
           AND status = 'active'
         LIMIT 1
         FOR UPDATE"
    );

    if (!$stmtAdmin) {
        throw new Exception(
            'Unable to verify administrator.'
        );
    }

    $stmtAdmin->bind_param(
        "i",
        $admin_id
    );

    $stmtAdmin->execute();

    $adminResult =
        $stmtAdmin->get_result();

    if ($adminResult->num_rows !== 1) {

        $stmtAdmin->close();

        throw new Exception(
            'Administrator account invalid.'
        );
    }

    $stmtAdmin->close();


    /* =====================================================
       2. LOCK BOOKING
    ===================================================== */

    $stmtBooking = $conn->prepare(
        "SELECT
            b.id,
            b.resident_id,
            b.unit_id,
            b.status,
            u.unit_number
         FROM bookings b

         INNER JOIN units u
            ON u.id = b.unit_id

         WHERE b.id = ?

         LIMIT 1
         FOR UPDATE"
    );

    if (!$stmtBooking) {
        throw new Exception(
            'Unable to load booking.'
        );
    }

    $stmtBooking->bind_param(
        "i",
        $booking_id
    );

    $stmtBooking->execute();

    $bookingResult =
        $stmtBooking->get_result();

    if ($bookingResult->num_rows !== 1) {

        $stmtBooking->close();

        $conn->rollback();

        header(
            'Location: bookings.php?error=booking_not_found'
        );

        exit;
    }

    $booking =
        $bookingResult->fetch_assoc();

    $stmtBooking->close();


    /* Only pending can be rejected */

    if ($booking['status'] !== 'pending') {

        $conn->rollback();

        header(
            'Location: bookings.php?error=booking_not_pending'
        );

        exit;
    }


    $resident_id =
        (int) $booking['resident_id'];

    $unit_number =
        $booking['unit_number'];


    /* =====================================================
       3. UPDATE BOOKING

       Important:
       Unit status is NOT changed.
    ===================================================== */

    $stmtUpdate = $conn->prepare(
        "UPDATE bookings
         SET
            status = 'rejected',
            rejection_reason = ?,
            approved_by = NULL,
            approved_at = NULL,
            payment_deadline = NULL
         WHERE id = ?
           AND status = 'pending'"
    );

    if (!$stmtUpdate) {
        throw new Exception(
            'Unable to reject booking.'
        );
    }

    $stmtUpdate->bind_param(
        "si",
        $rejection_reason,
        $booking_id
    );

    if (!$stmtUpdate->execute()) {

        $stmtUpdate->close();

        throw new Exception(
            'Booking rejection failed.'
        );
    }


    if ($stmtUpdate->affected_rows !== 1) {

        $stmtUpdate->close();

        throw new Exception(
            'Booking state changed.'
        );
    }

    $stmtUpdate->close();


    /* =====================================================
       4. NOTIFY RESIDENT
    ===================================================== */

    $message =
        'Your booking request for Unit '
        . $unit_number
        . ' was rejected. Reason: '
        . $rejection_reason;


    $notification_type =
        'booking';


    $stmtNotification = $conn->prepare(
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
        $message,
        $notification_type
    );

    if (!$stmtNotification->execute()) {

        $stmtNotification->close();

        throw new Exception(
            'Notification failed.'
        );
    }

    $stmtNotification->close();


    /* =====================================================
       5. COMMIT
    ===================================================== */

    $conn->commit();


    header(
        'Location: bookings.php?rejected=1'
    );

    exit;


} catch (Throwable $e) {


    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Do not expose details.
    }


    error_log(
        'Booking rejection error: '
        . $e->getMessage()
    );


    header(
        'Location: bookings.php?error=rejection_failed'
    );

    exit;
}