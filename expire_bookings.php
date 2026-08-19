<?php

require 'db.php';

date_default_timezone_set('Asia/Colombo');


/* =========================================================
   AUTOMATIC BOOKING EXPIRY PROCESSOR

   Purpose:
   - Find awaiting_advance bookings past deadline
   - Confirm no successful advance exists
   - Expire booking
   - Release unit safely
   - Notify resident

   This file should later be executed by:
   - cron job
   - Windows Task Scheduler
   - or controlled request hook for localhost demo
========================================================= */


$processed = 0;
$skipped   = 0;
$failed    = 0;


/* =========================================================
   FIND EXPIRED CANDIDATES

   Only IDs are selected here.
   Every booking is rechecked inside its own transaction.
========================================================= */

$stmtCandidates = $conn->prepare(
    "SELECT id
     FROM bookings
     WHERE status = 'awaiting_advance'
       AND payment_deadline IS NOT NULL
       AND payment_deadline < NOW()
     ORDER BY payment_deadline ASC"
);

if (!$stmtCandidates) {
    http_response_code(500);
    exit('Unable to prepare expiry scan.');
}

$stmtCandidates->execute();

$resultCandidates =
    $stmtCandidates->get_result();

$bookingIds = [];

while (
    $row = $resultCandidates->fetch_assoc()
) {
    $bookingIds[] = (int) $row['id'];
}

$stmtCandidates->close();


/* =========================================================
   PROCESS EACH BOOKING SEPARATELY

   One failure will not destroy all other expiry operations.
========================================================= */

foreach ($bookingIds as $booking_id) {

    try {

        $conn->begin_transaction();


        /* =================================================
           1. LOCK AND RECHECK BOOKING
        ================================================= */

        $stmtBooking = $conn->prepare(
            "SELECT
                id,
                resident_id,
                unit_id,
                status,
                payment_deadline

             FROM bookings

             WHERE id = ?

             LIMIT 1

             FOR UPDATE"
        );

        if (!$stmtBooking) {
            throw new Exception(
                'Unable to prepare booking lock.'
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

            $skipped++;

            continue;
        }

        $booking =
            $bookingResult->fetch_assoc();

        $stmtBooking->close();


        /* =================================================
           2. RECHECK CURRENT STATUS + DEADLINE

           Another request may have changed it after
           the candidate scan.
        ================================================= */

        if (
            $booking['status']
            !== 'awaiting_advance'
        ) {

            $conn->rollback();

            $skipped++;

            continue;
        }


        if (
            empty(
                $booking['payment_deadline']
            )
        ) {

            $conn->rollback();

            $skipped++;

            continue;
        }


        $deadline =
            new DateTimeImmutable(
                $booking['payment_deadline']
            );

        $now =
            new DateTimeImmutable('now');


        if ($deadline >= $now) {

            $conn->rollback();

            $skipped++;

            continue;
        }


        $resident_id =
            (int) $booking['resident_id'];

        $unit_id =
            (int) $booking['unit_id'];


        /* =================================================
           3. CHECK SUCCESSFUL ADVANCE PAYMENT

           Never expire if confirmed advance already exists.
        ================================================= */

        $stmtPayment = $conn->prepare(
            "SELECT id
             FROM payments
             WHERE booking_id = ?
               AND resident_id = ?
               AND payment_type = 'advance'
               AND status = 'confirmed'
             LIMIT 1"
        );

        if (!$stmtPayment) {
            throw new Exception(
                'Unable to verify advance payment.'
            );
        }

        $stmtPayment->bind_param(
            "ii",
            $booking_id,
            $resident_id
        );

        $stmtPayment->execute();

        $paymentResult =
            $stmtPayment->get_result();

        $hasConfirmedAdvance =
            $paymentResult->num_rows > 0;

        $stmtPayment->close();


        if ($hasConfirmedAdvance) {

            /*
             Do not expire.

             This indicates payment succeeded but some
             other workflow may still need reconciliation.
            */

            $conn->rollback();

            $skipped++;

            continue;
        }


        /* =================================================
           4. EXPIRE BOOKING

           Conditional update protects against race changes.
        ================================================= */

        $stmtExpire = $conn->prepare(
            "UPDATE bookings

             SET status = 'expired'

             WHERE id = ?
               AND status = 'awaiting_advance'
               AND payment_deadline < NOW()"
        );

        if (!$stmtExpire) {
            throw new Exception(
                'Unable to prepare booking expiry.'
            );
        }

        $stmtExpire->bind_param(
            "i",
            $booking_id
        );

        if (!$stmtExpire->execute()) {

            $stmtExpire->close();

            throw new Exception(
                'Booking expiry failed.'
            );
        }


        if ($stmtExpire->affected_rows !== 1) {

            $stmtExpire->close();

            $conn->rollback();

            $skipped++;

            continue;
        }

        $stmtExpire->close();


        /* =================================================
           5. CHECK WHETHER UNIT MUST REMAIN RESERVED

           Important:
           Do not release the unit if another valid booking
           currently requires it.
        ================================================= */

        $stmtOtherBooking = $conn->prepare(
            "SELECT id

             FROM bookings

             WHERE unit_id = ?
               AND id <> ?
               AND status IN (
                   'awaiting_advance',
                   'confirmed'
               )

             LIMIT 1"
        );

        if (!$stmtOtherBooking) {
            throw new Exception(
                'Unable to verify other unit bookings.'
            );
        }

        $stmtOtherBooking->bind_param(
            "ii",
            $unit_id,
            $booking_id
        );

        $stmtOtherBooking->execute();

        $otherBookingResult =
            $stmtOtherBooking->get_result();

        $hasOtherValidBooking =
            $otherBookingResult->num_rows > 0;

        $stmtOtherBooking->close();


        /* =================================================
           6. CHECK ACTIVE / UPCOMING LEASE

           Never release a unit with a valid lease.
        ================================================= */

        $stmtLease = $conn->prepare(
            "SELECT id

             FROM leases

             WHERE unit_id = ?
               AND status IN (
                   'upcoming',
                   'active'
               )

             LIMIT 1"
        );

        if (!$stmtLease) {
            throw new Exception(
                'Unable to verify unit lease.'
            );
        }

        $stmtLease->bind_param(
            "i",
            $unit_id
        );

        $stmtLease->execute();

        $leaseResult =
            $stmtLease->get_result();

        $hasValidLease =
            $leaseResult->num_rows > 0;

        $stmtLease->close();


        /* =================================================
           7. RELEASE UNIT SAFELY
        ================================================= */

        if (
            !$hasOtherValidBooking &&
            !$hasValidLease
        ) {

            $stmtRelease = $conn->prepare(
                "UPDATE units

                 SET status = 'available'

                 WHERE id = ?
                   AND status = 'reserved'"
            );

            if (!$stmtRelease) {
                throw new Exception(
                    'Unable to prepare unit release.'
                );
            }

            $stmtRelease->bind_param(
                "i",
                $unit_id
            );

            if (!$stmtRelease->execute()) {

                $stmtRelease->close();

                throw new Exception(
                    'Unit release failed.'
                );
            }

            $stmtRelease->close();
        }


        /* =================================================
           8. NOTIFY RESIDENT
        ================================================= */

        $notification_message =
            'Your booking request expired because the '
            . 'required advance payment was not completed '
            . 'within 24 hours of approval.';


        $notification_type =
            'booking';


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
                'Unable to prepare expiry notification.'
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
                'Expiry notification failed.'
            );
        }

        $stmtNotification->close();


        /* =================================================
           9. COMMIT THIS BOOKING
        ================================================= */

        $conn->commit();

        $processed++;


    } catch (Throwable $e) {

        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            // Avoid exposing internal details.
        }

        error_log(
            'Booking expiry error for booking '
            . $booking_id
            . ': '
            . $e->getMessage()
        );

        $failed++;
    }
}


/* =========================================================
   SIMPLE RESULT

   Useful for localhost testing.
========================================================= */

header('Content-Type: text/plain; charset=UTF-8');

echo "Booking expiry process completed.\n";
echo "Expired: " . $processed . "\n";
echo "Skipped: " . $skipped . "\n";
echo "Failed: " . $failed . "\n";