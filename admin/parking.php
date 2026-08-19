<?php
session_start();

require '../db.php';
require '../log_activity.php';

/* =========================================================
   ACCESS CONTROL
========================================================= */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$success = "";
$error = "";


/* =========================================================
   ASSIGN PARKING
========================================================= */
if (isset($_POST['assign_parking'])) {

    $slot_id = (int)($_POST['slot_id'] ?? 0);
    $resident_id = (int)($_POST['resident_id'] ?? 0);

    if ($slot_id <= 0 || $resident_id <= 0) {

        $error = "Please select both a parking slot and resident.";

    } else {

        /* Check selected slot exists and is available */
        $slotCheck = $conn->prepare("
            SELECT id
            FROM parking
            WHERE id = ?
              AND status = 'available'
              AND resident_id IS NULL
            LIMIT 1
        ");

        $slotCheck->bind_param("i", $slot_id);
        $slotCheck->execute();
        $slotCheck->store_result();


        /* Check resident exists, active, and has a unit */
        $residentCheck = $conn->prepare("
            SELECT id
            FROM users
            WHERE id = ?
              AND role = 'resident'
              AND status = 'active'
              AND unit_id IS NOT NULL
            LIMIT 1
        ");

        $residentCheck->bind_param("i", $resident_id);
        $residentCheck->execute();
        $residentCheck->store_result();


        /* Prevent duplicate parking assignment */
        $parkingCheck = $conn->prepare("
            SELECT id
            FROM parking
            WHERE resident_id = ?
              AND status = 'assigned'
            LIMIT 1
        ");

        $parkingCheck->bind_param("i", $resident_id);
        $parkingCheck->execute();
        $parkingCheck->store_result();


        if ($slotCheck->num_rows === 0) {

            $error = "Selected parking slot is no longer available.";

        } elseif ($residentCheck->num_rows === 0) {

            $error = "Selected resident is inactive or does not have an assigned unit.";

        } elseif ($parkingCheck->num_rows > 0) {

            $error = "This resident already has a parking slot assigned.";

        } else {

            $stmt = $conn->prepare("
                UPDATE parking
                SET resident_id = ?,
                    status = 'assigned'
                WHERE id = ?
                  AND status = 'available'
            ");

            $stmt->bind_param(
                "ii",
                $resident_id,
                $slot_id
            );

            if ($stmt->execute() && $stmt->affected_rows > 0) {

                logActivity(
                    $conn,
                    $_SESSION['user_id'],
                    $_SESSION['name'],
                    'admin',
                    "Assigned parking slot to resident",
                    'Parking'
                );

                header("Location: parking.php?assigned=1");
                exit;

            } else {

                $error = "Unable to assign parking slot. Please try again.";
            }
        }
    }
}


/* =========================================================
   APPROVE PARKING REQUEST (assign a slot to the requester)
========================================================= */
if (isset($_POST['approve_request'])) {

    $request_id = (int)($_POST['request_id'] ?? 0);
    $slot_id = (int)($_POST['slot_id'] ?? 0);

    if ($request_id <= 0 || $slot_id <= 0) {

        $error = "Please select a parking slot to assign.";

    } else {

        $conn->begin_transaction();

        try {

            $stmt = $conn->prepare("
                SELECT id, resident_id, status
                FROM parking_requests
                WHERE id = ? AND status = 'pending'
                LIMIT 1
                FOR UPDATE
            ");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$request) {
                throw new Exception("Request not found or already handled.");
            }

            $resident_id = (int)$request['resident_id'];

            // Slot must be available
            $stmt = $conn->prepare("
                SELECT id FROM parking
                WHERE id = ? AND status = 'available' AND resident_id IS NULL
                LIMIT 1
                FOR UPDATE
            ");
            $stmt->bind_param("i", $slot_id);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 0) {
                $stmt->close();
                throw new Exception("Selected parking slot is no longer available.");
            }
            $stmt->close();

            // Resident must not already have a slot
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
                throw new Exception("This resident already has a parking slot assigned.");
            }
            $stmt->close();

            // Assign the slot
            $stmt = $conn->prepare("
                UPDATE parking
                SET resident_id = ?, status = 'assigned'
                WHERE id = ? AND status = 'available'
            ");
            $stmt->bind_param("ii", $resident_id, $slot_id);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                $stmt->close();
                throw new Exception("Unable to assign parking slot. Please try again.");
            }
            $stmt->close();

            // Mark the request approved
            $stmt = $conn->prepare("
                UPDATE parking_requests
                SET status = 'approved',
                    assigned_slot_id = ?,
                    handled_by = ?,
                    handled_at = NOW()
                WHERE id = ?
            ");
            $stmt->bind_param("iii", $slot_id, $_SESSION['user_id'], $request_id);
            $stmt->execute();
            $stmt->close();

            // Notify resident
            $message = "Your parking slot request has been approved.";
            $type = "system";
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, message, type, is_read)
                VALUES (?, ?, ?, 0)
            ");
            $stmt->bind_param("iss", $resident_id, $message, $type);
            $stmt->execute();
            $stmt->close();

            logActivity(
                $conn,
                $_SESSION['user_id'],
                $_SESSION['name'],
                'admin',
                "Approved parking request and assigned a slot",
                'Parking'
            );

            $conn->commit();

            header("Location: parking.php?request_approved=1");
            exit;

        } catch (Throwable $e) {

            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}


/* =========================================================
   REJECT PARKING REQUEST
========================================================= */
if (isset($_POST['reject_request'])) {

    $request_id = (int)($_POST['request_id'] ?? 0);
    $reason = trim($_POST['admin_reply'] ?? '');

    if ($request_id <= 0) {

        $error = "Invalid request.";

    } else {

        $conn->begin_transaction();

        try {

            $stmt = $conn->prepare("
                SELECT id, resident_id
                FROM parking_requests
                WHERE id = ? AND status = 'pending'
                LIMIT 1
                FOR UPDATE
            ");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$request) {
                throw new Exception("Request not found or already handled.");
            }

            $stmt = $conn->prepare("
                UPDATE parking_requests
                SET status = 'rejected',
                    admin_reply = ?,
                    handled_by = ?,
                    handled_at = NOW()
                WHERE id = ?
            ");
            $stmt->bind_param("sii", $reason, $_SESSION['user_id'], $request_id);
            $stmt->execute();
            $stmt->close();

            $message = "Your parking slot request was declined." . ($reason !== '' ? " Reason: $reason" : "");
            $type = "system";
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, message, type, is_read)
                VALUES (?, ?, ?, 0)
            ");
            $stmt->bind_param("iss", $request['resident_id'], $message, $type);
            $stmt->execute();
            $stmt->close();

            logActivity(
                $conn,
                $_SESSION['user_id'],
                $_SESSION['name'],
                'admin',
                "Rejected parking request",
                'Parking'
            );

            $conn->commit();

            header("Location: parking.php?request_rejected=1");
            exit;

        } catch (Throwable $e) {

            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}


/* =========================================================
   UNASSIGN PARKING
========================================================= */
if (isset($_GET['unassign'])) {

    $slot_id = (int)$_GET['unassign'];

    if ($slot_id <= 0) {
        header("Location: parking.php?unassign_error=1");
        exit;
    }

    /* Get slot information for activity log */
    $slotStmt = $conn->prepare("
        SELECT slot_number
        FROM parking
        WHERE id = ?
        LIMIT 1
    ");

    $slotStmt->bind_param("i", $slot_id);
    $slotStmt->execute();

    $slotResult = $slotStmt->get_result();
    $slotData = $slotResult->fetch_assoc();

    if (!$slotData) {
        header("Location: parking.php?unassign_error=1");
        exit;
    }

    $slot_number = $slotData['slot_number'];

    $stmt = $conn->prepare("
        UPDATE parking
        SET resident_id = NULL,
            status = 'available'
        WHERE id = ?
    ");

    $stmt->bind_param("i", $slot_id);

    if ($stmt->execute()) {

        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['name'],
            'admin',
            "Unassigned parking slot: $slot_number",
            'Parking'
        );

        header("Location: parking.php?unassigned=1");
        exit;

    } else {

        header("Location: parking.php?unassign_error=1");
        exit;
    }
}


/* =========================================================
   GET PENDING PARKING REQUESTS
========================================================= */
$pending_requests = $conn->query("
    SELECT
        pr.id,
        pr.resident_id,
        pr.note,
        pr.created_at,
        users.name AS resident_name,
        units.unit_number
    FROM parking_requests pr
    LEFT JOIN users ON pr.resident_id = users.id
    LEFT JOIN units ON pr.unit_id = units.id
    WHERE pr.status = 'pending'
    ORDER BY pr.created_at ASC
");


/* =========================================================
   GET ALL PARKING SLOTS
========================================================= */
$slots = $conn->query("
    SELECT
        parking.*,
        users.name AS resident_name,
        units.unit_number
    FROM parking
    LEFT JOIN users
        ON parking.resident_id = users.id
    LEFT JOIN units
        ON users.unit_id = units.id
    ORDER BY
        CAST(
            SUBSTRING(parking.slot_number, 2)
            AS UNSIGNED
        ) ASC
");


/* =========================================================
   SUMMARY COUNTS
========================================================= */
$total_slots = 0;
$available = 0;
$assigned = 0;

$countResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(
            CASE
                WHEN status = 'available'
                THEN 1 ELSE 0
            END
        ) AS available_count,
        SUM(
            CASE
                WHEN status = 'assigned'
                THEN 1 ELSE 0
            END
        ) AS assigned_count
    FROM parking
");

if ($countResult) {

    $counts = $countResult->fetch_assoc();

    $total_slots =
        (int)($counts['total'] ?? 0);

    $available =
        (int)($counts['available_count'] ?? 0);

    $assigned =
        (int)($counts['assigned_count'] ?? 0);
}


/* =========================================================
   ACTIVE RESIDENTS WITHOUT PARKING
========================================================= */
$all_residents = $conn->query("
    SELECT
        users.id,
        users.name,
        units.unit_number
    FROM users
    INNER JOIN units
        ON users.unit_id = units.id
    WHERE users.role = 'resident'
      AND users.status = 'active'
      AND users.unit_id IS NOT NULL
      AND NOT EXISTS (
          SELECT 1
          FROM parking
          WHERE parking.resident_id = users.id
            AND parking.status = 'assigned'
      )
    ORDER BY users.name ASC
");


/* =========================================================
   AVAILABLE PARKING SLOTS
========================================================= */
$available_slots = $conn->query("
    SELECT *
    FROM parking
    WHERE status = 'available'
      AND resident_id IS NULL
    ORDER BY
        CAST(
            SUBSTRING(slot_number, 2)
            AS UNSIGNED
        ) ASC
");


/* =========================================================
   ADMIN DETAILS
========================================================= */
$admin_name =
    $_SESSION['name'] ?? 'Admin';

$admin_initial =
    strtoupper(substr($admin_name, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Parking Management - Apartment Hub
    </title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <style>
    /* =========================================================
       PARKING MANAGEMENT
       Peacock       #102F30
       Deep Sage     #627460
       Vanilla Latte #B3A692
       Snow White    #FAF9F7
    ========================================================= */

    :root {
        --park-peacock: #102F30;
        --park-peacock-soft: #183F40;

        --park-sage: #627460;
        --park-sage-dark: #4F6150;
        --park-sage-light: #DDE5DC;
        --park-sage-soft: #EEF3ED;

        --park-latte: #B3A692;
        --park-latte-light: #EAE4DB;
        --park-latte-soft: #F3EFE9;

        --park-snow: #FAF9F7;
        --park-page: #F5F3EF;

        --park-border: #DDD7CE;

        --park-text: #102F30;
        --park-text-medium: #596762;
        --park-text-light: #8A918C;

        --park-danger: #A8574F;
        --park-danger-dark: #914941;

        --park-shadow:
            0 5px 18px rgba(16, 47, 48, 0.055);

        --park-shadow-hover:
            0 14px 34px rgba(16, 47, 48, 0.11);
    }


    body {
        background:
            linear-gradient(
                135deg,
                #F5F3EF 0%,
                #FAF9F7 55%,
                #F2EFEA 100%
            );

        color: var(--park-text);
    }


    /* =========================================================
       TOPBAR
    ========================================================= */

    .parking-topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;

        min-width: 0;
    }

    .parking-page-title {
        margin: 0;

        display: flex;
        align-items: center;
        gap: 9px;

        color: var(--park-peacock);

        font-size: 18px;
        font-weight: 750;
    }

    .parking-page-title i {
        color: var(--park-sage);
    }

    .parking-admin-name {
        color: var(--park-peacock);

        font-size: 13px;
        font-weight: 700;
    }

    .parking-admin-role {
        margin-top: 1px;

        color: var(--park-text-light);

        font-size: 11px;
    }


    /* =========================================================
       PAGE
    ========================================================= */

    .parking-page {
        padding: 28px;
    }

    .page-heading {
        margin-bottom: 24px;
    }

    .page-heading h1 {
        margin: 0 0 5px;

        color: var(--park-peacock);

        font-size: 25px;
        font-weight: 800;

        letter-spacing: -0.45px;
    }

    .page-heading p {
        margin: 0;

        color: var(--park-text-medium);

        font-size: 13px;
    }


    /* =========================================================
       ALERTS
    ========================================================= */

    .parking-alert {
        margin-bottom: 18px;

        padding: 13px 16px;

        display: flex;
        align-items: center;
        gap: 10px;

        border-radius: 12px;

        font-size: 13px;
        font-weight: 650;
    }

    .parking-alert.success {
        background: var(--park-sage-soft);

        color: var(--park-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .parking-alert.warning {
        background: var(--park-latte-soft);

        color: #746653;

        border: 1px solid #DDD1C1;
    }

    .parking-alert.error {
        background: #F5E4E1;

        color: var(--park-danger-dark);

        border: 1px solid #E7C5C0;
    }


    /* =========================================================
       SUMMARY CARDS
    ========================================================= */

    .summary-card {
        height: 100%;

        padding: 18px;

        display: flex;
        align-items: center;
        gap: 14px;

        background:
            linear-gradient(
                145deg,
                #FAF9F7 0%,
                #F8F6F2 100%
            );

        border: 1px solid var(--park-border);

        border-radius: 16px;

        box-shadow: var(--park-shadow);

        transition:
            transform 0.22s ease,
            box-shadow 0.22s ease;
    }

    .summary-card:hover {
        transform: translateY(-3px);

        box-shadow: var(--park-shadow-hover);
    }

    .summary-icon {
        width: 46px;
        height: 46px;

        min-width: 46px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 13px;

        font-size: 19px;
    }

    .summary-icon.total {
        background: var(--park-latte-soft);
        color: #887864;
    }

    .summary-icon.available {
        background: var(--park-sage-light);
        color: var(--park-sage-dark);
    }

    .summary-icon.assigned {
        background: #E2EEEB;
        color: #527B78;
    }

    .summary-label {
        color: var(--park-text-light);

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.65px;
    }

    .summary-value {
        margin-top: 2px;

        color: var(--park-peacock);

        font-size: 22px;
        font-weight: 850;
    }


    /* =========================================================
       PANELS
    ========================================================= */

    .parking-panel {
        height: 100%;

        background:
            linear-gradient(
                145deg,
                #FAF9F7 0%,
                #F8F6F2 100%
            );

        border: 1px solid var(--park-border);

        border-radius: 18px;

        box-shadow: var(--park-shadow);

        overflow: hidden;
    }

    .parking-panel-body {
        padding: 24px;
    }

    .panel-heading {
        margin-bottom: 21px;

        display: flex;
        align-items: center;
        gap: 10px;
    }

    .panel-heading-icon {
        width: 36px;
        height: 36px;

        min-width: 36px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background: var(--park-sage-soft);

        color: var(--park-sage-dark);

        font-size: 15px;
    }

    .panel-heading h2 {
        margin: 0;

        color: var(--park-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .panel-heading p {
        margin: 2px 0 0;

        color: var(--park-text-light);

        font-size: 10px;
    }


    /* =========================================================
       FORM
    ========================================================= */

    .parking-form-label {
        margin-bottom: 7px;

        color: var(--park-text-medium);

        font-size: 12px;
        font-weight: 700;
    }

    .parking-form-label i {
        margin-right: 5px;

        color: var(--park-sage);
    }

    .parking-select {
        min-height: 44px;

        border: 1px solid var(--park-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--park-peacock);

        font-size: 13px;

        box-shadow: none !important;
    }

    .parking-select:focus {
        border-color: var(--park-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.13)
            !important;
    }


    /* =========================================================
       INFO NOTE
    ========================================================= */

    .parking-note {
        margin-bottom: 18px;

        padding: 11px 13px;

        display: flex;
        align-items: flex-start;
        gap: 9px;

        border-radius: 10px;

        background: var(--park-latte-soft);

        border: 1px solid #DDD1C1;

        color: #6F6252;

        font-size: 11px;

        line-height: 1.5;
    }

    .parking-note i {
        margin-top: 1px;

        color: #897864;
    }


    /* =========================================================
       PRIMARY BUTTON
    ========================================================= */

    .btn-parking-primary {
        min-height: 44px;

        border: none;

        border-radius: 10px;

        background:
            linear-gradient(
                135deg,
                var(--park-sage),
                var(--park-sage-dark)
            );

        color: #FFFFFF;

        font-size: 13px;
        font-weight: 750;

        box-shadow:
            0 7px 16px rgba(98, 116, 96, 0.18);

        transition:
            transform 0.18s ease,
            box-shadow 0.18s ease;
    }

    .btn-parking-primary:hover {
        color: #FFFFFF;

        transform: translateY(-1px);

        box-shadow:
            0 10px 20px rgba(98, 116, 96, 0.24);
    }


    /* =========================================================
       SLOT LIST HEADER
    ========================================================= */

    .slot-list-header {
        margin-bottom: 20px;

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 14px;
    }

    .slot-list-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .slot-list-icon {
        width: 36px;
        height: 36px;

        min-width: 36px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background: var(--park-latte-soft);

        color: #897864;
    }

    .slot-list-title h2 {
        margin: 0;

        color: var(--park-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .slot-list-title span {
        margin-top: 2px;

        display: block;

        color: var(--park-text-light);

        font-size: 10px;
    }


    /* =========================================================
       PARKING SLOT CARD
    ========================================================= */

    .parking-slot-card {
        height: 100%;

        padding: 17px;

        border-radius: 14px;

        border: 1px solid var(--park-border);

        transition:
            transform 0.2s ease,
            box-shadow 0.2s ease;
    }

    .parking-slot-card:hover {
        transform: translateY(-2px);

        box-shadow:
            0 10px 24px rgba(16, 47, 48, 0.09);
    }

    .parking-slot-card.available {
        background:
            linear-gradient(
                145deg,
                var(--park-sage-soft),
                #F7F8F5
            );
    }

    .parking-slot-card.assigned {
        background:
            linear-gradient(
                145deg,
                var(--park-peacock),
                var(--park-peacock-soft)
            );

        border-color: var(--park-peacock);
    }

    .slot-card-content {
        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 12px;
    }

    .slot-main {
        min-width: 0;
    }

    .slot-number {
        display: flex;
        align-items: center;
        gap: 8px;

        font-size: 19px;
        font-weight: 850;
    }

    .parking-slot-card.available .slot-number {
        color: var(--park-peacock);
    }

    .parking-slot-card.assigned .slot-number {
        color: #FFFFFF;
    }

    .slot-number i {
        font-size: 17px;
    }

    .slot-resident {
        margin-top: 7px;

        color: #E8ECE8;

        font-size: 12px;
        font-weight: 650;

        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .slot-unit {
        margin-top: 2px;

        color: #B9C8C4;

        font-size: 10px;
    }

    .slot-available-text {
        margin-top: 7px;

        color: var(--park-sage-dark);

        font-size: 11px;
        font-weight: 700;
    }


    /* =========================================================
       SLOT BADGES / ACTIONS
    ========================================================= */

    .free-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;

        padding: 6px 10px;

        border-radius: 20px;

        background: var(--park-sage-light);

        color: var(--park-sage-dark);

        font-size: 10px;
        font-weight: 750;
    }

    .free-badge::before {
        content: "";

        width: 6px;
        height: 6px;

        border-radius: 50%;

        background: var(--park-sage-dark);
    }

    .unassign-btn {
        width: 34px;
        height: 34px;

        padding: 0;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border-radius: 9px;

        background: rgba(255, 255, 255, 0.12);

        color: #FFFFFF;

        border: 1px solid rgba(255, 255, 255, 0.2);

        text-decoration: none;

        font-size: 12px;

        transition:
            transform 0.18s ease,
            background 0.18s ease;
    }

    .unassign-btn:hover {
        transform: translateY(-1px);

        background: var(--park-danger);

        border-color: var(--park-danger);

        color: #FFFFFF;
    }


    /* =========================================================
       EMPTY STATE
    ========================================================= */

    .empty-parking {
        padding: 45px 20px;

        text-align: center;

        color: var(--park-text-light);
    }

    .empty-parking i {
        margin-bottom: 8px;

        display: block;

        color: var(--park-latte);

        font-size: 28px;
    }


    /* =========================================================
       RESPONSIVE
    ========================================================= */

    @media (max-width: 991.98px) {

        .parking-page {
            padding: 22px 20px;
        }

        .page-heading h1 {
            font-size: 23px;
        }
    }


    @media (max-width: 767.98px) {

        .parking-page {
            padding: 18px 14px;
        }

        .parking-page-title {
            font-size: 15px;
        }

        .parking-admin-text {
            display: none;
        }

        .page-heading h1 {
            font-size: 21px;
        }

        .parking-panel-body {
            padding: 18px;
        }
    }


    @media (max-width: 420px) {

        .parking-page {
            padding-left: 11px;
            padding-right: 11px;
        }

        .parking-page-title span {
            display: none;
        }

        .summary-card {
            padding: 15px;
        }

        .summary-value {
            font-size: 20px;
        }

        .parking-panel-body {
            padding: 15px;
        }

        .parking-slot-card {
            padding: 14px;
        }
    }
    /* DARK PARKING SUMMARY CARDS */
.summary-card.stat-dark {
    background: #102F30 !important;
    border: 1px solid #274746 !important;
    box-shadow: 0 8px 22px rgba(16, 47, 48, 0.18) !important;
}

.summary-card.stat-dark .summary-label {
    color: #D8DDD8 !important;
}

.summary-card.stat-dark .summary-value {
    color: #FFFFFF !important;
}

.summary-card.stat-dark .summary-icon {
    background: #F7F7F3 !important;
    color: #60715F !important;
}

    </style>

</head>


<body>


<!-- =========================================================
     SIDEBAR
========================================================= -->
<?php include 'sidebar.php'; ?>


<!-- =========================================================
     MAIN CONTENT
========================================================= -->
<div class="main-content">


    <!-- =====================================================
         TOPBAR
    ====================================================== -->
    <div class="topbar">

        <div class="parking-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="parking-page-title">

                <i class="bi bi-p-circle"></i>

                <span>
                    Parking Management
                </span>

            </h5>

        </div>


        <div class="admin-info">

            <div class="parking-admin-text">

                <div class="parking-admin-name">
                    <?php
                    echo htmlspecialchars($admin_name);
                    ?>
                </div>

                <div class="parking-admin-role">
                    Administrator
                </div>

            </div>

            <div class="admin-avatar">
                <?php
                echo htmlspecialchars($admin_initial);
                ?>
            </div>

        </div>

    </div>


    <!-- =====================================================
         PAGE BODY
    ====================================================== -->
    <div class="parking-page">


        <!-- PAGE HEADING -->
        <div class="page-heading">

            <h1>
                Manage Parking Slots
            </h1>

            <p>
                Assign available parking spaces to active
                residents and manage current allocations.
            </p>

        </div>


        <!-- =================================================
             PENDING PARKING REQUESTS
        ================================================== -->
        <?php if ($pending_requests && $pending_requests->num_rows > 0): ?>

        <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
            <div class="card-body p-3">
                <h6 style="color:#0E1B48; font-weight:700; margin-bottom:14px;">
                    <i class="bi bi-bell-fill" style="color:#C79B3B;"></i>
                    Pending Parking Requests
                    <span class="badge bg-secondary"><?php echo $pending_requests->num_rows; ?></span>
                </h6>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Resident</th>
                                <th>Unit</th>
                                <th>Note</th>
                                <th>Requested</th>
                                <th>Assign Slot</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($req = $pending_requests->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($req['resident_name'] ?? 'Unknown'); ?></td>
                                <td><?php echo htmlspecialchars($req['unit_number'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($req['note'] ?: '-'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                                <td>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="request_id" value="<?php echo (int)$req['id']; ?>">
                                        <select name="slot_id" class="form-select form-select-sm" required style="min-width:110px;">
                                            <option value="">Select slot</option>
                                            <?php
                                            $availableSlots = $conn->query("SELECT id, slot_number FROM parking WHERE status='available' AND resident_id IS NULL ORDER BY CAST(SUBSTRING(slot_number, 2) AS UNSIGNED) ASC");
                                            while ($slotOpt = $availableSlots->fetch_assoc()):
                                            ?>
                                                <option value="<?php echo (int)$slotOpt['id']; ?>">
                                                    <?php echo htmlspecialchars($slotOpt['slot_number']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <button type="submit" name="approve_request" class="btn btn-sm btn-success">
                                            Approve
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Reject this parking request?');">
                                        <input type="hidden" name="request_id" value="<?php echo (int)$req['id']; ?>">
                                        <button type="submit" name="reject_request" class="btn btn-sm btn-outline-danger">
                                            Reject
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php endif; ?>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <?php if ($success): ?>

            <div class="parking-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    <?php
                    echo htmlspecialchars($success);
                    ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if ($error): ?>

            <div class="parking-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?php
                    echo htmlspecialchars($error);
                    ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['assigned'])): ?>

            <div class="parking-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Parking slot assigned successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['unassigned'])): ?>

            <div class="parking-alert warning">

                <i class="bi bi-p-circle-fill"></i>

                <span>
                    Parking slot unassigned successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['unassign_error'])): ?>

            <div class="parking-alert error">

                <i class="bi bi-exclamation-triangle-fill"></i>

                <span>
                    Unable to unassign parking slot.
                    Please try again.
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY CARDS
        ================================================== -->
        <div class="row g-3 mb-4">


            <!-- TOTAL -->
            <div class="col-lg-4 col-md-4">

                <div class="summary-card stat-dark">

                    <div class="summary-icon total">
                        <i class="bi bi-p-circle"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Total Slots
                        </div>

                        <div class="summary-value">
                            <?php
                            echo $total_slots;
                            ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- AVAILABLE -->
            <div class="col-lg-4 col-md-4">

                <div class="summary-card stat-dark">

                    <div class="summary-icon available">
                        <i class="bi bi-check-circle"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Available
                        </div>

                        <div class="summary-value">
                            <?php
                            echo $available;
                            ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- ASSIGNED -->
            <div class="col-lg-4 col-md-4">

                <div class="summary-card stat-dark">

                    <div class="summary-icon assigned">
                        <i class="bi bi-car-front"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Assigned
                        </div>

                        <div class="summary-value">
                            <?php
                            echo $assigned;
                            ?>
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             FORM + SLOT LIST
        ================================================== -->
        <div class="row g-4">


            <!-- ASSIGN FORM -->
            <div class="col-xl-4 col-lg-5">

                <div class="parking-panel">

                    <div class="parking-panel-body">


                        <div class="panel-heading">

                            <div class="panel-heading-icon">
                                <i class="bi bi-car-front-fill"></i>
                            </div>

                            <div>

                                <h2>
                                    Assign Parking Slot
                                </h2>

                                <p>
                                    Allocate a free slot to a resident
                                </p>

                            </div>

                        </div>


                        <div class="parking-note">

                            <i class="bi bi-info-circle-fill"></i>

                            <div>
                                Only active residents with an assigned
                                apartment unit and no existing parking
                                allocation are shown.
                            </div>

                        </div>


                        <form method="POST">


                            <!-- SLOT -->
                            <div class="mb-3">

                                <label class="parking-form-label">

                                    <i class="bi bi-p-circle"></i>

                                    Available Slot

                                </label>

                                <select
                                    name="slot_id"
                                    class="form-select parking-select"
                                    required
                                >

                                    <option value="">
                                        -- Select Slot --
                                    </option>

                                    <?php
                                    while (
                                        $available_slots &&
                                        $s = $available_slots->fetch_assoc()
                                    ):
                                    ?>

                                        <option
                                            value="<?php
                                            echo (int)$s['id'];
                                            ?>"
                                        >
                                            <?php
                                            echo htmlspecialchars(
                                                $s['slot_number']
                                            );
                                            ?>
                                        </option>

                                    <?php endwhile; ?>

                                </select>

                            </div>


                            <!-- RESIDENT -->
                            <div class="mb-4">

                                <label class="parking-form-label">

                                    <i class="bi bi-person"></i>

                                    Resident

                                </label>

                                <select
                                    name="resident_id"
                                    class="form-select parking-select"
                                    required
                                >

                                    <option value="">
                                        -- Select Resident --
                                    </option>

                                    <?php
                                    while (
                                        $all_residents &&
                                        $r = $all_residents->fetch_assoc()
                                    ):
                                    ?>

                                        <option
                                            value="<?php
                                            echo (int)$r['id'];
                                            ?>"
                                        >
                                            <?php
                                            echo htmlspecialchars(
                                                $r['name']
                                            );
                                            ?>

                                            - Unit
                                            <?php
                                            echo htmlspecialchars(
                                                $r['unit_number']
                                            );
                                            ?>
                                        </option>

                                    <?php endwhile; ?>

                                </select>

                            </div>


                            <button
                                type="submit"
                                name="assign_parking"
                                class="btn btn-parking-primary w-100"
                            >
                                <i class="bi bi-check2-circle me-1"></i>
                                Assign Slot
                            </button>


                        </form>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 PARKING SLOT LIST
            ================================================== -->
            <div class="col-xl-8 col-lg-7">

                <div class="parking-panel">

                    <div class="parking-panel-body">


                        <div class="slot-list-header">

                            <div class="slot-list-title">

                                <div class="slot-list-icon">
                                    <i class="bi bi-grid"></i>
                                </div>

                                <div>

                                    <h2>
                                        All Parking Slots
                                    </h2>

                                    <span>
                                        <?php
                                        echo $total_slots;
                                        ?>
                                        parking spaces
                                    </span>

                                </div>

                            </div>

                        </div>


                        <?php
                        if (
                            $slots &&
                            $slots->num_rows > 0
                        ):
                        ?>

                            <div class="row g-3">


                                <?php
                                while (
                                    $slot = $slots->fetch_assoc()
                                ):
                                ?>

                                    <?php
                                    $is_assigned =
                                        $slot['status'] === 'assigned';
                                    ?>


                                    <div class="col-xl-6 col-md-6">

                                        <div
                                            class="parking-slot-card <?php
                                            echo $is_assigned
                                                ? 'assigned'
                                                : 'available';
                                            ?>"
                                        >

                                            <div class="slot-card-content">


                                                <div class="slot-main">


                                                    <div class="slot-number">

                                                        <i class="bi bi-p-circle-fill"></i>

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $slot['slot_number']
                                                        );
                                                        ?>

                                                    </div>


                                                    <?php if ($is_assigned): ?>


                                                        <div class="slot-resident">

                                                            <i class="bi bi-person-fill me-1"></i>

                                                            <?php
                                                            echo htmlspecialchars(
                                                                $slot['resident_name']
                                                                ?? 'Unknown Resident'
                                                            );
                                                            ?>

                                                        </div>


                                                        <div class="slot-unit">

                                                            <?php
                                                            if (
                                                                !empty(
                                                                    $slot['unit_number']
                                                                )
                                                            ):
                                                            ?>

                                                                Unit
                                                                <?php
                                                                echo htmlspecialchars(
                                                                    $slot['unit_number']
                                                                );
                                                                ?>

                                                            <?php else: ?>

                                                                No unit assigned

                                                            <?php endif; ?>

                                                        </div>


                                                    <?php else: ?>


                                                        <div class="slot-available-text">

                                                            Ready for assignment

                                                        </div>


                                                    <?php endif; ?>


                                                </div>


                                                <div>


                                                    <?php if ($is_assigned): ?>


                                                        <a
                                                            href="parking.php?unassign=<?php
                                                            echo (int)$slot['id'];
                                                            ?>"
                                                            class="unassign-btn"
                                                            title="Unassign parking slot"
                                                            aria-label="Unassign parking slot"
                                                            onclick="return confirm('Unassign this parking slot?');"
                                                        >
                                                            <i class="bi bi-x-lg"></i>
                                                        </a>


                                                    <?php else: ?>


                                                        <span class="free-badge">
                                                            Free
                                                        </span>


                                                    <?php endif; ?>


                                                </div>


                                            </div>

                                        </div>

                                    </div>


                                <?php endwhile; ?>


                            </div>


                        <?php else: ?>


                            <div class="empty-parking">

                                <i class="bi bi-p-circle"></i>

                                No parking slots found.

                            </div>


                        <?php endif; ?>


                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


</body>
</html>