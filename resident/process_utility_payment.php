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

$resident_id = (int)$_SESSION['user_id'];


/* =========================================================
   POST ONLY
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Location: bills.php');

    exit;
}


/* =========================================================
   INPUT
========================================================= */

$bill_id = filter_input(
    INPUT_POST,
    'bill_id',
    FILTER_VALIDATE_INT
);

$payment_method =
trim($_POST['payment_method'] ?? '');


if (
    !$bill_id ||
    !in_array(
        $payment_method,
        ['online','cash'],
        true
    )
) {

    header(
        'Location: bills.php?error=invalid_request'
    );

    exit;
}


/* =========================================================
   START TRANSACTION
========================================================= */

$conn->begin_transaction();

try {


/* =========================================================
   VERIFY BILL
========================================================= */

$stmt = $conn->prepare(

"SELECT

id,
resident_id,
unit_id,
amount,
status,
type,
month

FROM utility_bills

WHERE
id = ?
AND resident_id = ?

LIMIT 1

FOR UPDATE"

);

if(!$stmt){

    throw new Exception(
        'Unable to load bill.'
    );
}

$stmt->bind_param(
    "ii",
    $bill_id,
    $resident_id
);

$stmt->execute();

$result =
$stmt->get_result();

if($result->num_rows !== 1){

    throw new Exception(
        'Bill not found.'
    );
}

$bill =
$result->fetch_assoc();

$stmt->close();


/* =========================================================
   STATUS CHECK
========================================================= */

if(
    $bill['status'] !== 'pending'
){

    throw new Exception(
        'Bill already paid.'
    );
}
/* =========================================================
   PAYMENT STATUS
========================================================= */

$payment_status =
    ($payment_method === 'online')
        ? 'confirmed'
        : 'awaiting_cash_confirmation';

$reference =
    strtoupper(
        uniqid('UTL')
    );


/* =========================================================
   SAVE PAYMENT
========================================================= */

$stmtPayment = $conn->prepare(

"INSERT INTO payments
(
    resident_id,
    utility_bill_id,
    amount,
    payment_type,
    payment_method,
    status,
    transaction_reference,
    paid_at
)

VALUES
(
    ?,
    ?,
    ?,
    'utility',
    ?,
    ?,
    ?,
    NOW()
)"

);

if (!$stmtPayment) {

    throw new Exception(
        'Unable to save payment.'
    );
}

$stmtPayment->bind_param(

    "iidsss",

    $resident_id,
    $bill_id,
    $bill['amount'],
    $payment_method,
    $payment_status,
    $reference

);

$stmtPayment->execute();

$payment_id =
$conn->insert_id;

$stmtPayment->close();


/* =========================================================
   ONLINE PAYMENT
========================================================= */

if ($payment_method === 'online') {

    $stmtBill = $conn->prepare(

    "UPDATE utility_bills

    SET
        status='paid',
        paid_date=NOW()

    WHERE id=?"

    );

    $stmtBill->bind_param(
        "i",
        $bill_id
    );

    $stmtBill->execute();

    $stmtBill->close();


    $receiptNumber =
        'UTR-'
        .
        date('YmdHis')
        .
        '-'
        .
        $payment_id;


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

    $stmtReceipt->bind_param(

        "is",

        $payment_id,
        $receiptNumber

    );

    $stmtReceipt->execute();

    $stmtReceipt->close();

    $message =
        ucfirst($bill['type'])
        .
        ' bill payment successful.';

} else {

    $message =
        ucfirst($bill['type'])
        .
        ' bill cash payment request submitted.';
}


/* =========================================================
   SEND NOTIFICATION
========================================================= */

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

$stmtNotify->bind_param(

    "iss",

    $resident_id,
    $message,
    $type

);

$stmtNotify->execute();

$stmtNotify->close();
/* =========================================================
   ACTIVITY LOG
========================================================= */

if (file_exists('../log_activity.php')) {

    require_once '../log_activity.php';

    if (function_exists('logActivity')) {

        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['name'],
            'resident',
            'Paid utility bill ID: ' . $bill_id .
            ' using ' . ucfirst($payment_method),
            'Utility Bills'
        );
    }
}


/* =========================================================
   COMMIT
========================================================= */

$conn->commit();


if ($payment_method === 'online') {

    header(
        'Location: utility_payment_success.php?payment_id='
        . $payment_id
    );

} else {

    header(
        'Location: bills.php?cash_request=1'
    );
}

exit;

} catch (Throwable $e) {

    $conn->rollback();

    error_log(
        'Utility payment error: ' .
        $e->getMessage()
    );

    header(
        'Location: bills.php?error=payment_failed'
    );

    exit;
}