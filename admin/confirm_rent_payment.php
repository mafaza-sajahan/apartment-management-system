<?php
session_start();

require '../db.php';
require '../log_activity.php';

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
   GET RENT ID
========================================================= */

$rent_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$rent_id || $rent_id < 1) {

    header(
        'Location: rents.php?error=invalid_rent'
    );

    exit;
}


/* =========================================================
   START TRANSACTION
========================================================= */

$conn->begin_transaction();

try {


/* =========================================================
   VERIFY RENT & PAYMENT
========================================================= */

$stmt = $conn->prepare(

"SELECT

r.id,
r.resident_id,
r.amount,
r.status,

p.id AS payment_id,
p.status AS payment_status,

u.unit_number

FROM rents r

INNER JOIN payments p
ON p.rent_id = r.id

INNER JOIN units u
ON u.id = r.unit_id

WHERE r.id = ?

LIMIT 1

FOR UPDATE"

);

if (!$stmt) {
    throw new Exception(
        'Unable to load rent.'
    );
}

$stmt->bind_param(
    "i",
    $rent_id
);

$stmt->execute();

$result =
$stmt->get_result();

if ($result->num_rows !== 1) {

    throw new Exception(
        'Rent not found.'
    );
}

$rent =
$result->fetch_assoc();

$stmt->close();


/* =========================================================
   CHECK STATUS
========================================================= */

if (
    $rent['payment_status']
    !==
    'awaiting_cash_confirmation'
) {

    throw new Exception(
        'Cash payment already processed.'
    );
}
/* =========================================================
   UPDATE PAYMENT STATUS
========================================================= */

$stmtPayment = $conn->prepare(

"UPDATE payments

SET
    status = 'confirmed',
    paid_at = NOW()

WHERE id = ?"

);

if (!$stmtPayment) {
    throw new Exception(
        'Unable to update payment.'
    );
}

$stmtPayment->bind_param(
    "i",
    $rent['payment_id']
);

$stmtPayment->execute();

$stmtPayment->close();


/* =========================================================
   UPDATE RENT
========================================================= */

$stmtRent = $conn->prepare(

"UPDATE rents

SET
    status = 'paid',
    paid_date = NOW()

WHERE id = ?"

);

if (!$stmtRent) {
    throw new Exception(
        'Unable to update rent.'
    );
}

$stmtRent->bind_param(
    "i",
    $rent_id
);

$stmtRent->execute();

$stmtRent->close();


/* =========================================================
   CREATE RECEIPT
========================================================= */

$receiptNumber =
'RCP-' .
date('YmdHis') .
'-' .
$rent_id;

$stmtReceipt = $conn->prepare(

"INSERT INTO receipts
(
    payment_id,
    receipt_number
)

VALUES
(
    ?,
    ?
)"

);

if (!$stmtReceipt) {
    throw new Exception(
        'Unable to create receipt.'
    );
}

$stmtReceipt->bind_param(
    "is",
    $rent['payment_id'],
    $receiptNumber
);

$stmtReceipt->execute();

$stmtReceipt->close();


/* =========================================================
   SEND NOTIFICATION
========================================================= */

$message =
'Your cash rent payment for Unit ' .
$rent['unit_number'] .
' has been confirmed successfully.';

$type = 'payment';

$stmtNotify = $conn->prepare(

"INSERT INTO notifications
(
    user_id,
    message,
    type,
    is_read
)

VALUES
(
    ?,
    ?,
    ?,
    0
)"

);

if (!$stmtNotify) {
    throw new Exception(
        'Unable to send notification.'
    );
}

$stmtNotify->bind_param(
    "iss",
    $rent['resident_id'],
    $message,
    $type
);

$stmtNotify->execute();

$stmtNotify->close();
/* =========================================================
   ACTIVITY LOG
========================================================= */

logActivity(
    $conn,
    $_SESSION['user_id'],
    $_SESSION['name'],
    'admin',
    'Confirmed cash rent payment for Rent ID: ' . $rent_id,
    'Rent Payments'
);


/* =========================================================
   COMMIT
========================================================= */

$conn->commit();


header(
    'Location: rents.php?cash_confirmed=1'
);

exit;


} catch (Throwable $e) {


    $conn->rollback();


    error_log(
        'Cash rent confirmation error: '
        . $e->getMessage()
    );


    header(
        'Location: rents.php?error=cash_confirmation_failed'
    );

    exit;
}