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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: parking.php');
    exit;
}

$resident_id = (int)$_SESSION['user_id'];
$action = trim($_POST['action'] ?? 'request');
$note = trim($_POST['note'] ?? '');

$conn->begin_transaction();

try {

    /* =====================================================
       CANCEL A PENDING REQUEST
    ===================================================== */

    if ($action === 'cancel') {

        $stmt = $conn->prepare("
            UPDATE parking_requests
            SET status = 'cancelled'
            WHERE resident_id = ?
            AND status = 'pending'
        ");

        $stmt->bind_param("i", $resident_id);
        $stmt->execute();
        $stmt->close();

        $conn->commit();

        header('Location: parking.php?cancelled=1');
        exit;
    }

    /* =====================================================
       SUBMIT A NEW REQUEST
    ===================================================== */

    // Must not already have a slot assigned
    $stmt = $conn->prepare("
        SELECT id FROM parking
        WHERE resident_id = ? AND status = 'assigned'
        LIMIT 1
    ");
    $stmt->bind_param("i", $resident_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->close();
        throw new Exception("You already have a parking slot assigned.");
    }
    $stmt->close();

    // Must not already have a pending request
    $stmt = $conn->prepare("
        SELECT id FROM parking_requests
        WHERE resident_id = ? AND status = 'pending'
        LIMIT 1
    ");
    $stmt->bind_param("i", $resident_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->close();
        throw new Exception("You already have a pending parking request.");
    }
    $stmt->close();

    // Get resident's unit (for admin's reference)
    $stmt = $conn->prepare("SELECT unit_id FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $resident_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $unit_id = ($user && $user['unit_id']) ? (int)$user['unit_id'] : null;

    $stmt = $conn->prepare("
        INSERT INTO parking_requests
        (resident_id, unit_id, note, status)
        VALUES (?, ?, ?, 'pending')
    ");
    $stmt->bind_param("iis", $resident_id, $unit_id, $note);
    $stmt->execute();
    $stmt->close();

    /* =====================================================
       NOTIFY ADMIN
    ===================================================== */

    $admin_id = null;
    $adminResult = $conn->query("SELECT id FROM users WHERE role='admin' ORDER BY id ASC LIMIT 1");
    if ($adminResult && $adminRow = $adminResult->fetch_assoc()) {
        $admin_id = (int)$adminRow['id'];
    }

    if ($admin_id) {
        $message = "New parking slot request submitted by " . $_SESSION['name'] . ".";
        $type = "system";

        $stmt = $conn->prepare("
            INSERT INTO notifications (user_id, message, type, is_read)
            VALUES (?, ?, ?, 0)
        ");
        $stmt->bind_param("iss", $admin_id, $message, $type);
        $stmt->execute();
        $stmt->close();
    }

    if (file_exists('../log_activity.php')) {
        require_once '../log_activity.php';
        if (function_exists('logActivity')) {
            logActivity(
                $conn,
                $resident_id,
                $_SESSION['name'],
                'resident',
                'Requested a parking slot',
                'Parking'
            );
        }
    }

    $conn->commit();

    header('Location: parking.php?requested=1');
    exit;

} catch (Throwable $e) {

    $conn->rollback();

    error_log('Parking request error: ' . $e->getMessage());

    header('Location: parking.php?error=' . urlencode($e->getMessage()));
    exit;
}