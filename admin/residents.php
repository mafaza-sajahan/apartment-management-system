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
$edit_resident = null;


/* =========================================================
   ADD RESIDENT
========================================================= */
if (isset($_POST['add_resident'])) {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $moving_date = $_POST['moving_date'] ?? '';
    $unit_id = (int)($_POST['unit_id'] ?? 0);
    $status = $_POST['status'] ?? 'active';

    $allowed_statuses = ['active', 'inactive'];

    if (!in_array($status, $allowed_statuses, true)) {
        $status = 'active';
    }

    if (
        $name === '' ||
        $email === '' ||
        $phone === '' ||
        $moving_date === '' ||
        $unit_id <= 0
    ) {
        $error = "Please complete all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        /* Check duplicate email */
        $checkEmail = $conn->prepare("
            SELECT id
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        $checkEmail->store_result();


        /* Check unit exists */
        $checkUnitExists = $conn->prepare("
            SELECT id
            FROM units
            WHERE id = ?
            LIMIT 1
        ");

        $checkUnitExists->bind_param("i", $unit_id);
        $checkUnitExists->execute();
        $checkUnitExists->store_result();


        /* Check unit already assigned */
        $checkUnit = $conn->prepare("
            SELECT id
            FROM users
            WHERE unit_id = ?
              AND role = 'resident'
            LIMIT 1
        ");

        $checkUnit->bind_param("i", $unit_id);
        $checkUnit->execute();
        $checkUnit->store_result();


        if ($checkEmail->num_rows > 0) {

            $error = "Email already registered!";

        } elseif ($checkUnitExists->num_rows === 0) {

            $error = "Selected unit does not exist.";

        } elseif ($checkUnit->num_rows > 0) {

            $error = "This unit is already assigned to another resident!";

        } else {

            $password = password_hash(
                "resident123",
                PASSWORD_DEFAULT
            );

            $conn->begin_transaction();

            try {

                $stmt = $conn->prepare("
                    INSERT INTO users
                    (
                        name,
                        email,
                        password,
                        phone,
                        moving_date,
                        unit_id,
                        role,
                        status
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        'resident',
                        ?
                    )
                ");

                /*
                   Correct types:
                   name         s
                   email        s
                   password     s
                   phone        s
                   moving_date  s
                   unit_id      i
                   status       s
                */
                $stmt->bind_param(
                    "sssssis",
                    $name,
                    $email,
                    $password,
                    $phone,
                    $moving_date,
                    $unit_id,
                    $status
                );

                if (!$stmt->execute()) {
                    throw new Exception($stmt->error);
                }


                /* Mark assigned unit occupied */
                $unitStmt = $conn->prepare("
                    UPDATE units
                    SET status = 'occupied'
                    WHERE id = ?
                ");

                $unitStmt->bind_param("i", $unit_id);

                if (!$unitStmt->execute()) {
                    throw new Exception($unitStmt->error);
                }


                $conn->commit();

                logActivity(
                    $conn,
                    $_SESSION['user_id'],
                    $_SESSION['name'],
                    'admin',
                    "Added new resident: $name (Unit assigned)",
                    'Residents'
                );

                $success =
                    "Resident added successfully! Default password: resident123";

            } catch (Throwable $e) {

                $conn->rollback();

                $error =
                    "Unable to add resident. Please try again.";
            }
        }
    }
}


/* =========================================================
   REMOVE / DEACTIVATE RESIDENT
   PAYMENT AND RENT HISTORY ARE PRESERVED
========================================================= */
if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("
        SELECT id, name, unit_id, status
        FROM users
        WHERE id = ?
          AND role = 'resident'
        LIMIT 1
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $residentResult = $stmt->get_result();
    $resident = $residentResult->fetch_assoc();

    if (!$resident) {
        header("Location: residents.php?remove_error=1");
        exit;
    }

    $resident_name = $resident['name'];
    $old_unit_id = $resident['unit_id'];

    $conn->begin_transaction();

    try {

        /* 1. Deactivate, never delete */
        $deactivateStmt = $conn->prepare("
            UPDATE users
            SET status = 'inactive',
                unit_id = NULL
            WHERE id = ?
              AND role = 'resident'
        ");

        $deactivateStmt->bind_param("i", $id);

        if (!$deactivateStmt->execute()) {
            throw new Exception($deactivateStmt->error);
        }


        /* 2. Free old unit */
        if (!empty($old_unit_id)) {

            $vacantStmt = $conn->prepare("
                UPDATE units
                SET status = 'vacant'
                WHERE id = ?
            ");

            $vacantStmt->bind_param(
                "i",
                $old_unit_id
            );

            if (!$vacantStmt->execute()) {
                throw new Exception($vacantStmt->error);
            }
        }


        /* 3. Unassign parking */
        $parkingStmt = $conn->prepare("
            UPDATE parking
            SET resident_id = NULL,
                status = 'available'
            WHERE resident_id = ?
        ");

        $parkingStmt->bind_param("i", $id);

        if (!$parkingStmt->execute()) {
            throw new Exception($parkingStmt->error);
        }


        $conn->commit();


        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['name'],
            'admin',
            "Deactivated resident: $resident_name",
            'Residents'
        );


        header("Location: residents.php?removed=1");
        exit;

    } catch (Throwable $e) {

        $conn->rollback();

        header("Location: residents.php?remove_error=1");
        exit;
    }
}


/* =========================================================
   EDIT RESIDENT - LOAD DATA
========================================================= */
if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $editStmt = $conn->prepare("
        SELECT *
        FROM users
        WHERE id = ?
          AND role = 'resident'
        LIMIT 1
    ");

    $editStmt->bind_param("i", $id);
    $editStmt->execute();

    $editResult = $editStmt->get_result();

    if ($editResult->num_rows > 0) {
        $edit_resident = $editResult->fetch_assoc();
    }
}


/* =========================================================
   UPDATE RESIDENT
========================================================= */
if (isset($_POST['update_resident'])) {

    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $moving_date = $_POST['moving_date'] ?? '';
    $unit_id = (int)($_POST['unit_id'] ?? 0);
    $status = $_POST['status'] ?? 'active';

    $allowed_statuses = ['active', 'inactive'];

    if (!in_array($status, $allowed_statuses, true)) {
        $status = 'active';
    }


    /* Keep entered data if validation fails */
    $edit_resident = [
        'id' => $id,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'moving_date' => $moving_date,
        'unit_id' => $unit_id,
        'status' => $status
    ];


    if (
        $id <= 0 ||
        $name === '' ||
        $email === '' ||
        $phone === '' ||
        $moving_date === '' ||
        $unit_id <= 0
    ) {

        $error = "Please complete all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        /* Check resident exists and get old unit */
        $oldStmt = $conn->prepare("
            SELECT unit_id
            FROM users
            WHERE id = ?
              AND role = 'resident'
            LIMIT 1
        ");

        $oldStmt->bind_param("i", $id);
        $oldStmt->execute();

        $oldResult = $oldStmt->get_result();
        $oldResident = $oldResult->fetch_assoc();


        if (!$oldResident) {

            $error = "Resident record not found.";

        } else {

            $old_unit_id = $oldResident['unit_id'];


            /* Duplicate email excluding current resident */
            $emailStmt = $conn->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                  AND id != ?
                LIMIT 1
            ");

            $emailStmt->bind_param(
                "si",
                $email,
                $id
            );

            $emailStmt->execute();
            $emailStmt->store_result();


            /* Unit assignment excluding current resident */
            $unitCheckStmt = $conn->prepare("
                SELECT id
                FROM users
                WHERE unit_id = ?
                  AND role = 'resident'
                  AND id != ?
                LIMIT 1
            ");

            $unitCheckStmt->bind_param(
                "ii",
                $unit_id,
                $id
            );

            $unitCheckStmt->execute();
            $unitCheckStmt->store_result();


            /* Confirm unit exists */
            $unitExistsStmt = $conn->prepare("
                SELECT id
                FROM units
                WHERE id = ?
                LIMIT 1
            ");

            $unitExistsStmt->bind_param(
                "i",
                $unit_id
            );

            $unitExistsStmt->execute();
            $unitExistsStmt->store_result();


            if ($emailStmt->num_rows > 0) {

                $error =
                    "Another user already uses this email address!";

            } elseif ($unitExistsStmt->num_rows === 0) {

                $error =
                    "Selected unit does not exist.";

            } elseif ($unitCheckStmt->num_rows > 0) {

                $error =
                    "This unit is already assigned to another resident!";

            } else {

                $conn->begin_transaction();

                try {

                    /* Free old unit if changed */
                    if (
                        !empty($old_unit_id) &&
                        (int)$old_unit_id !== $unit_id
                    ) {

                        $freeStmt = $conn->prepare("
                            UPDATE units
                            SET status = 'vacant'
                            WHERE id = ?
                        ");

                        $freeStmt->bind_param(
                            "i",
                            $old_unit_id
                        );

                        if (!$freeStmt->execute()) {
                            throw new Exception(
                                $freeStmt->error
                            );
                        }
                    }


                    /* Occupy selected unit */
                    $occupyStmt = $conn->prepare("
                        UPDATE units
                        SET status = 'occupied'
                        WHERE id = ?
                    ");

                    $occupyStmt->bind_param(
                        "i",
                        $unit_id
                    );

                    if (!$occupyStmt->execute()) {
                        throw new Exception(
                            $occupyStmt->error
                        );
                    }


                    /* Update resident */
                    $updateStmt = $conn->prepare("
                        UPDATE users
                        SET name = ?,
                            email = ?,
                            phone = ?,
                            moving_date = ?,
                            unit_id = ?,
                            status = ?
                        WHERE id = ?
                          AND role = 'resident'
                    ");

                    /*
                       Correct types:
                       name         s
                       email        s
                       phone        s
                       moving_date  s
                       unit_id      i
                       status       s
                       id           i
                    */
                    $updateStmt->bind_param(
                        "ssssisi",
                        $name,
                        $email,
                        $phone,
                        $moving_date,
                        $unit_id,
                        $status,
                        $id
                    );

                    if (!$updateStmt->execute()) {
                        throw new Exception(
                            $updateStmt->error
                        );
                    }


                    $conn->commit();


                    logActivity(
                        $conn,
                        $_SESSION['user_id'],
                        $_SESSION['name'],
                        'admin',
                        "Updated resident: $name",
                        'Residents'
                    );


                    header(
                        "Location: residents.php?updated=1"
                    );
                    exit;

                } catch (Throwable $e) {

                    $conn->rollback();

                    $error =
                        "Unable to update resident. Please try again.";
                }
            }
        }
    }
}


/* =========================================================
   GET ALL RESIDENTS
========================================================= */
$residents = $conn->query("
    SELECT
        users.*,
        units.unit_number,
        units.rent_amount
    FROM users
    LEFT JOIN units
        ON users.unit_id = units.id
    WHERE users.role = 'resident'
    ORDER BY users.name ASC
");


/* =========================================================
   SUMMARY COUNTS
========================================================= */
/* =========================================================
   SUMMARY COUNTS
========================================================= */

// Total Units
$total_units = $conn->query("
    SELECT COUNT(*) AS total
    FROM units
")->fetch_assoc()['total'];

// Current Residents (Residents assigned to a unit)
$current_residents = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE role='resident'
    AND unit_id IS NOT NULL
    AND status='active'
")->fetch_assoc()['total'];

// Former Residents
$former_residents = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE role='resident'
    AND status='inactive'
")->fetch_assoc()['total'];

// Vacant Units
// Vacant Units
$vacant_units = $conn->query("
    SELECT COUNT(*) AS total
    FROM units
    WHERE status='available'
")->fetch_assoc()['total'];



/* =========================================================
   GET UNITS FOR DROPDOWN
========================================================= */
$all_units = $conn->query("
    SELECT *
    FROM units
    ORDER BY unit_number ASC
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
        Resident Management - Apartment Hub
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
       RESIDENT MANAGEMENT
       Peacock       #102F30
       Deep Sage     #627460
       Vanilla Latte #B3A692
       Snow White    #FAF9F7
    ========================================================= */

    :root {
        --res-peacock: #102F30;
        --res-peacock-soft: #183F40;

        --res-sage: #627460;
        --res-sage-dark: #4F6150;
        --res-sage-light: #DDE5DC;
        --res-sage-soft: #EEF3ED;

        --res-latte: #B3A692;
        --res-latte-light: #EAE4DB;
        --res-latte-soft: #F3EFE9;

        --res-snow: #FAF9F7;
        --res-page: #F5F3EF;

        --res-border: #DDD7CE;

        --res-text: #102F30;
        --res-text-medium: #596762;
        --res-text-light: #8A918C;

        --res-danger: #A8574F;
        --res-danger-dark: #914941;

        --res-shadow:
            0 5px 18px rgba(16, 47, 48, 0.055);

        --res-shadow-hover:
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

        color: var(--res-text);
    }


    /* =========================================================
       TOPBAR
    ========================================================= */

    .resident-topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;

        min-width: 0;
    }

    .resident-page-title {
        margin: 0;

        display: flex;
        align-items: center;
        gap: 9px;

        color: var(--res-peacock);

        font-size: 18px;
        font-weight: 750;
    }

    .resident-page-title i {
        color: var(--res-sage);
    }

    .resident-admin-name {
        color: var(--res-peacock);

        font-size: 13px;
        font-weight: 700;
    }

    .resident-admin-role {
        margin-top: 1px;

        color: var(--res-text-light);

        font-size: 11px;
    }


    /* =========================================================
       PAGE
    ========================================================= */

    .residents-page {
        padding: 28px;
    }

    .page-heading {
        margin-bottom: 24px;
    }

    .page-heading h1 {
        margin: 0 0 5px;

        color: var(--res-peacock);

        font-size: 25px;
        font-weight: 800;

        letter-spacing: -0.45px;
    }

    .page-heading p {
        margin: 0;

        color: var(--res-text-medium);

        font-size: 13px;
    }


    /* =========================================================
       ALERTS
    ========================================================= */

    .resident-alert {
        margin-bottom: 18px;

        padding: 13px 16px;

        display: flex;
        align-items: center;
        gap: 10px;

        border-radius: 12px;

        font-size: 13px;
        font-weight: 650;
    }

    .resident-alert.success {
        background: var(--res-sage-soft);

        color: var(--res-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .resident-alert.warning {
        background: var(--res-latte-soft);

        color: #746653;

        border: 1px solid #DDD1C1;
    }

    .resident-alert.error {
        background: #F5E4E1;

        color: var(--res-danger-dark);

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

        border: 1px solid var(--res-border);

        border-radius: 16px;

        box-shadow: var(--res-shadow);

        transition:
            transform 0.22s ease,
            box-shadow 0.22s ease;
    }

    .summary-card:hover {
        transform: translateY(-3px);

        box-shadow: var(--res-shadow-hover);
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
        background: var(--res-latte-soft);
        color: #887864;
    }

    .summary-icon.active {
        background: var(--res-sage-light);
        color: var(--res-sage-dark);
    }

    .summary-icon.inactive {
        background: #F5E4E1;
        color: var(--res-danger);
    }

    .summary-icon.assigned {
        background: #E2EEEB;
        color: #527B78;
    }

    .summary-label {
        color: var(--res-text-light);

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.65px;
    }

    .summary-value {
        margin-top: 2px;

        color: var(--res-peacock);

        font-size: 22px;
        font-weight: 850;
    }


    /* =========================================================
       PANELS
    ========================================================= */

    .resident-panel {
        height: 100%;

        background:
            linear-gradient(
                145deg,
                #FAF9F7 0%,
                #F8F6F2 100%
            );

        border: 1px solid var(--res-border);

        border-radius: 18px;

        box-shadow: var(--res-shadow);

        overflow: hidden;
    }

    .resident-panel-body {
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

        background: var(--res-sage-soft);

        color: var(--res-sage-dark);

        font-size: 15px;
    }

    .panel-heading h2 {
        margin: 0;

        color: var(--res-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .panel-heading p {
        margin: 2px 0 0;

        color: var(--res-text-light);

        font-size: 10px;
    }


    /* =========================================================
       FORM
    ========================================================= */

    .resident-form-label {
        margin-bottom: 7px;

        color: var(--res-text-medium);

        font-size: 12px;
        font-weight: 700;
    }

    .resident-form-label i {
        margin-right: 5px;

        color: var(--res-sage);
    }

    .resident-input,
    .resident-select {
        min-height: 44px;

        border: 1px solid var(--res-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--res-peacock);

        font-size: 13px;

        box-shadow: none !important;
    }

    .resident-input:focus,
    .resident-select:focus {
        border-color: var(--res-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.13)
            !important;
    }

    .resident-input::placeholder {
        color: #A3A6A3;
    }


    /* =========================================================
       PASSWORD INFO
    ========================================================= */

    .password-note {
        margin-bottom: 18px;

        padding: 11px 13px;

        display: flex;
        align-items: flex-start;
        gap: 9px;

        border-radius: 10px;

        background: var(--res-latte-soft);

        border: 1px solid #DDD1C1;

        color: #6F6252;

        font-size: 11px;

        line-height: 1.5;
    }

    .password-note i {
        margin-top: 1px;

        color: #897864;
    }


    /* =========================================================
       BUTTONS
    ========================================================= */

    .btn-resident-primary {
        min-height: 44px;

        border: none;

        border-radius: 10px;

        background:
            linear-gradient(
                135deg,
                var(--res-sage),
                var(--res-sage-dark)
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

    .btn-resident-primary:hover {
        color: #FFFFFF;

        transform: translateY(-1px);

        box-shadow:
            0 10px 20px rgba(98, 116, 96, 0.24);
    }

    .btn-resident-cancel {
        min-height: 42px;

        border: 1px solid var(--res-border);

        border-radius: 10px;

        background: var(--res-latte-soft);

        color: var(--res-peacock);

        font-size: 13px;
        font-weight: 700;
    }

    .btn-resident-cancel:hover {
        background: var(--res-latte-light);

        color: var(--res-peacock);
    }


    /* =========================================================
       LIST HEADER
    ========================================================= */

    .list-header {
        margin-bottom: 18px;

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 15px;
    }

    .list-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .list-title-icon {
        width: 36px;
        height: 36px;

        min-width: 36px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background: var(--res-latte-soft);

        color: #897864;
    }

    .list-title h2 {
        margin: 0;

        color: var(--res-peacock);

        font-size: 15px;
        font-weight: 800;
    }

    .list-title span {
        margin-top: 2px;

        display: block;

        color: var(--res-text-light);

        font-size: 10px;
    }


    /* =========================================================
       SEARCH
    ========================================================= */

    .search-box {
        position: relative;

        width: 230px;
    }

    .search-box i {
        position: absolute;

        top: 50%;
        left: 13px;

        transform: translateY(-50%);

        color: var(--res-text-light);

        font-size: 13px;

        pointer-events: none;
    }

    .search-box input {
        width: 100%;
        min-height: 42px;

        padding:
            9px 12px 9px 36px;

        border: 1px solid var(--res-border);

        border-radius: 10px;

        background: #FFFFFF;

        color: var(--res-peacock);

        font-size: 12px;

        outline: none;

        transition:
            border-color 0.2s ease,
            box-shadow 0.2s ease;
    }

    .search-box input:focus {
        border-color: var(--res-sage);

        box-shadow:
            0 0 0 3px rgba(98, 116, 96, 0.12);
    }

    .search-box input::placeholder {
        color: #9A9F9B;
    }


    /* =========================================================
       TABLE
    ========================================================= */

    .residents-table-wrap {
        overflow-x: auto;

        border: 1px solid var(--res-border);

        border-radius: 13px;
    }

    .residents-table {
        width: 100%;

        min-width: 940px;

        margin: 0;

        border-collapse: separate;
        border-spacing: 0;
    }

    .residents-table thead th {
        padding: 13px 14px;

        background: var(--res-peacock);

        color: #FAF9F7;

        border: none;

        font-size: 10px;
        font-weight: 750;

        text-transform: uppercase;

        letter-spacing: 0.55px;

        white-space: nowrap;
    }

    .residents-table tbody td {
        padding: 15px 14px;

        vertical-align: middle;

        background:
            rgba(250, 249, 247, 0.72);

        color: var(--res-text-medium);

        border-bottom: 1px solid #EAE5DD;

        font-size: 12px;
    }

    .residents-table tbody tr:last-child td {
        border-bottom: none;
    }

    .residents-table tbody tr:hover td {
        background: var(--res-sage-soft);
    }


    /* =========================================================
       RESIDENT CELL
    ========================================================= */

    .resident-person {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .resident-mini-avatar {
        width: 34px;
        height: 34px;

        min-width: 34px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background:
            linear-gradient(
                135deg,
                var(--res-sage),
                var(--res-peacock)
            );

        color: #FFFFFF;

        font-size: 11px;
        font-weight: 800;
    }

    .resident-name {
        color: var(--res-peacock);

        font-size: 12px;
        font-weight: 800;
    }

    .resident-email {
        margin-top: 2px;

        color: var(--res-text-light);

        font-size: 10px;
    }


    /* =========================================================
       UNIT BADGE
    ========================================================= */

    .unit-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;

        padding: 6px 10px;

        border-radius: 20px;

        background: var(--res-latte-soft);

        color: #746653;

        font-size: 10px;
        font-weight: 750;
    }

    .not-assigned {
        color: var(--res-danger);

        font-size: 10px;
        font-weight: 650;
    }


    /* =========================================================
       RENT
    ========================================================= */

    .rent-value {
        color: var(--res-peacock);

        font-weight: 750;

        white-space: nowrap;
    }


    /* =========================================================
       STATUS
    ========================================================= */

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;

        padding: 6px 10px;

        border-radius: 20px;

        font-size: 10px;
        font-weight: 750;

        white-space: nowrap;
    }

    .status-badge::before {
        content: "";

        width: 6px;
        height: 6px;

        border-radius: 50%;
    }

    .status-active {
        background: var(--res-sage-light);

        color: var(--res-sage-dark);
    }

    .status-active::before {
        background: var(--res-sage-dark);
    }

    .status-inactive {
        background: #F5E4E1;

        color: var(--res-danger-dark);
    }

    .status-inactive::before {
        background: var(--res-danger);
    }


    /* =========================================================
       ACTION ICONS
    ========================================================= */

    .action-group {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .action-btn {
        width: 34px;
        height: 34px;

        padding: 0;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border-radius: 9px;

        font-size: 12px;

        text-decoration: none;

        transition:
            transform 0.18s ease,
            background 0.18s ease,
            box-shadow 0.18s ease;
    }

    .action-btn:hover {
        transform: translateY(-1px);
    }

    .action-edit {
        background: var(--res-sage-soft);

        color: var(--res-sage-dark);

        border: 1px solid #CBD8C9;
    }

    .action-edit:hover {
        background: var(--res-sage);

        color: #FFFFFF;

        border-color: var(--res-sage);
    }

    .action-remove {
        background: #F5E4E1;

        color: var(--res-danger);

        border: 1px solid #E7C5C0;
    }

    .action-remove:hover {
        background: var(--res-danger);

        color: #FFFFFF;

        border-color: var(--res-danger);
    }

    .action-disabled {
        width: 34px;
        height: 34px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border-radius: 9px;

        background: #EEEAE4;

        color: #AAA39A;

        border: 1px solid #DDD7CE;

        cursor: not-allowed;
    }


    /* =========================================================
       EMPTY STATE
    ========================================================= */

    .empty-residents {
        padding: 45px 20px !important;

        text-align: center;

        color: var(--res-text-light) !important;
    }

    .empty-residents i {
        margin-bottom: 8px;

        display: block;

        color: var(--res-latte);

        font-size: 28px;
    }


    /* =========================================================
       RESPONSIVE
    ========================================================= */

    @media (max-width: 991.98px) {

        .residents-page {
            padding: 22px 20px;
        }

        .page-heading h1 {
            font-size: 23px;
        }
    }


    @media (max-width: 767.98px) {

        .residents-page {
            padding: 18px 14px;
        }

        .resident-page-title {
            font-size: 15px;
        }

        .resident-admin-text {
            display: none;
        }

        .page-heading h1 {
            font-size: 21px;
        }

        .resident-panel-body {
            padding: 18px;
        }

        .list-header {
            align-items: stretch;
            flex-direction: column;
        }

        .search-box {
            width: 100%;
        }
    }


    @media (max-width: 420px) {

        .residents-page {
            padding-left: 11px;
            padding-right: 11px;
        }

        .resident-page-title span {
            display: none;
        }

        .summary-card {
            padding: 15px;
        }

        .summary-value {
            font-size: 20px;
        }

        .resident-panel-body {
            padding: 15px;
        }
    }
    /* DARK RESIDENT SUMMARY CARDS */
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

        <div class="resident-topbar-left">

            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <h5 class="resident-page-title">

                <i class="bi bi-people"></i>

                <span>
                    Resident Management
                </span>

            </h5>

        </div>


        <div class="admin-info">

            <div class="resident-admin-text">

                <div class="resident-admin-name">
                    <?php
                    echo htmlspecialchars($admin_name);
                    ?>
                </div>

                <div class="resident-admin-role">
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
    <div class="residents-page">


        <!-- PAGE HEADING -->
        <div class="page-heading">

            <h1>
                Manage Residents
            </h1>

            <p>
                Add residents, assign apartment units and
                manage resident account status.
            </p>

        </div>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <?php if ($success): ?>

            <div class="resident-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    <?php
                    echo htmlspecialchars($success);
                    ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if ($error): ?>

            <div class="resident-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?php
                    echo htmlspecialchars($error);
                    ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['updated'])): ?>

            <div class="resident-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Resident updated successfully.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['removed'])): ?>

            <div class="resident-alert warning">

                <i class="bi bi-person-x-fill"></i>

                <span>
                    Resident marked as Former Resident successfully.
                    Payment history has been preserved.
                </span>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['remove_error'])): ?>

            <div class="resident-alert error">

                <i class="bi bi-exclamation-triangle-fill"></i>

                <span>
                    Unable to deactivate resident.
                    Please try again.
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY CARDS
        ================================================== -->
        <div class="row g-3 mb-4">


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon total">
                        <i class="bi bi-people"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Total Units
                        </div>

                        <div class="summary-value">
                            <?php
                            echo $total_units;
                            ?>
                        </div>

                    </div>

                </div>

            </div>


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon active">
                        <i class="bi bi-person-check"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Current Residents
                        </div>

                        <div class="summary-value">
                            <?php
                            echo $current_residents;
                            ?>
                        </div>

                    </div>

                </div>

            </div>


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon inactive">
                        <i class="bi bi-person-dash"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Former Residents
                        </div>

                        <div class="summary-value">
                            <?php
                            echo $former_residents;
                            ?>
                        </div>

                    </div>

                </div>

            </div>


            <div class="col-xl-3 col-md-6">

                <div class="summary-card stat-dark">

                    <div class="summary-icon assigned">
                        <i class="bi bi-house-check"></i>
                    </div>

                    <div>

                        <div class="summary-label">
                            Vacant Units
                        </div>

                        <div class="summary-value">
                            <?php
                            echo $vacant_units;
                            ?>
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             FORM + LIST
        ================================================== -->
        <div class="row g-4">


            <!-- =================================================
                 ADD / EDIT FORM
            ================================================== -->
            <div class="col-xl-4 col-lg-5">

                <div class="resident-panel">

                    <div class="resident-panel-body">


                        <div class="panel-heading">

                            <div class="panel-heading-icon">

                                <i class="<?php
                                echo $edit_resident
                                    ? 'bi bi-pencil-square'
                                    : 'bi bi-person-plus';
                                ?>"></i>

                            </div>

                            <div>

                                <h2>
                                    <?php
                                    echo $edit_resident
                                        ? 'Edit Resident'
                                        : 'Add New Resident';
                                    ?>
                                </h2>

                                <p>
                                    <?php
                                    echo $edit_resident
                                        ? 'Update resident information'
                                        : 'Create a new resident account';
                                    ?>
                                </p>

                            </div>

                        </div>


                        <?php if (!$edit_resident): ?>

                            <div class="password-note">

                                <i class="bi bi-key-fill"></i>

                                <div>
                                    New resident accounts use the
                                    default login password
                                    <strong>resident123</strong>.
                                </div>

                            </div>

                        <?php endif; ?>


                        <form method="POST">


                            <?php if ($edit_resident): ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?php
                                    echo (int)$edit_resident['id'];
                                    ?>"
                                >

                            <?php endif; ?>


                            <!-- NAME -->
                            <div class="mb-3">

                                <label class="resident-form-label">

                                    <i class="bi bi-person"></i>

                                    Full Name

                                </label>

                                <input
                                    type="text"
                                    name="name"
                                    class="form-control resident-input"
                                    placeholder="Enter resident name"
                                    value="<?php
                                    echo $edit_resident
                                        ? htmlspecialchars(
                                            $edit_resident['name']
                                        )
                                        : '';
                                    ?>"
                                    required
                                >

                            </div>


                            <!-- EMAIL -->
                            <div class="mb-3">

                                <label class="resident-form-label">

                                    <i class="bi bi-envelope"></i>

                                    Email Address

                                </label>

                                <input
                                    type="email"
                                    name="email"
                                    class="form-control resident-input"
                                    placeholder="name@example.com"
                                    value="<?php
                                    echo $edit_resident
                                        ? htmlspecialchars(
                                            $edit_resident['email']
                                        )
                                        : '';
                                    ?>"
                                    required
                                >

                            </div>


                            <!-- PHONE -->
                            <div class="mb-3">

                                <label class="resident-form-label">

                                    <i class="bi bi-telephone"></i>

                                    Phone Number

                                </label>

                                <input
                                    type="text"
                                    name="phone"
                                    class="form-control resident-input"
                                    placeholder="Enter phone number"
                                    value="<?php
                                    echo $edit_resident
                                        ? htmlspecialchars(
                                            $edit_resident['phone']
                                        )
                                        : '';
                                    ?>"
                                    required
                                >

                            </div>


                            <!-- MOVING DATE -->
                            <div class="mb-3">

                                <label class="resident-form-label">

                                    <i class="bi bi-calendar3"></i>

                                    Moving Date

                                </label>

                                <input
                                    type="date"
                                    name="moving_date"
                                    class="form-control resident-input"
                                    value="<?php
                                    echo $edit_resident
                                        ? htmlspecialchars(
                                            $edit_resident['moving_date']
                                        )
                                        : '';
                                    ?>"
                                    required
                                >

                            </div>


                            <!-- UNIT -->
                            <div class="mb-3">

                                <label class="resident-form-label">

                                    <i class="bi bi-building"></i>

                                    Assign Unit

                                </label>

                                <select
                                    name="unit_id"
                                    class="form-select resident-select"
                                    required
                                >

                                    <option value="">
                                        -- Select Unit --
                                    </option>

                                    <?php
                                    if ($all_units) {
                                        $all_units->data_seek(0);
                                    }

                                    while (
                                        $all_units &&
                                        $u = $all_units->fetch_assoc()
                                    ):
                                    ?>

                                        <option
                                            value="<?php
                                            echo (int)$u['id'];
                                            ?>"
                                            <?php
                                            echo (
                                                $edit_resident &&
                                                (int)$edit_resident['unit_id']
                                                ===
                                                (int)$u['id']
                                            )
                                                ? 'selected'
                                                : '';
                                            ?>
                                        >
                                            Unit
                                            <?php
                                            echo htmlspecialchars(
                                                $u['unit_number']
                                            );
                                            ?>

                                            (
                                            <?php
                                            echo ucfirst(
                                                $u['status']
                                            );
                                            ?>
                                            )

                                            - Rs.
                                            <?php
                                            echo number_format(
                                                $u['rent_amount']
                                            );
                                            ?>
                                        </option>

                                    <?php endwhile; ?>

                                </select>

                            </div>


                            <!-- STATUS -->
                            <div class="mb-4">

                                <label class="resident-form-label">

                                    <i class="bi bi-circle-half"></i>

                                    Status

                                </label>

                                <select
                                    name="status"
                                    class="form-select resident-select"
                                    required
                                >

                                    <option
                                        value="active"
                                        <?php
                                        echo (
                                            $edit_resident &&
                                            $edit_resident['status']
                                            === 'active'
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        Active
                                    </option>

                                    <option
                                        value="inactive"
                                        <?php
                                        echo (
                                            $edit_resident &&
                                            $edit_resident['status']
                                            === 'inactive'
                                        )
                                            ? 'selected'
                                            : '';
                                        ?>
                                    >
                                        Former Resident
                                    </option>

                                </select>

                            </div>


                            <?php if ($edit_resident): ?>

                                <button
                                    type="submit"
                                    name="update_resident"
                                    class="btn btn-resident-primary w-100"
                                >
                                    <i class="bi bi-check2-circle me-1"></i>
                                    Update Resident
                                </button>

                                <a
                                    href="residents.php"
                                    class="btn btn-resident-cancel w-100 mt-2"
                                >
                                    <i class="bi bi-x-lg me-1"></i>
                                    Cancel Edit
                                </a>

                            <?php else: ?>

                                <button
                                    type="submit"
                                    name="add_resident"
                                    class="btn btn-resident-primary w-100"
                                >
                                    <i class="bi bi-person-plus me-1"></i>
                                    Add Resident
                                </button>

                            <?php endif; ?>


                        </form>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 RESIDENT LIST
            ================================================== -->
            <div class="col-xl-8 col-lg-7">

                <div class="resident-panel">

                    <div class="resident-panel-body">


                        <div class="list-header">

                            <div class="list-title">

                                <div class="list-title-icon">
                                    <i class="bi bi-people"></i>
                                </div>

                                <div>

                                    <h2>
                                        All Residents
                                    </h2>

                                    <span>
                                        <?php
                                        echo $total_residents;
                                        ?>
                                        resident records
                                    </span>

                                </div>

                            </div>


                            <div class="search-box">

                                <i class="bi bi-search"></i>

                                <input
                                    type="text"
                                    id="searchInput"
                                    placeholder="Search resident..."
                                    autocomplete="off"
                                >

                            </div>

                        </div>


                        <div class="residents-table-wrap">

                            <table
                                class="residents-table"
                                id="residentsTable"
                            >

                                <thead>

                                    <tr>

                                        <th>Resident</th>
                                        <th>Phone</th>
                                        <th>Unit</th>
                                        <th>Rent</th>
                                        <th>Moving Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>

                                    </tr>

                                </thead>


                                <tbody>


                                <?php
                                if (
                                    $residents &&
                                    $residents->num_rows > 0
                                ):
                                ?>


                                    <?php
                                    while (
                                        $r = $residents->fetch_assoc()
                                    ):
                                    ?>

                                        <tr>


                                            <!-- RESIDENT -->
                                            <td>

                                                <div class="resident-person">

                                                    <div class="resident-mini-avatar">
                                                        <?php
                                                        echo htmlspecialchars(
                                                            strtoupper(
                                                                substr(
                                                                    $r['name'],
                                                                    0,
                                                                    1
                                                                )
                                                            )
                                                        );
                                                        ?>
                                                    </div>

                                                    <div>

                                                        <div class="resident-name">
                                                            <?php
                                                            echo htmlspecialchars(
                                                                $r['name']
                                                            );
                                                            ?>
                                                        </div>

                                                        <div class="resident-email">
                                                            <?php
                                                            echo htmlspecialchars(
                                                                $r['email']
                                                            );
                                                            ?>
                                                        </div>

                                                    </div>

                                                </div>

                                            </td>


                                            <!-- PHONE -->
                                            <td>

                                                <?php
                                                echo htmlspecialchars(
                                                    $r['phone']
                                                );
                                                ?>

                                            </td>


                                            <!-- UNIT -->
                                            <td>

                                                <?php
                                                if (
                                                    !empty(
                                                        $r['unit_number']
                                                    )
                                                ):
                                                ?>

                                                    <span class="unit-badge">

                                                        <i class="bi bi-door-closed"></i>

                                                        Unit
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $r['unit_number']
                                                        );
                                                        ?>

                                                    </span>

                                                <?php else: ?>

                                                    <span class="not-assigned">

                                                        <i class="bi bi-dash-circle me-1"></i>

                                                        Not assigned

                                                    </span>

                                                <?php endif; ?>

                                            </td>


                                            <!-- RENT -->
                                            <td>

                                                <?php
                                                if (
                                                    $r['rent_amount']
                                                    !== null
                                                ):
                                                ?>

                                                    <span class="rent-value">

                                                        Rs.
                                                        <?php
                                                        echo number_format(
                                                            $r['rent_amount']
                                                        );
                                                        ?>

                                                    </span>

                                                <?php else: ?>

                                                    <span>-</span>

                                                <?php endif; ?>

                                            </td>


                                            <!-- MOVING DATE -->
                                            <td>

                                                <?php
                                                echo !empty(
                                                    $r['moving_date']
                                                )
                                                    ? date(
                                                        'd M Y',
                                                        strtotime(
                                                            $r['moving_date']
                                                        )
                                                    )
                                                    : '-';
                                                ?>

                                            </td>


                                            <!-- STATUS -->
                                            <td>

                                                <?php
                                                if (
                                                    $r['status']
                                                    === 'active'
                                                ):
                                                ?>

                                                    <span
                                                        class="status-badge status-active"
                                                    >
                                                        Active
                                                    </span>

                                                <?php else: ?>

                                                    <span
                                                        class="status-badge status-inactive"
                                                    >
                                                        Inactive
                                                    </span>

                                                <?php endif; ?>

                                            </td>


                                            <!-- ACTIONS -->
                                            <td>

                                                <div class="action-group">


                                                    <!-- EDIT -->
                                                    <a
                                                        href="residents.php?edit=<?php
                                                        echo (int)$r['id'];
                                                        ?>"
                                                        class="action-btn action-edit"
                                                        title="Edit resident"
                                                        aria-label="Edit resident"
                                                    >
                                                        <i class="bi bi-pencil-fill"></i>
                                                    </a>


                                                    <!-- REMOVE ONLY IF ACTIVE -->
                                                    <?php
                                                    if (
                                                        $r['status']
                                                        === 'active'
                                                    ):
                                                    ?>

                                                        <a
                                                            href="residents.php?delete=<?php
                                                            echo (int)$r['id'];
                                                            ?>"
                                                            class="action-btn action-remove"
                                                            title="Deactivate resident"
                                                            aria-label="Deactivate resident"
                                                            onclick="return confirm('Mark this resident as Former Resident? payment history and records will be preserved.');"
                                                        >
                                                            <i class="bi bi-person-x-fill"></i>
                                                        </a>

                                                    <?php else: ?>

                                                        <span
                                                            class="action-disabled"
                                                            title="Resident already inactive"
                                                        >
                                                            <i class="bi bi-person-dash"></i>
                                                        </span>

                                                    <?php endif; ?>


                                                </div>

                                            </td>


                                        </tr>

                                    <?php endwhile; ?>


                                <?php else: ?>


                                    <tr>

                                        <td
                                            colspan="7"
                                            class="empty-residents"
                                        >

                                            <i class="bi bi-people"></i>

                                            No resident records found.

                                        </td>

                                    </tr>


                                <?php endif; ?>


                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- =========================================================
     SEARCH
========================================================= -->
<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const searchInput =
            document.getElementById('searchInput');

        if (!searchInput) {
            return;
        }

        searchInput.addEventListener(
            'keyup',
            function () {

                const filter =
                    this.value
                        .toLowerCase()
                        .trim();

                const rows =
                    document.querySelectorAll(
                        '#residentsTable tbody tr'
                    );

                rows.forEach(
                    function (row) {

                        if (
                            row.querySelector(
                                '.empty-residents'
                            )
                        ) {
                            return;
                        }

                        const text =
                            row.innerText.toLowerCase();

                        row.style.display =
                            text.includes(filter)
                                ? ''
                                : 'none';
                    }
                );

            }
        );

    }
);

</script>


</body>
</html>