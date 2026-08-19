<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($payment_id <= 0) {
    header("Location: rent_payments.php");
    exit;
}

$conn->begin_transaction();

try {

    // Get payment details
    $stmt = $conn->prepare("
        SELECT *
        FROM payments
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->bind_param("i", $payment_id);
    $stmt->execute();

    $payment = $stmt->get_result()->fetch_assoc();

    if (!$payment) {
        throw new Exception("Payment not found.");
    }

    if ($payment['status'] !== 'awaiting_cash_confirmation') {
    throw new Exception("This payment has already been processed.");
}

    // Update payment status
   $stmt = $conn->prepare("
    UPDATE payments
    SET
        status='confirmed',
        confirmed_by=?,
        confirmed_at=NOW()
    WHERE id=?
");

$stmt->bind_param(
    "ii",
    $_SESSION['user_id'],
    $payment_id
);

$stmt->execute();

    // Update rent
    $stmt = $conn->prepare("
        UPDATE rents
        SET
            status='paid',
            paid_date=NOW()
        WHERE id=?
    ");

    $stmt->bind_param("i", $payment['rent_id']);
    $stmt->execute();

    // Create receipt


    // Check if a receipt already exists
$stmt = $conn->prepare("
    SELECT id
    FROM receipts
    WHERE payment_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $payment_id);
$stmt->execute();

$receipt = $stmt->get_result()->fetch_assoc();
    if (!$receipt) {

    $receipt_no = "RCP-" . date("Ymd") . "-" . $payment_id;

    $stmt = $conn->prepare("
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
        $receipt_no
    );

    $stmt->execute();
}

    // Notify resident
    $message = "Your cash rent payment has been approved.";

    $type = "payment";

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
        $payment['resident_id'],
        $message,
        $type
    );

    $stmt->execute();

    $conn->commit();

    header("Location: rent_payments.php?approved=1");
    exit;

} catch (Exception $e) {

    $conn->rollback();

    header("Location: rent_payments.php?error=" . urlencode($e->getMessage()));
    exit;
}

