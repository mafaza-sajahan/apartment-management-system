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

$admin_id = (int)$_SESSION['user_id'];


/* =========================================================
   GET BILL ID
========================================================= */

$bill_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$bill_id || $bill_id < 1) {

    header(
        'Location: utilities.php?error=invalid_bill'
    );

    exit;
}


/* =========================================================
   START TRANSACTION
========================================================= */

$conn->begin_transaction();

try {


/* =========================================================
   LOAD BILL & PAYMENT
========================================================= */

$stmt = $conn->prepare(

"SELECT

u.id,
u.resident_id,
u.type,
u.amount,
u.month,
u.status,

p.id AS payment_id,
p.status AS payment_status,

un.unit_number

FROM utility_bills u

INNER JOIN payments p
ON p.utility_bill_id = u.id

INNER JOIN units un
ON un.id = u.unit_id

WHERE u.id = ?

LIMIT 1

FOR UPDATE"

);

if(!$stmt){

    throw new Exception(
        'Unable to load utility bill.'
    );
}

$stmt->bind_param(
    "i",
    $bill_id
);

$stmt->execute();

$result =
$stmt->get_result();

if($result->num_rows !== 1){

    throw new Exception(
        'Utility bill not found.'
    );
}

$bill =
$result->fetch_assoc();

$stmt->close();


/* =========================================================
   VERIFY STATUS
========================================================= */

if(
    $bill['payment_status']
    !==
    'awaiting_cash_confirmation'
){

    throw new Exception(
        'Payment already processed.'
    );
}
/* =========================================================
   UPDATE PAYMENT
========================================================= */

$stmtPayment = $conn->prepare(

"UPDATE payments

SET
    status = 'paid',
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
    $bill['payment_id']
);

$stmtPayment->execute();

$stmtPayment->close();


/* =========================================================
   UPDATE UTILITY BILL
========================================================= */

$stmtBill = $conn->prepare(

"UPDATE utility_bills

SET
    status = 'paid',
    paid_date = NOW()

WHERE id = ?"

);

if (!$stmtBill) {

    throw new Exception(
        'Unable to update utility bill.'
    );
}

$stmtBill->bind_param(
    "i",
    $bill_id
);

$stmtBill->execute();

$stmtBill->close();


/* =========================================================
   CREATE RECEIPT
========================================================= */

$receiptNumber =
'UTR-' .
date('YmdHis') .
'-' .
$bill_id;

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
    $bill['payment_id'],
    $receiptNumber
);

$stmtReceipt->execute();

$stmtReceipt->close();


/* =========================================================
   SEND NOTIFICATION
========================================================= */

$message =
'Your ' .
ucfirst($bill['type']) .
' bill payment for Unit ' .
$bill['unit_number'] .
' has been confirmed successfully.';

$type = 'utility';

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
    $bill['resident_id'],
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
    'Confirmed utility bill cash payment. Bill ID: ' . $bill_id,
    'Utility Bills'
);


/* =========================================================
   COMMIT TRANSACTION
========================================================= */

$conn->commit();


header(
    'Location: utilities.php?utility_confirmed=1'
);

exit;


} catch (Throwable $e) {


    $conn->rollback();


    error_log(
        'Utility payment confirmation error: ' .
        $e->getMessage()
    );


    header(
        'Location: utilities.php?error=utility_confirmation_failed'
    );

    exit;
}