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
        WHERE id=?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->bind_param("i", $payment_id);
    $stmt->execute();

    $payment = $stmt->get_result()->fetch_assoc();

    if (!$payment) {
        throw new Exception("Payment not found.");
    }

    // Reject payment
    $stmt = $conn->prepare("
        UPDATE payments
        SET status='rejected'
        WHERE id=?
    ");

    $stmt->bind_param("i", $payment_id);
    $stmt->execute();

    // Notify resident
    $message = "Your cash rent payment request has been rejected.";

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

    header("Location: rent_payments.php?rejected=1");
    exit;

} catch (Exception $e) {

    $conn->rollback();

    header("Location: rent_payments.php?error=" . urlencode($e->getMessage()));
    exit;
}

