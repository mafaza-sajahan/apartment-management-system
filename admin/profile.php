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

$user_id = (int)($_SESSION['user_id'] ?? 0);

$success = "";
$error = "";


/* =========================================================
   UPDATE PROFILE
========================================================= */
if (isset($_POST['update_profile'])) {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($name === '' || $email === '') {

        $error = "Name and email address are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        /* Check whether another user already uses this email */
        $checkStmt = $conn->prepare("
            SELECT id
            FROM users
            WHERE email = ?
              AND id != ?
            LIMIT 1
        ");

        $emailExists = false;

        if ($checkStmt) {

            $checkStmt->bind_param(
                "si",
                $email,
                $user_id
            );

            $checkStmt->execute();

            $checkResult =
                $checkStmt->get_result();

            if (
                $checkResult &&
                $checkResult->num_rows > 0
            ) {
                $emailExists = true;
            }

            $checkStmt->close();
        }

        if ($emailExists) {

            $error =
                "This email address is already used by another account.";

        } else {

            $stmt = $conn->prepare("
                UPDATE users
                SET
                    name = ?,
                    email = ?,
                    phone = ?
                WHERE id = ?
            ");

            if ($stmt) {

                $stmt->bind_param(
                    "sssi",
                    $name,
                    $email,
                    $phone,
                    $user_id
                );

                if ($stmt->execute()) {

                    $_SESSION['name'] = $name;

                    logActivity(
                        $conn,
                        $user_id,
                        $name,
                        'admin',
                        "Updated profile information",
                        'Profile'
                    );

                    $success =
                        "Profile updated successfully!";

                } else {

                    $error =
                        "Unable to update profile.";
                }

                $stmt->close();

            } else {

                $error =
                    "Unable to prepare profile update.";
            }
        }
    }
}


/* =========================================================
   CHANGE PASSWORD
========================================================= */
if (isset($_POST['change_password'])) {

    $old =
        $_POST['old_password'] ?? '';

    $new =
        $_POST['new_password'] ?? '';

    $confirm =
        $_POST['confirm_password'] ?? '';

    $passwordStmt = $conn->prepare("
        SELECT password
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    $storedPassword = null;

    if ($passwordStmt) {

        $passwordStmt->bind_param(
            "i",
            $user_id
        );

        $passwordStmt->execute();

        $passwordResult =
            $passwordStmt->get_result();

        if (
            $passwordResult &&
            $passwordResult->num_rows === 1
        ) {

            $userPasswordRow =
                $passwordResult->fetch_assoc();

            $storedPassword =
                $userPasswordRow['password']
                ?? null;
        }

        $passwordStmt->close();
    }

    if (!$storedPassword) {

        $error =
            "Unable to verify your account.";

    } elseif (!password_verify($old, $storedPassword)) {

        $error =
            "Current password is incorrect.";

    } elseif ($new !== $confirm) {

        $error =
            "New passwords do not match.";

    } elseif (strlen($new) < 6) {

        $error =
            "Password must be at least 6 characters.";

    } elseif (password_verify($new, $storedPassword)) {

        $error =
            "New password must be different from your current password.";

    } else {

        $hashed =
            password_hash(
                $new,
                PASSWORD_DEFAULT
            );

        $stmt = $conn->prepare("
            UPDATE users
            SET password = ?
            WHERE id = ?
        ");

        if ($stmt) {

            $stmt->bind_param(
                "si",
                $hashed,
                $user_id
            );

            if ($stmt->execute()) {

                logActivity(
                    $conn,
                    $user_id,
                    $_SESSION['name'],
                    'admin',
                    "Changed account password",
                    'Profile'
                );

                $success =
                    "Password changed successfully!";

            } else {

                $error =
                    "Unable to change password.";
            }

            $stmt->close();

        } else {

            $error =
                "Unable to prepare password update.";
        }
    }
}


/* =========================================================
   GET PROFILE
========================================================= */
$profile = null;

$profileStmt = $conn->prepare("
    SELECT *
    FROM users
    WHERE id = ?
    LIMIT 1
");

if ($profileStmt) {

    $profileStmt->bind_param(
        "i",
        $user_id
    );

    $profileStmt->execute();

    $profileResult =
        $profileStmt->get_result();

    if (
        $profileResult &&
        $profileResult->num_rows === 1
    ) {

        $profile =
            $profileResult->fetch_assoc();
    }

    $profileStmt->close();
}

if (!$profile) {

    session_destroy();

    header("Location: ../login.php");
    exit;
}


/* =========================================================
   GET STATS
========================================================= */
$total_residents = 0;
$total_units = 0;
$pending_rents = 0;
$my_activities = 0;


/* Total residents */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE role = 'resident'
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_residents =
        (int)($row['total'] ?? 0);
}


/* Total units */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM units
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_units =
        (int)($row['total'] ?? 0);
}


/* Pending rents */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM rents
    WHERE status = 'pending'
");

if ($result) {

    $row = $result->fetch_assoc();

    $pending_rents =
        (int)($row['total'] ?? 0);
}


/* My activities */
$activityStmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM activity_log
    WHERE user_id = ?
");

if ($activityStmt) {

    $activityStmt->bind_param(
        "i",
        $user_id
    );

    $activityStmt->execute();

    $activityResult =
        $activityStmt->get_result();

    if ($activityResult) {

        $row =
            $activityResult->fetch_assoc();

        $my_activities =
            (int)($row['total'] ?? 0);
    }

    $activityStmt->close();
}


/* =========================================================
   PROFILE DISPLAY VALUES
========================================================= */
$profile_name =
    $profile['name'] ?? 'Administrator';

$profile_email =
    $profile['email'] ?? '';

$profile_phone =
    trim($profile['phone'] ?? '');

$profile_initial =
    strtoupper(
        substr($profile_name, 0, 1)
    );

$admin_name =
    $_SESSION['name'] ?? $profile_name;

$admin_initial =
    strtoupper(
        substr($admin_name, 0, 1)
    );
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
    My Profile - Apartment Hub
</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
    rel="stylesheet"
>


<style>

/* =========================================================
   PROFESSIONAL PROFILE THEME
========================================================= */

:root {

    --pf-peacock: #102F30;
    --pf-peacock-soft: #183F40;

    --pf-sage: #627460;
    --pf-sage-dark: #4F6150;
    --pf-sage-light: #DDE5DC;
    --pf-sage-soft: #EEF3ED;

    --pf-latte: #B3A692;
    --pf-latte-light: #EAE4DB;
    --pf-latte-soft: #F3EFE9;

    --pf-snow: #FAF9F7;
    --pf-page: #F5F3EF;

    --pf-border: #DDD7CE;

    --pf-text: #102F30;
    --pf-text-medium: #596762;
    --pf-text-light: #8A918C;

    --pf-warning: #A27B43;
    --pf-warning-soft: #F4EAD9;

    --pf-danger: #A8574F;
    --pf-danger-soft: #F5E4E1;

    --pf-info: #587475;
    --pf-info-soft: #E4ECEB;

    --pf-shadow:
        0 5px 18px
        rgba(16, 47, 48, 0.055);

    --pf-shadow-hover:
        0 14px 34px
        rgba(16, 47, 48, 0.11);
}


/* =========================================================
   BODY
========================================================= */

body {

    background:
        linear-gradient(
            135deg,
            #F5F3EF 0%,
            #FAF9F7 55%,
            #F2EFEA 100%
        );

    color:
        var(--pf-text);
}


/* =========================================================
   TOPBAR
========================================================= */

.pf-topbar-left {

    display: flex;
    align-items: center;
    gap: 12px;

    min-width: 0;
}

.pf-page-title {

    margin: 0;

    display: flex;
    align-items: center;
    gap: 9px;

    color:
        var(--pf-peacock);

    font-size: 18px;
    font-weight: 750;
}

.pf-page-title i {

    color:
        var(--pf-sage);
}

.pf-admin-name {

    color:
        var(--pf-peacock);

    font-size: 13px;
    font-weight: 700;
}

.pf-admin-role {

    margin-top: 1px;

    color:
        var(--pf-text-light);

    font-size: 11px;
}


/* =========================================================
   PAGE
========================================================= */

.pf-page {

    padding: 28px;
}

.page-heading {

    margin-bottom: 24px;
}

.page-heading h1 {

    margin: 0 0 5px;

    color:
        var(--pf-peacock);

    font-size: 25px;
    font-weight: 800;

    letter-spacing: -0.45px;
}

.page-heading p {

    margin: 0;

    color:
        var(--pf-text-medium);

    font-size: 13px;
}


/* =========================================================
   ALERTS
========================================================= */

.pf-alert {

    margin-bottom: 18px;

    padding: 13px 16px;

    display: flex;
    align-items: center;
    gap: 10px;

    border-radius: 12px;

    font-size: 13px;
    font-weight: 650;
}

.pf-alert.success {

    background:
        var(--pf-sage-soft);

    color:
        var(--pf-sage-dark);

    border:
        1px solid #CBD8C9;
}

.pf-alert.error {

    background:
        var(--pf-danger-soft);

    color:
        var(--pf-danger);

    border:
        1px solid #E7C5C0;
}


/* =========================================================
   PANEL
========================================================= */

.pf-panel {

    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #F8F6F2 100%
        );

    border:
        1px solid var(--pf-border);

    border-radius: 18px;

    box-shadow:
        var(--pf-shadow);

    overflow: hidden;
}

.pf-panel-body {

    padding: 24px;
}


/* =========================================================
   PROFILE CARD
========================================================= */

.profile-card {

    position: relative;

    overflow: hidden;
}

.profile-card::before {

    content: "";

    position: absolute;

    top: 0;
    left: 0;

    width: 100%;
    height: 92px;

    background:
        linear-gradient(
            135deg,
            var(--pf-peacock),
            var(--pf-peacock-soft)
        );
}

.profile-content {

    position: relative;

    padding-top: 24px;

    text-align: center;
}

.profile-avatar {

    width: 92px;
    height: 92px;

    margin:
        18px auto
        14px;

    display: flex;
    align-items: center;
    justify-content: center;

    border:
        5px solid
        var(--pf-snow);

    border-radius: 50%;

    background:
        linear-gradient(
            135deg,
            var(--pf-latte),
            var(--pf-sage)
        );

    color: #FFFFFF;

    box-shadow:
        0 8px 20px
        rgba(16, 47, 48, 0.16);

    font-size: 34px;
    font-weight: 850;
}

.profile-name {

    margin:
        0 0 4px;

    color:
        var(--pf-peacock);

    font-size: 19px;
    font-weight: 850;
}

.profile-email {

    margin:
        0 0 11px;

    color:
        var(--pf-text-light);

    font-size: 12px;

    word-break: break-word;
}

.profile-role {

    display: inline-flex;
    align-items: center;
    gap: 6px;

    padding:
        6px 12px;

    border-radius: 20px;

    background:
        var(--pf-sage-soft);

    color:
        var(--pf-sage-dark);

    font-size: 10px;
    font-weight: 800;

    text-transform: uppercase;

    letter-spacing: 0.4px;
}

.profile-divider {

    margin:
        20px 0;

    border: none;

    border-top:
        1px solid
        var(--pf-border);

    opacity: 1;
}

.profile-detail {

    margin-bottom: 12px;

    display: flex;
    align-items: flex-start;
    gap: 10px;

    text-align: left;
}

.profile-detail:last-child {

    margin-bottom: 0;
}

.profile-detail-icon {

    width: 32px;
    height: 32px;

    min-width: 32px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 9px;

    background:
        var(--pf-latte-soft);

    color:
        #887864;

    font-size: 12px;
}

.profile-detail-label {

    color:
        var(--pf-text-light);

    font-size: 9px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.45px;
}

.profile-detail-value {

    margin-top: 1px;

    color:
        var(--pf-text-medium);

    font-size: 12px;
    font-weight: 650;

    word-break: break-word;
}


/* =========================================================
   STATS CARD
========================================================= */

.stats-title {

    margin-bottom: 15px;

    display: flex;
    align-items: center;
    gap: 9px;

    color:
        var(--pf-peacock);

    font-size: 14px;
    font-weight: 800;
}

.stats-title i {

    color:
        var(--pf-sage);
}

.stat-row {

    margin-bottom: 9px;

    padding:
        11px 12px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 10px;

    border:
        1px solid
        #E4DED5;

    border-radius: 10px;

    background:
        rgba(
            255,
            255,
            255,
            0.65
        );
}

.stat-row:last-child {

    margin-bottom: 0;
}

.stat-left {

    display: flex;
    align-items: center;
    gap: 9px;
}

.stat-icon {

    width: 30px;
    height: 30px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 8px;

    font-size: 11px;
}

.stat-icon.residents {

    background:
        var(--pf-sage-soft);

    color:
        var(--pf-sage-dark);
}

.stat-icon.units {

    background:
        var(--pf-info-soft);

    color:
        var(--pf-info);
}

.stat-icon.rents {

    background:
        var(--pf-warning-soft);

    color:
        var(--pf-warning);
}

.stat-icon.activities {

    background:
        var(--pf-latte-soft);

    color:
        #887864;
}

.stat-label {

    color:
        var(--pf-text-medium);

    font-size: 11px;
    font-weight: 650;
}

.stat-value {

    color:
        var(--pf-peacock);

    font-size: 15px;
    font-weight: 850;
}

.stat-value.warning {

    color:
        var(--pf-warning);
}



/* =========================================================
   FORM PANEL HEADER
========================================================= */

.panel-title {

    margin-bottom: 21px;

    display: flex;
    align-items: center;
    gap: 10px;
}

.panel-title-icon {

    width: 38px;
    height: 38px;

    min-width: 38px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background:
        var(--pf-sage-soft);

    color:
        var(--pf-sage-dark);

    font-size: 15px;
}

.panel-title-icon.password {

    background:
        var(--pf-latte-soft);

    color:
        #887864;
}

.panel-title h2 {

    margin: 0;

    color:
        var(--pf-peacock);

    font-size: 15px;
    font-weight: 800;
}

.panel-title span {

    margin-top: 2px;

    display: block;

    color:
        var(--pf-text-light);

    font-size: 10px;
}


/* =========================================================
   FORMS
========================================================= */

.form-label-custom {

    margin-bottom: 6px;

    color:
        var(--pf-text-medium);

    font-size: 11px;
    font-weight: 750;
}

.pf-input {

    min-height: 44px;

    border:
        1px solid
        var(--pf-border);

    border-radius: 10px;

    background: #FFFFFF;

    color:
        var(--pf-peacock);

    font-size: 12px;

    box-shadow:
        none !important;
}

.pf-input:focus {

    border-color:
        var(--pf-sage);

    box-shadow:
        0 0 0 3px
        rgba(98, 116, 96, 0.12)
        !important;
}

.pf-input:disabled {

    background:
        var(--pf-latte-soft);

    color:
        var(--pf-text-light);

    opacity: 1;
}


/* =========================================================
   PASSWORD INPUT
========================================================= */

.password-wrapper {

    position: relative;
}

.password-wrapper .pf-input {

    padding-right: 44px;
}

.password-toggle {

    position: absolute;

    top: 50%;
    right: 12px;

    transform:
        translateY(-50%);

    width: 28px;
    height: 28px;

    padding: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    border: none;

    background: transparent;

    color:
        var(--pf-text-light);

    font-size: 13px;
}

.password-toggle:hover {

    color:
        var(--pf-peacock);
}


/* =========================================================
   BUTTONS
========================================================= */

.btn-save {

    min-height: 43px;

    padding:
        9px 20px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 7px;

    border: none;

    border-radius: 10px;

    background:
        linear-gradient(
            135deg,
            var(--pf-peacock),
            var(--pf-peacock-soft)
        );

    color: #FFFFFF;

    font-size: 11px;
    font-weight: 750;

    transition:
        transform 0.18s ease,
        box-shadow 0.18s ease;
}

.btn-save:hover {

    color: #FFFFFF;

    transform:
        translateY(-1px);

    box-shadow:
        0 8px 18px
        rgba(16, 47, 48, 0.18);
}

.btn-password {

    min-height: 43px;

    padding:
        9px 20px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 7px;

    border:
        1px solid #D6CCBD;

    border-radius: 10px;

    background:
        var(--pf-latte-soft);

    color:
        #746653;

    font-size: 11px;
    font-weight: 750;

    transition:
        transform 0.18s ease,
        background 0.18s ease;
}

.btn-password:hover {

    background:
        var(--pf-latte);

    color: #FFFFFF;

    transform:
        translateY(-1px);
}


/* =========================================================
   PASSWORD NOTE
========================================================= */

.password-note {

    margin-bottom: 18px;

    padding:
        11px 13px;

    display: flex;
    align-items: flex-start;
    gap: 9px;

    border:
        1px solid #DDD1C1;

    border-radius: 10px;

    background:
        var(--pf-latte-soft);

    color:
        #746653;

    font-size: 10px;

    line-height: 1.5;
}

.password-note i {

    margin-top: 1px;

    color:
        var(--pf-warning);
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 991.98px) {

    .pf-page {

        padding:
            22px 20px;
    }
}


@media (max-width: 767.98px) {

    .pf-page {

        padding:
            18px 14px;
    }

    .pf-page-title {

        font-size: 15px;
    }

    .pf-admin-text {

        display: none;
    }

    .page-heading h1 {

        font-size: 21px;
    }

    .pf-panel-body {

        padding: 18px;
    }

    .btn-save,
    .btn-password {

        width: 100%;
    }
}


@media (max-width: 420px) {

    .pf-page {

        padding-left: 11px;
        padding-right: 11px;
    }

    .pf-page-title span {

        display: none;
    }

    .pf-panel-body {

        padding: 15px;
    }

    .profile-avatar {

        width: 82px;
        height: 82px;

        font-size: 30px;
    }
}

</style>

</head>


<body>

<?php include 'sidebar.php'; ?>


<div class="main-content">


    <!-- =====================================================
         TOPBAR
    ====================================================== -->
    <div class="topbar">


        <div class="pf-topbar-left">


            <button
                type="button"
                class="mobile-menu-btn"
                onclick="toggleAdminSidebar()"
                aria-label="Open navigation menu"
            >

                <i class="bi bi-list"></i>

            </button>


            <h5 class="pf-page-title">

                <i class="bi bi-person-circle"></i>

                <span>
                    My Profile
                </span>

            </h5>


        </div>


        <div class="admin-info">


            <div class="pf-admin-text">


                <div class="pf-admin-name">

                    <?php
                    echo htmlspecialchars(
                        $admin_name
                    );
                    ?>

                </div>


                <div class="pf-admin-role">

                    Administrator

                </div>


            </div>


            <div class="admin-avatar">

                <?php
                echo htmlspecialchars(
                    $admin_initial
                );
                ?>

            </div>


        </div>


    </div>


    <!-- =====================================================
         PAGE
    ====================================================== -->
    <div class="pf-page">


        <!-- PAGE HEADING -->
        <div class="page-heading">


            <h1>
                Account Settings
            </h1>


            <p>
                Manage your administrator profile
                and account security.
            </p>


        </div>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <?php if ($success): ?>


            <div class="pf-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>

                    <?php
                    echo htmlspecialchars(
                        $success
                    );
                    ?>

                </span>

            </div>


        <?php endif; ?>


        <?php if ($error): ?>


            <div class="pf-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>

                    <?php
                    echo htmlspecialchars(
                        $error
                    );
                    ?>

                </span>

            </div>


        <?php endif; ?>


        <!-- =================================================
             MAIN LAYOUT
        ================================================== -->
        <div class="row g-4">


            <!-- =================================================
                 LEFT SIDE
            ================================================== -->
            <div class="col-xl-4">


                <!-- PROFILE CARD -->
                <div class="pf-panel profile-card mb-4">


                    <div class="pf-panel-body profile-content">


                        <!-- AVATAR -->
                        <div class="profile-avatar">

                            <?php
                            echo htmlspecialchars(
                                $profile_initial
                            );
                            ?>

                        </div>


                        <!-- NAME -->
                        <h2 class="profile-name">

                            <?php
                            echo htmlspecialchars(
                                $profile_name
                            );
                            ?>

                        </h2>


                        <!-- EMAIL -->
                        <p class="profile-email">

                            <?php
                            echo htmlspecialchars(
                                $profile_email
                            );
                            ?>

                        </p>


                        <!-- ROLE -->
                        <span class="profile-role">

                            <i class="bi bi-shield-check"></i>

                            Administrator

                        </span>


                        <hr class="profile-divider">


                        <!-- PHONE -->
                        <div class="profile-detail">


                            <div class="profile-detail-icon">

                                <i class="bi bi-telephone"></i>

                            </div>


                            <div>


                                <div class="profile-detail-label">

                                    Phone Number

                                </div>


                                <div class="profile-detail-value">

                                    <?php
                                    echo htmlspecialchars(
                                        $profile_phone !== ''
                                        ? $profile_phone
                                        : 'Not set'
                                    );
                                    ?>

                                </div>


                            </div>


                        </div>


                        <!-- PROPERTY -->
                        <div class="profile-detail">


                            <div class="profile-detail-icon">

                                <i class="bi bi-building"></i>

                            </div>


                            <div>


                                <div class="profile-detail-label">

                                    Property

                                </div>


                                <div class="profile-detail-value">

                                    Apartment Hub

                                </div>


                            </div>


                        </div>


                        <!-- LOCATION -->
                        <div class="profile-detail">


                            <div class="profile-detail-icon">

                                <i class="bi bi-geo-alt"></i>

                            </div>


                            <div>


                                <div class="profile-detail-label">

                                    Location

                                </div>


                                <div class="profile-detail-value">

                                    Nawalapitiya, Sri Lanka

                                </div>


                            </div>


                        </div>


                    </div>


                </div>


                <!-- =================================================
                     STATS
                ================================================== -->
                <div class="pf-panel">


                    <div class="pf-panel-body">


                        <div class="stats-title">

                            <i class="bi bi-bar-chart"></i>

                            Management Overview

                        </div>


                        <!-- RESIDENTS -->
                        <div class="stat-row">


                            <div class="stat-left">


                                <div class="stat-icon residents">

                                    <i class="bi bi-people"></i>

                                </div>


                                <span class="stat-label">

                                    Total Residents

                                </span>


                            </div>


                            <span class="stat-value">

                                <?php
                                echo $total_residents;
                                ?>

                            </span>


                        </div>


                        <!-- UNITS -->
                        <div class="stat-row">


                            <div class="stat-left">


                                <div class="stat-icon units">

                                    <i class="bi bi-building"></i>

                                </div>


                                <span class="stat-label">

                                    Total Units

                                </span>


                            </div>


                            <span class="stat-value">

                                <?php
                                echo $total_units;
                                ?>

                            </span>


                        </div>


                        <!-- RENTS -->
                        <div class="stat-row">


                            <div class="stat-left">


                                <div class="stat-icon rents">

                                    <i class="bi bi-cash-coin"></i>

                                </div>


                                <span class="stat-label">

                                    Pending Rents

                                </span>


                            </div>


                            <span class="stat-value warning">

                                <?php
                                echo $pending_rents;
                                ?>

                            </span>


                        </div>


                        <!-- ACTIVITIES -->
                        <div class="stat-row">


                            <div class="stat-left">


                                <div class="stat-icon activities">

                                    <i class="bi bi-clock-history"></i>

                                </div>


                                <span class="stat-label">

                                    My Activities

                                </span>


                            </div>


                            <span class="stat-value">

                                <?php
                                echo $my_activities;
                                ?>

                            </span>


                        </div>


                    </div>


                </div>


            </div>


            <!-- =================================================
                 RIGHT SIDE
            ================================================== -->
            <div class="col-xl-8">


                <!-- =================================================
                     EDIT PROFILE
                ================================================== -->
                <div class="pf-panel mb-4">


                    <div class="pf-panel-body">


                        <div class="panel-title">


                            <div class="panel-title-icon">

                                <i class="bi bi-pencil-square"></i>

                            </div>


                            <div>


                                <h2>
                                    Edit Profile
                                </h2>


                                <span>
                                    Update your personal contact information
                                </span>


                            </div>


                        </div>


                        <form method="POST">


                            <div class="row g-3">


                                <!-- NAME -->
                                <div class="col-md-6">


                                    <label class="form-label-custom">

                                        Full Name

                                    </label>


                                    <input
                                        type="text"
                                        name="name"
                                        class="form-control pf-input"

                                        value="<?php
                                        echo htmlspecialchars(
                                            $profile_name
                                        );
                                        ?>"

                                        required
                                    >


                                </div>


                                <!-- EMAIL -->
                                <div class="col-md-6">


                                    <label class="form-label-custom">

                                        Email Address

                                    </label>


                                    <input
                                        type="email"
                                        name="email"
                                        class="form-control pf-input"

                                        value="<?php
                                        echo htmlspecialchars(
                                            $profile_email
                                        );
                                        ?>"

                                        required
                                    >


                                </div>


                                <!-- PHONE -->
                                <div class="col-md-6">


                                    <label class="form-label-custom">

                                        Phone Number

                                    </label>


                                    <input
                                        type="text"
                                        name="phone"
                                        class="form-control pf-input"

                                        value="<?php
                                        echo htmlspecialchars(
                                            $profile_phone
                                        );
                                        ?>"

                                        placeholder="Enter phone number"
                                    >


                                </div>


                                <!-- ROLE -->
                                <div class="col-md-6">


                                    <label class="form-label-custom">

                                        Account Role

                                    </label>


                                    <input
                                        type="text"
                                        class="form-control pf-input"
                                        value="Administrator"
                                        disabled
                                    >


                                </div>


                                <!-- BUTTON -->
                                <div class="col-12 pt-1">


                                    <button
                                        type="submit"
                                        name="update_profile"
                                        class="btn-save"
                                    >

                                        <i class="bi bi-check-circle"></i>

                                        Save Changes

                                    </button>


                                </div>


                            </div>


                        </form>


                    </div>


                </div>


                <!-- =================================================
                     CHANGE PASSWORD
                ================================================== -->
                <div class="pf-panel">


                    <div class="pf-panel-body">


                        <div class="panel-title">


                            <div class="panel-title-icon password">

                                <i class="bi bi-shield-lock"></i>

                            </div>


                            <div>


                                <h2>
                                    Change Password
                                </h2>


                                <span>
                                    Update your administrator account password
                                </span>


                            </div>


                        </div>


                        <!-- SECURITY NOTE -->
                        <div class="password-note">


                            <i class="bi bi-info-circle-fill"></i>


                            <span>

                                Your new password must contain
                                at least 6 characters and should
                                be different from your current password.

                            </span>


                        </div>


                        <form method="POST">


                            <div class="row g-3">


                                <!-- CURRENT PASSWORD -->
                                <div class="col-12">


                                    <label class="form-label-custom">

                                        Current Password

                                    </label>


                                    <div class="password-wrapper">


                                        <input
                                            type="password"
                                            name="old_password"
                                            id="oldPassword"
                                            class="form-control pf-input"

                                            placeholder="Enter current password"

                                            required
                                        >


                                        <button
                                            type="button"
                                            class="password-toggle"

                                            onclick="
                                                togglePassword(
                                                    'oldPassword',
                                                    this
                                                )
                                            "

                                            aria-label="Show or hide current password"
                                        >

                                            <i class="bi bi-eye"></i>

                                        </button>


                                    </div>


                                </div>


                                <!-- NEW PASSWORD -->
                                <div class="col-md-6">


                                    <label class="form-label-custom">

                                        New Password

                                    </label>


                                    <div class="password-wrapper">


                                        <input
                                            type="password"
                                            name="new_password"
                                            id="newPassword"
                                            class="form-control pf-input"

                                            placeholder="Enter new password"

                                            minlength="6"

                                            required
                                        >


                                        <button
                                            type="button"
                                            class="password-toggle"

                                            onclick="
                                                togglePassword(
                                                    'newPassword',
                                                    this
                                                )
                                            "

                                            aria-label="Show or hide new password"
                                        >

                                            <i class="bi bi-eye"></i>

                                        </button>


                                    </div>


                                </div>


                                <!-- CONFIRM PASSWORD -->
                                <div class="col-md-6">


                                    <label class="form-label-custom">

                                        Confirm New Password

                                    </label>


                                    <div class="password-wrapper">


                                        <input
                                            type="password"
                                            name="confirm_password"
                                            id="confirmPassword"
                                            class="form-control pf-input"

                                            placeholder="Repeat new password"

                                            minlength="6"

                                            required
                                        >


                                        <button
                                            type="button"
                                            class="password-toggle"

                                            onclick="
                                                togglePassword(
                                                    'confirmPassword',
                                                    this
                                                )
                                            "

                                            aria-label="Show or hide confirmation password"
                                        >

                                            <i class="bi bi-eye"></i>

                                        </button>


                                    </div>


                                </div>


                                <!-- BUTTON -->
                                <div class="col-12 pt-1">


                                    <button
                                        type="submit"
                                        name="change_password"
                                        class="btn-password"
                                    >

                                        <i class="bi bi-shield-lock"></i>

                                        Change Password

                                    </button>


                                </div>


                            </div>


                        </form>


                    </div>


                </div>


            </div>


        </div>


    </div>


</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>


<script>

/* =========================================================
   PASSWORD SHOW / HIDE
========================================================= */
function togglePassword(inputId, button) {

    const input =
        document.getElementById(inputId);

    const icon =
        button.querySelector('i');

    if (!input || !icon) {
        return;
    }

    if (input.type === 'password') {

        input.type = 'text';

        icon.classList.remove(
            'bi-eye'
        );

        icon.classList.add(
            'bi-eye-slash'
        );

    } else {

        input.type = 'password';

        icon.classList.remove(
            'bi-eye-slash'
        );

        icon.classList.add(
            'bi-eye'
        );
    }
}

</script>


</body>

</html>