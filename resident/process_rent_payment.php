<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') {
    header("Location: ../login.php");
    exit;
}

$conn->begin_transaction();

try {

    $resident_id = (int)$_SESSION['user_id'];

    $rent_id = filter_input(INPUT_POST, 'rent_id', FILTER_VALIDATE_INT);

if (!$rent_id) {
    $rent_id = filter_input(INPUT_GET, 'rent_id', FILTER_VALIDATE_INT);
}

    $payment_method = $_POST['payment_method'] ?? '';

    if(!$rent_id){
        throw new Exception("Invalid rent.");
    }

    if(!in_array($payment_method,['online','cash'])){
        throw new Exception("Invalid payment method.");
    }

    $stmt=$conn->prepare("
        SELECT *
        FROM rents
        WHERE id=?
        AND resident_id=?
        AND status='pending'
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->bind_param("ii",$rent_id,$resident_id);
    $stmt->execute();

    $rent=$stmt->get_result()->fetch_assoc();

    if(!$rent){
        throw new Exception("Rent not found.");
    }

    /* ==========================================
   CHECK FOR EXISTING PAYMENT
========================================== */

$check = $conn->prepare("
    SELECT id
    FROM payments
    WHERE rent_id = ?
    AND status IN (
        'awaiting_cash_confirmation',
        'confirmed'
    )
    LIMIT 1
");

$check->bind_param("i", $rent_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    throw new Exception("Payment for this rent has already been submitted.");
}

    $payment_status =
        ($payment_method=='online')
        ? 'confirmed'
        : 'awaiting_cash_confirmation';

    $reference =
        strtoupper(uniqid("RNT"));



    $payment_type='rent';

    $booking_id=null;
    $stmt = $conn->prepare("
INSERT INTO payments
(
    resident_id,
    booking_id,
    rent_id,
    amount,
    payment_type,
    payment_method,
    status,
    transaction_reference,
    paid_at
)
VALUES
(
    ?,?,?,?,?,?,?,?,NOW()
)
");

    $stmt->bind_param(
        "iiidssss",
        $resident_id,
        $booking_id,
        $rent_id,
        $rent['amount'],
        $payment_type,
        $payment_method,
        $payment_status,
        $reference
    );

    $stmt->execute();

    $payment_id=$conn->insert_id;

    if($payment_method=='online'){

        $stmt=$conn->prepare("
            UPDATE rents
            SET
            status='paid',
            paid_date=NOW()
            WHERE id=?
        ");

        $stmt->bind_param("i",$rent_id);
        $stmt->execute();

        $receipt="RCP-".date("Ymd")."-".$payment_id;

        $stmt=$conn->prepare("
            INSERT INTO receipts
            (
                payment_id,
                receipt_number
            )
            VALUES
            (?,?)
        ");

        $stmt->bind_param(
            "is",
            $payment_id,
            $receipt
        );

        $stmt->execute();
        

        $message="Monthly rent payment successful.";

    }else{

    // Update rent status to waiting for admin approval
    $stmt = $conn->prepare("
        UPDATE rents
        SET status='awaiting_cash_confirmation'
        WHERE id=?
    ");

    $stmt->bind_param("i", $rent_id);
    $stmt->execute();

    $message = "Cash payment request submitted. Please wait for admin approval.";

}
    $type="payment";

    $stmt=$conn->prepare("
        INSERT INTO notifications
        (
            user_id,
            message,
            type,
            is_read
        )
        VALUES
        (?,?,?,0)
    ");

    $stmt->bind_param(
        "iss",
        $resident_id,
        $message,
        $type
    );

    $stmt->execute();

    // Notify admin if cash payment is selected
if($payment_method=='cash'){

    $admin_id = 2; // Change if your admin has a different ID

    $admin_message = "New cash rent payment request submitted by resident.";

    $admin_type = "payment";

    $stmt = $conn->prepare("
        INSERT INTO notifications
        (
            user_id,
            message,
            type,
            is_read
        )
        VALUES
        (?,?,?,0)
    ");

    $stmt->bind_param(
        "iss",
        $admin_id,
        $admin_message,
        $admin_type
    );

    $stmt->execute();
}

    $conn->commit();

    if($payment_method=='online'){
        header("Location: rent_payment_success.php?payment_id=".$payment_id);
    }else{
        header("Location: rent.php?cash_request=1");
    }

    exit;

}catch(Throwable $e){

    $conn->rollback();

    header("Location: rent.php?error=".urlencode($e->getMessage()));
    exit;
}
