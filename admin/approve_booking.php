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
   GET BOOKING ID
========================================================= */

$booking_id = filter_input(
    INPUT_POST,
    'booking_id',
    FILTER_VALIDATE_INT
);

if (!$booking_id || $booking_id < 1) {
    header('Location: bookings.php?error=invalid_booking');
    exit;
}


/* =========================================================
   START TRANSACTION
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
            'Administrator account is invalid.'
        );
    }

    $stmtAdmin->close();


    /* =====================================================
       2. LOCK BOOKING ROW

       Only pending booking can be approved.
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
            status
         FROM bookings
         WHERE id = ?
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


    /* Booking must still be pending */

    if ($booking['status'] !== 'pending') {

        $conn->rollback();

        header(
            'Location: bookings.php?error=booking_not_pending'
        );

        exit;
    }


    $resident_id =
        (int) $booking['resident_id'];

    $unit_id =
        (int) $booking['unit_id'];


    /* =====================================================
       3. LOCK UNIT ROW

       Prevents two admins from approving
       competing bookings simultaneously.
    ===================================================== */

    $stmtUnit = $conn->prepare(
        "SELECT
            id,
            unit_number,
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

        $conn->rollback();

        header(
            'Location: bookings.php?error=unit_not_found'
        );

        exit;
    }

    $unit =
        $unitResult->fetch_assoc();

    $stmtUnit->close();


    /* Unit must still be available */

    if ($unit['status'] !== 'available') {

        $conn->rollback();

        header(
            'Location: bookings.php?error=unit_unavailable'
        );

        exit;
    }


    /* =====================================================
       4. VERIFY RESIDENT STILL ACTIVE
    ===================================================== */

    $stmtResident = $conn->prepare(
        "SELECT id
         FROM users
         WHERE id = ?
           AND role = 'resident'
           AND status = 'active'
         LIMIT 1"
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

        $conn->rollback();

        header(
            'Location: bookings.php?error=resident_invalid'
        );

        exit;
    }

    $stmtResident->close();


    /* =====================================================
       5. CREATE APPROVAL TIME + EXACT 24 HOUR DEADLINE
    ===================================================== */

    $approvedDateTime =
        new DateTimeImmutable('now');

    $deadlineDateTime =
        $approvedDateTime->modify('+24 hours');


    $approved_at =
        $approvedDateTime->format(
            'Y-m-d H:i:s'
        );

    $payment_deadline =
        $deadlineDateTime->format(
            'Y-m-d H:i:s'
        );


    /* =====================================================
       6. UPDATE BOOKING

       pending
       →
       awaiting_advance
    ===================================================== */

    $stmtUpdateBooking = $conn->prepare(
        "UPDATE bookings
         SET
            status = 'awaiting_advance',
            approved_by = ?,
            approved_at = ?,
            payment_deadline = ?,
            rejection_reason = NULL
         WHERE id = ?
           AND status = 'pending'"
    );

    if (!$stmtUpdateBooking) {
        throw new Exception(
            'Unable to update booking.'
        );
    }

    $stmtUpdateBooking->bind_param(
        "issi",
        $admin_id,
        $approved_at,
        $payment_deadline,
        $booking_id
    );

    if (!$stmtUpdateBooking->execute()) {

        $stmtUpdateBooking->close();

        throw new Exception(
            'Booking approval failed.'
        );
    }


    /* Must update exactly one booking */

    if ($stmtUpdateBooking->affected_rows !== 1) {

        $stmtUpdateBooking->close();

        throw new Exception(
            'Booking state changed during approval.'
        );
    }

    $stmtUpdateBooking->close();


    /* =====================================================
       7. RESERVE UNIT

       available
       →
       reserved
    ===================================================== */

    $stmtReserveUnit = $conn->prepare(
        "UPDATE units
         SET status = 'reserved'
         WHERE id = ?
           AND status = 'available'"
    );

    if (!$stmtReserveUnit) {
        throw new Exception(
            'Unable to reserve unit.'
        );
    }

    $stmtReserveUnit->bind_param(
        "i",
        $unit_id
    );

    if (!$stmtReserveUnit->execute()) {

        $stmtReserveUnit->close();

        throw new Exception(
            'Unit reservation failed.'
        );
    }


    /* Must reserve exactly one unit */

    if ($stmtReserveUnit->affected_rows !== 1) {

        $stmtReserveUnit->close();

        throw new Exception(
            'Unit is no longer available.'
        );
    }

    $stmtReserveUnit->close();


    /* =====================================================
       8. HANDLE OTHER PENDING REQUESTS
       FOR SAME UNIT

       Real-system logic:
       Once one booking is approved,
       other pending requests for same unit
       cannot remain pending.
    ===================================================== */

    $conflictReason =
        'This unit is no longer available because '
        . 'another booking request was approved.';


    $stmtOtherBookings = $conn->prepare(
        "SELECT
            id,
            resident_id
         FROM bookings
         WHERE unit_id = ?
           AND id <> ?
           AND status = 'pending'
         FOR UPDATE"
    );

    if (!$stmtOtherBookings) {
        throw new Exception(
            'Unable to verify competing bookings.'
        );
    }

    $stmtOtherBookings->bind_param(
        "ii",
        $unit_id,
        $booking_id
    );

    $stmtOtherBookings->execute();

    $otherResult =
        $stmtOtherBookings->get_result();

    $otherBookings = [];

    while (
        $otherRow =
        $otherResult->fetch_assoc()
    ) {
        $otherBookings[] = $otherRow;
    }

    $stmtOtherBookings->close();


    /* Reject competing pending requests */

    if (count($otherBookings) > 0) {

        $stmtRejectOthers = $conn->prepare(
            "UPDATE bookings
             SET
                status = 'rejected',
                rejection_reason = ?
             WHERE unit_id = ?
               AND id <> ?
               AND status = 'pending'"
        );

        if (!$stmtRejectOthers) {
            throw new Exception(
                'Unable to resolve competing bookings.'
            );
        }

        $stmtRejectOthers->bind_param(
            "sii",
            $conflictReason,
            $unit_id,
            $booking_id
        );

        if (!$stmtRejectOthers->execute()) {

            $stmtRejectOthers->close();

            throw new Exception(
                'Competing bookings could not be updated.'
            );
        }

        $stmtRejectOthers->close();
    }


    /* =====================================================
       9. NOTIFY APPROVED RESIDENT
    ===================================================== */

    $unitNumber =
        $unit['unit_number'];


    $approvalMessage =
        'Your booking request for Unit '
        . $unitNumber
        . ' has been approved. '
        . 'Please complete the 50% advance payment '
        . 'within 24 hours before '
        . date(
            'd M Y, h:i A',
            strtotime($payment_deadline)
        )
        . '.';


    $approvalType =
        'advance';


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
            'Unable to create approval notification.'
        );
    }

    $stmtNotification->bind_param(
        "iss",
        $resident_id,
        $approvalMessage,
        $approvalType
    );

    if (!$stmtNotification->execute()) {

        $stmtNotification->close();

        throw new Exception(
            'Approval notification failed.'
        );
    }

    $stmtNotification->close();


    /* =====================================================
       10. NOTIFY RESIDENTS WHO LOST
       COMPETING REQUESTS
    ===================================================== */

    if (count($otherBookings) > 0) {

        $conflictMessage =
            'Your booking request for Unit '
            . $unitNumber
            . ' could not be approved because '
            . 'the unit has been reserved for '
            . 'another approved booking.';


        $conflictType =
            'booking';


        $stmtConflictNotification =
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

        if (!$stmtConflictNotification) {
            throw new Exception(
                'Unable to create conflict notifications.'
            );
        }


        foreach ($otherBookings as $otherBooking) {

            $otherResidentId =
                (int)
                $otherBooking['resident_id'];

            $stmtConflictNotification->bind_param(
                "iss",
                $otherResidentId,
                $conflictMessage,
                $conflictType
            );

            if (
                !$stmtConflictNotification->execute()
            ) {

                $stmtConflictNotification->close();

                throw new Exception(
                    'Conflict notification failed.'
                );
            }
        }

        $stmtConflictNotification->close();
    }


    /* =====================================================
       11. ACTIVITY LOG

       Your system already keeps activity logs.
       This adds approval traceability.

       IMPORTANT:
       This assumes your existing activity_log
       structure supports:
       user_id, action, created_at

       If your table structure differs,
       this block is intentionally skipped below
       rather than guessed.
    ===================================================== */


    /* =====================================================
       12. COMMIT EVERYTHING
    ===================================================== */

    $conn->commit();


    /* =====================================================
       SUCCESS
    ===================================================== */

    header(
        'Location: bookings.php?approved=1'
    );

    exit;


} catch (Throwable $e) {


    /* =====================================================
       ROLLBACK EVERYTHING
    ===================================================== */

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Do not expose database details.
    }


    /* =====================================================
       INTERNAL ERROR LOG
    ===================================================== */

    error_log(
        'Booking approval error: '
        . $e->getMessage()
    );


    /* =====================================================
       SAFE REDIRECT
    ===================================================== */

    header(
        'Location: bookings.php?error=approval_failed'
    );

    exit;
}