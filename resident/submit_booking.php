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
   POST ONLY
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: units.php');
    exit;
}


/* =========================================================
   GET FORM DATA
========================================================= */

$unit_id = filter_input(
    INPUT_POST,
    'unit_id',
    FILTER_VALIDATE_INT
);

$duration_months = filter_input(
    INPUT_POST,
    'duration_months',
    FILTER_VALIDATE_INT
);

$preferred_start_date = trim(
    $_POST['preferred_start_date'] ?? ''
);

$resident_note = trim(
    $_POST['resident_note'] ?? ''
);


/* =========================================================
   BASIC VALIDATION
========================================================= */

if (!$unit_id || $unit_id < 1) {
    header('Location: units.php?error=invalid_unit');
    exit;
}


/* Only 3 or 6 months allowed */

if (
    !in_array(
        $duration_months,
        [3, 6],
        true
    )
) {
    header(
        'Location: unit_details.php?id='
        . $unit_id
        . '&error=invalid_duration'
    );
    exit;
}


/* =========================================================
   VALIDATE START DATE
========================================================= */

$dateObject = DateTime::createFromFormat(
    'Y-m-d',
    $preferred_start_date
);

$dateErrors = DateTime::getLastErrors();

$dateIsValid =
    $dateObject !== false
    &&
    (
        $dateErrors === false
        ||
        (
            $dateErrors['warning_count'] === 0
            &&
            $dateErrors['error_count'] === 0
        )
    )
    &&
    $dateObject->format('Y-m-d')
        === $preferred_start_date;

if (!$dateIsValid) {

    header(
        'Location: unit_details.php?id='
        . $unit_id
        . '&error=invalid_date'
    );

    exit;
}


/* Start date cannot be in the past */

$today = new DateTime('today');

if ($dateObject < $today) {

    header(
        'Location: unit_details.php?id='
        . $unit_id
        . '&error=past_date'
    );

    exit;
}


/* =========================================================
   NOTE VALIDATION
========================================================= */

if (mb_strlen($resident_note) > 500) {

    header(
        'Location: unit_details.php?id='
        . $unit_id
        . '&error=note_too_long'
    );

    exit;
}


/* Convert empty note to NULL */

if ($resident_note === '') {
    $resident_note = null;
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
        "SELECT id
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

    $stmtResident->close();


    /* =====================================================
       2. PREVENT DUPLICATE ACTIVE BOOKING PROCESS
    ===================================================== */

    $stmtExisting = $conn->prepare(
        "SELECT id
         FROM bookings
         WHERE resident_id = ?
           AND status IN (
               'pending',
               'awaiting_advance',
               'confirmed'
           )
         LIMIT 1
         FOR UPDATE"
    );

    if (!$stmtExisting) {
        throw new Exception(
            'Unable to verify existing bookings.'
        );
    }

    $stmtExisting->bind_param(
        "i",
        $resident_id
    );

    $stmtExisting->execute();

    $existingResult =
        $stmtExisting->get_result();

    if ($existingResult->num_rows > 0) {

        $stmtExisting->close();

        $conn->rollback();

        header(
            'Location: bookings.php?error=active_booking'
        );

        exit;
    }

    $stmtExisting->close();


    /* =====================================================
       3. LOCK AND RECHECK UNIT

       Important:
       Never trust the old page display.
       Unit may have changed meanwhile.
    ===================================================== */

    $stmtUnit = $conn->prepare(
        "SELECT
            id,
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

        $conn->rollback();

        header(
            'Location: units.php?error=unit_not_found'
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
            'Location: units.php?error=unit_unavailable'
        );

        exit;
    }


    /* =====================================================
       4. PREVENT DUPLICATE PENDING REQUEST
       FOR SAME UNIT

       Because unit stays available during admin review.
    ===================================================== */

    $stmtSameUnit = $conn->prepare(
        "SELECT id
         FROM bookings
         WHERE resident_id = ?
           AND unit_id = ?
           AND status = 'pending'
         LIMIT 1
         FOR UPDATE"
    );

    if (!$stmtSameUnit) {
        throw new Exception(
            'Unable to verify duplicate request.'
        );
    }

    $stmtSameUnit->bind_param(
        "ii",
        $resident_id,
        $unit_id
    );

    $stmtSameUnit->execute();

    $sameUnitResult =
        $stmtSameUnit->get_result();

    if ($sameUnitResult->num_rows > 0) {

        $stmtSameUnit->close();

        $conn->rollback();

        header(
            'Location: bookings.php?error=duplicate_request'
        );

        exit;
    }

    $stmtSameUnit->close();


    /* =====================================================
       5. SERVER-SIDE FINANCIAL CALCULATION

       Never trust amount from browser.
    ===================================================== */

    $monthly_rent =
        round(
            (float) $unit['rent_amount'],
            2
        );

    $advance_amount =
        round(
            $monthly_rent * 0.50,
            2
        );


    /* =====================================================
       6. INSERT BOOKING REQUEST

       Important:
       - status = pending
       - approval fields remain NULL
       - payment deadline remains NULL
       - unit remains available
    ===================================================== */

    $stmtInsert = $conn->prepare(
        "INSERT INTO bookings (
            resident_id,
            unit_id,
            duration_months,
            preferred_start_date,
            monthly_rent,
            advance_amount,
            status,
            resident_note
         )
         VALUES (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            'pending',
            ?
         )"
    );

    if (!$stmtInsert) {
        throw new Exception(
            'Unable to create booking request.'
        );
    }


    $stmtInsert->bind_param(
        "iiisdds",
        $resident_id,
        $unit_id,
        $duration_months,
        $preferred_start_date,
        $monthly_rent,
        $advance_amount,
        $resident_note
    );


    if (!$stmtInsert->execute()) {

        $stmtInsert->close();

        throw new Exception(
            'Booking request could not be saved.'
        );
    }


    $booking_id =
        $stmtInsert->insert_id;

    $stmtInsert->close();


    /* =====================================================
       7. CREATE RESIDENT NOTIFICATION

       Your notifications table supports:
       booking, advance, lease, rent, bill,
       payment, complaint, maintenance, system
    ===================================================== */

    $notificationMessage =
        'Your booking request has been submitted '
        . 'successfully and is waiting for admin review.';


    $notificationType =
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
        $notificationMessage,
        $notificationType
    );


    if (!$stmtNotification->execute()) {

        $stmtNotification->close();

        throw new Exception(
            'Notification could not be created.'
        );
    }

    $stmtNotification->close();


    /* =====================================================
       8. COMMIT
    ===================================================== */

    $conn->commit();


    /* =====================================================
       9. SUCCESS REDIRECT
    ===================================================== */

    header(
        'Location: bookings.php?submitted=1&booking_id='
        . $booking_id
    );

    exit;


} catch (Throwable $e) {


    /* =====================================================
       ROLLBACK
    ===================================================== */

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Avoid exposing database details.
    }


    /* =====================================================
       LOG REAL ERROR INTERNALLY
    ===================================================== */

    error_log(
        'Booking submission error: '
        . $e->getMessage()
    );


    /* =====================================================
       SAFE USER REDIRECT
    ===================================================== */

    header(
        'Location: unit_details.php?id='
        . $unit_id
        . '&error=submission_failed'
    );

    exit;
}