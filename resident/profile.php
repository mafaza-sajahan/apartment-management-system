<?php
session_start();

require '../db.php';
require '../log_activity.php';


/* =========================================================
   ACCESS CONTROL
========================================================= */

if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != 'resident'
) {
    header("Location: ../login.php");
    exit;
}


$user_id = (int) $_SESSION['user_id'];

$success = "";
$error = "";


/* =========================================================
   UPDATE PROFILE
========================================================= */

if (isset($_POST['update_profile'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);


    /* BASIC VALIDATION */

    if ($name === '') {

        $error = "Full name is required.";

    } elseif ($email === '') {

        $error = "Email address is required.";

    } elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $error =
            "Please enter a valid email address.";

    } else {


        /* CHECK WHETHER EMAIL IS ALREADY USED */

        $check = $conn->prepare("
            SELECT id
            FROM users
            WHERE email = ?
            AND id != ?
            LIMIT 1
        ");

        $check->bind_param(
            "si",
            $email,
            $user_id
        );

        $check->execute();

        $duplicate =
            $check->get_result();


        if ($duplicate->num_rows > 0) {

            $error =
                "This email address is already used by another account.";

        } else {


            /* UPDATE PROFILE */

            $stmt = $conn->prepare("
                UPDATE users
                SET
                    name = ?,
                    email = ?,
                    phone = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "sssi",
                $name,
                $email,
                $phone,
                $user_id
            );


            if ($stmt->execute()) {

                /* UPDATE SESSION NAME */

                $_SESSION['name'] = $name;


                /* ACTIVITY LOG */

                logActivity(
                    $conn,
                    $user_id,
                    $name,
                    'resident',
                    "Updated profile information",
                    'Profile'
                );


                $success =
                    "Profile updated successfully!";

            } else {

                $error =
                    "Something went wrong while updating your profile.";
            }
        }
    }
}


/* =========================================================
   CHANGE PASSWORD
========================================================= */

if (isset($_POST['change_password'])) {

    $old =
        $_POST['old_password'];

    $new =
        $_POST['new_password'];

    $confirm =
        $_POST['confirm_password'];


    /* GET CURRENT PASSWORD */

    $stmt = $conn->prepare("
        SELECT password
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->bind_param(
        "i",
        $user_id
    );

    $stmt->execute();

    $user =
        $stmt->get_result()->fetch_assoc();


    /* VALIDATION */

    if (
        !$user ||
        !password_verify(
            $old,
            $user['password']
        )
    ) {

        $error =
            "Current password is incorrect.";

    } elseif ($new !== $confirm) {

        $error =
            "New passwords do not match.";

    } elseif (strlen($new) < 6) {

        $error =
            "Password must be at least 6 characters.";

    } else {


        /* HASH NEW PASSWORD */

        $hashed =
            password_hash(
                $new,
                PASSWORD_DEFAULT
            );


        /* UPDATE PASSWORD */

        $stmt = $conn->prepare("
            UPDATE users
            SET password = ?
            WHERE id = ?
        ");

        $stmt->bind_param(
            "si",
            $hashed,
            $user_id
        );


        if ($stmt->execute()) {


            /* ACTIVITY LOG */

            logActivity(
                $conn,
                $user_id,
                $_SESSION['name'],
                'resident',
                "Changed account password",
                'Profile'
            );


            $success =
                "Password changed successfully!";

        } else {

            $error =
                "Unable to change password.";
        }
    }
}


/* =========================================================
   GET PROFILE WITH UNIT INFORMATION
========================================================= */

$stmt = $conn->prepare("
    SELECT
        users.*,
        units.unit_number,
        units.bedrooms,
        units.bathrooms,
        units.rent_amount
    FROM users

    LEFT JOIN units
        ON users.unit_id = units.id

    WHERE users.id = ?

    LIMIT 1
");

$stmt->bind_param(
    "i",
    $user_id
);

$stmt->execute();

$profile =
    $stmt->get_result()->fetch_assoc();


/* =========================================================
   GET MY STATISTICS
========================================================= */


/* PAID RENTS */

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM rents
    WHERE resident_id = ?
    AND status = 'paid'
");

$stmt->bind_param(
    "i",
    $user_id
);

$stmt->execute();

$paid_rents =
    (int) $stmt
        ->get_result()
        ->fetch_assoc()['total'];



/* PENDING BILLS */

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM utility_bills
    WHERE resident_id = ?
    AND status = 'pending'
");

$stmt->bind_param(
    "i",
    $user_id
);

$stmt->execute();

$pending_bills =
    (int) $stmt
        ->get_result()
        ->fetch_assoc()['total'];



/* MY COMPLAINTS */

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM requests
    WHERE resident_id = ?
    AND type = 'complaint'
");

$stmt->bind_param(
    "i",
    $user_id
);

$stmt->execute();

$my_complaints =
    (int) $stmt
        ->get_result()
        ->fetch_assoc()['total'];



/* MY ACTIVITIES */

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM activity_log
    WHERE user_id = ?
");

$stmt->bind_param(
    "i",
    $user_id
);

$stmt->execute();

$my_activities =
    (int) $stmt
        ->get_result()
        ->fetch_assoc()['total'];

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


    <!-- BOOTSTRAP -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- BOOTSTRAP ICONS -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
        rel="stylesheet"
    >


    <style>

        /* =====================================================
           PAGE
        ===================================================== */

        .profile-page {

            padding: 30px;

        }


        .page-heading {

            margin-bottom: 25px;

        }


        .page-heading h2 {

            color: #0E1B48;

            font-size: 28px;

            font-weight: 750;

            margin-bottom: 5px;

        }


        .page-heading p {

            color: #5F6F78;

            font-size: 13px;

            margin: 0;

        }



        /* =====================================================
           ALERT MESSAGES
        ===================================================== */

        .profile-alert {

            border: none;

            border-radius: 13px;

            padding: 14px 17px;

            display: flex;

            align-items: center;

            gap: 10px;

            font-size: 12px;

            font-weight: 650;

            margin-bottom: 20px;

        }


        .profile-alert-success {

            background: #DCE6DE;

            color: #3F594A;

        }


        .profile-alert-error {

            background: #E8D5D5;

            color: #7A4545;

        }



        /* =====================================================
           GENERAL CARD
        ===================================================== */

        .profile-content-card {

            background: #ffffff;

            border: none;

            border-radius: 18px;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.08);

        }


        .profile-card-body {

            padding: 25px;

        }



        /* =====================================================
           MAIN PROFILE CARD
        ===================================================== */

        .main-profile-card {

            background: #ffffff;

            border-radius: 18px;

            padding: 28px 24px;

            text-align: center;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.08);

        }



        /* PROFILE AVATAR */

        .profile-avatar-large {

            width: 95px;

            height: 95px;

            background: #4F6259;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            margin: 0 auto 16px;

            font-size: 37px;

            font-weight: 800;

            color: #ffffff;

            box-shadow:
                0 8px 20px rgba(79, 98, 89, 0.25);

        }



        /* PROFILE NAME */

        .profile-name {

            color: #0E1B48;

            font-size: 20px;

            font-weight: 750;

            margin-bottom: 4px;

        }


        .profile-email {

            color: #87939A;

            font-size: 12px;

            margin-bottom: 12px;

            word-break: break-word;

        }



        /* RESIDENT BADGE */

        .resident-badge {

            display: inline-flex;

            align-items: center;

            gap: 6px;

            background: #DCE6DE;

            color: #3F594A;

            border-radius: 20px;

            padding: 6px 14px;

            font-size: 11px;

            font-weight: 700;

        }



        /* PROFILE DIVIDER */

        .profile-divider {

            border: none;

            border-top: 1px solid #E6DED3;

            margin: 22px 0;

        }



        /* PROFILE DETAIL */

        .profile-detail-item {

            display: flex;

            align-items: center;

            gap: 11px;

            padding: 9px 0;

            text-align: left;

        }


        .profile-detail-icon {

            width: 35px;

            height: 35px;

            background: #E6DED3;

            color: #4F6259;

            border-radius: 10px;

            display: flex;

            align-items: center;

            justify-content: center;

            flex-shrink: 0;

            font-size: 14px;

        }


        .profile-detail-text {

            min-width: 0;

        }


        .profile-detail-label {

            color: #8A9891;

            font-size: 9px;

            text-transform: uppercase;

            letter-spacing: 0.5px;

            font-weight: 700;

            margin-bottom: 1px;

        }


        .profile-detail-value {

            color: #0E1B48;

            font-size: 12px;

            font-weight: 650;

            word-break: break-word;

        }



        /* =====================================================
           UNIT CARD
        ===================================================== */

        .unit-card {

            background: #4F6259;

            border-radius: 18px;

            padding: 25px;

            text-align: center;

            box-shadow:
                0 8px 24px rgba(79, 98, 89, 0.20);

        }


        .unit-icon {

            width: 58px;

            height: 58px;

            background: #F7F5F0;

            border-radius: 16px;

            display: flex;

            align-items: center;

            justify-content: center;

            margin: 0 auto 13px;

            color: #4F6259;

            font-size: 25px;

        }


        .unit-label {

            color: #D9E0DA;

            font-size: 10px;

            font-weight: 700;

            letter-spacing: 1px;

            text-transform: uppercase;

        }


        .unit-number {

            color: #ffffff;

            font-size: 27px;

            font-weight: 800;

            margin: 4px 0;

        }


        .unit-details {

            color: #D9E0DA;

            font-size: 11px;

        }



        /* =====================================================
           MY STATS CARD
        ===================================================== */

        .stats-title {

            color: #0E1B48;

            font-size: 15px;

            font-weight: 750;

            margin-bottom: 17px;

        }


        .stat-list-item {

            background: #F7F5F0;

            border-radius: 12px;

            padding: 12px 13px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-bottom: 9px;

        }


        .stat-list-item:last-child {

            margin-bottom: 0;

        }


        .stat-left {

            display: flex;

            align-items: center;

            gap: 9px;

        }


        .stat-small-icon {

            width: 31px;

            height: 31px;

            background: #E6DED3;

            color: #4F6259;

            border-radius: 9px;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 13px;

        }


        .stat-list-label {

            color: #4E5D63;

            font-size: 11px;

            font-weight: 600;

        }


        .stat-list-value {

            color: #4F6259;

            font-size: 16px;

            font-weight: 800;

        }



        /* =====================================================
           FORM SECTION HEADER
        ===================================================== */

        .form-section-header {

            display: flex;

            align-items: center;

            gap: 12px;

            margin-bottom: 22px;

        }


        .form-section-icon {

            width: 43px;

            height: 43px;

            background: #E6DED3;

            color: #4F6259;

            border-radius: 12px;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 18px;

            flex-shrink: 0;

        }


        .form-section-header h6 {

            color: #0E1B48;

            font-size: 16px;

            font-weight: 750;

            margin: 0;

        }


        .form-section-header small {

            color: #87939A;

            font-size: 11px;

        }



        /* =====================================================
           FORM CONTROLS
        ===================================================== */

        .profile-form-label {

            color: #4E5D63;

            font-size: 11px;

            font-weight: 700;

            margin-bottom: 6px;

        }


        .profile-form-control {

            border: 1px solid #DDE3DF;

            border-radius: 11px;

            padding: 11px 13px;

            font-size: 12px;

            color: #0E1B48;

            background: #ffffff;

            transition:
                border-color 0.2s ease,
                box-shadow 0.2s ease;

        }


        .profile-form-control:focus {

            border-color: #4F6259;

            box-shadow:
                0 0 0 3px rgba(79, 98, 89, 0.12);

            outline: none;

        }


        .profile-form-control:disabled {

            background: #F7F5F0;

            color: #87939A;

        }



        /* =====================================================
           PASSWORD INPUT
        ===================================================== */

        .password-wrapper {

            position: relative;

        }


        .password-wrapper .profile-form-control {

            padding-right: 43px;

        }


        .password-toggle {

            position: absolute;

            right: 12px;

            top: 50%;

            transform: translateY(-50%);

            border: none;

            background: transparent;

            color: #87939A;

            cursor: pointer;

            padding: 3px;

        }


        .password-toggle:hover {

            color: #4F6259;

        }



        /* =====================================================
           BUTTONS
        ===================================================== */

        .save-profile-btn {

            background: #4F6259;

            color: #ffffff;

            border: none;

            border-radius: 11px;

            padding: 11px 23px;

            font-size: 12px;

            font-weight: 700;

            transition: all 0.25s ease;

        }


        .save-profile-btn:hover {

            background: #3F5148;

            color: #ffffff;

            transform: translateY(-2px);

            box-shadow:
                0 7px 16px rgba(79, 98, 89, 0.20);

        }


        .change-password-btn {

            background: #E6DED3;

            color: #5F5144;

            border: none;

            border-radius: 11px;

            padding: 11px 23px;

            font-size: 12px;

            font-weight: 750;

            transition: all 0.25s ease;

        }


        .change-password-btn:hover {

            background: #D8CCBE;

            color: #4F4339;

            transform: translateY(-2px);

            box-shadow:
                0 7px 16px rgba(95, 81, 68, 0.12);

        }



        /* =====================================================
           PASSWORD INFO
        ===================================================== */

        .password-info {

            background: #F7F5F0;

            border-left: 4px solid #4F6259;

            border-radius: 11px;

            padding: 12px 14px;

            margin-bottom: 20px;

            display: flex;

            gap: 9px;

            align-items: flex-start;

        }


        .password-info i {

            color: #4F6259;

            font-size: 14px;

            margin-top: 1px;

        }


        .password-info span {

            color: #65736C;

            font-size: 10px;

            line-height: 1.6;

        }



        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 768px) {

            .profile-page {

                padding: 18px;

            }


            .page-heading h2 {

                font-size: 23px;

            }


            .main-profile-card {

                padding: 24px 18px;

            }


            .profile-card-body {

                padding: 20px;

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


        <h5>

            <i class="bi bi-person-circle me-2"></i>

            My Profile

        </h5>


        <div class="admin-info">


            <div style="text-align:right;">


                <div style="
                    font-size:13px;
                    font-weight:650;
                    color:#0E1B48;
                ">

                    <?php
                    echo htmlspecialchars(
                        $_SESSION['name']
                    );
                    ?>

                </div>


                <div style="
                    font-size:11px;
                    color:#87A7D0;
                ">

                    Resident

                </div>


            </div>


            <div class="admin-avatar">

                <?php
                echo strtoupper(
                    substr(
                        $_SESSION['name'],
                        0,
                        1
                    )
                );
                ?>

            </div>


        </div>

    </div>



    <!-- =====================================================
         PAGE CONTENT
    ====================================================== -->

    <div class="profile-page">


        <!-- PAGE HEADING -->

        <div class="page-heading">

            <h2>My Profile</h2>

            <p>
                Manage your personal information,
                unit details and account security.
            </p>

        </div>



        <!-- =================================================
             SUCCESS MESSAGE
        ================================================== -->

        <?php if ($success): ?>

            <div class="
                profile-alert
                profile-alert-success
            ">

                <i class="
                    bi
                    bi-check-circle-fill
                "></i>

                <?php
                echo htmlspecialchars(
                    $success
                );
                ?>

            </div>

        <?php endif; ?>



        <!-- =================================================
             ERROR MESSAGE
        ================================================== -->

        <?php if ($error): ?>

            <div class="
                profile-alert
                profile-alert-error
            ">

                <i class="
                    bi
                    bi-exclamation-circle-fill
                "></i>

                <?php
                echo htmlspecialchars(
                    $error
                );
                ?>

            </div>

        <?php endif; ?>



        <div class="row g-4">


            <!-- =================================================
                 LEFT COLUMN
            ================================================== -->

            <div class="col-lg-4">


                <!-- =============================================
                     PROFILE CARD
                ============================================== -->

                <div class="
                    main-profile-card
                    mb-4
                ">


                    <!-- AVATAR -->

                    <div class="profile-avatar-large">

                        <?php
                        echo strtoupper(
                            substr(
                                $profile['name'],
                                0,
                                1
                            )
                        );
                        ?>

                    </div>



                    <!-- NAME -->

                    <div class="profile-name">

                        <?php
                        echo htmlspecialchars(
                            $profile['name']
                        );
                        ?>

                    </div>



                    <!-- EMAIL -->

                    <div class="profile-email">

                        <?php
                        echo htmlspecialchars(
                            $profile['email']
                        );
                        ?>

                    </div>



                    <!-- ROLE BADGE -->

                    <span class="resident-badge">

                        <i class="bi bi-house-fill"></i>

                        Resident

                    </span>



                    <hr class="profile-divider">



                    <!-- PHONE -->

                    <div class="profile-detail-item">


                        <div class="profile-detail-icon">

                            <i class="bi bi-telephone"></i>

                        </div>


                        <div class="profile-detail-text">

                            <div class="profile-detail-label">

                                Phone Number

                            </div>


                            <div class="profile-detail-value">

                                <?php
                                echo !empty($profile['phone'])
                                    ? htmlspecialchars($profile['phone'])
                                    : 'Not set';
                                ?>

                            </div>

                        </div>

                    </div>



                    <!-- UNIT -->

                    <div class="profile-detail-item">


                        <div class="profile-detail-icon">

                            <i class="bi bi-house-door"></i>

                        </div>


                        <div class="profile-detail-text">

                            <div class="profile-detail-label">

                                Assigned Unit

                            </div>


                            <div class="profile-detail-value">

                                <?php
                                echo !empty($profile['unit_number'])
                                    ? 'Unit ' . htmlspecialchars($profile['unit_number'])
                                    : 'Not assigned';
                                ?>

                            </div>

                        </div>

                    </div>



                    <!-- MOVING DATE -->

                    <div class="profile-detail-item">


                        <div class="profile-detail-icon">

                            <i class="bi bi-calendar3"></i>

                        </div>


                        <div class="profile-detail-text">

                            <div class="profile-detail-label">

                                Moving Date

                            </div>


                            <div class="profile-detail-value">

                                <?php

                                if (!empty($profile['moving_date'])) {

                                    echo date(
                                        'd M Y',
                                        strtotime(
                                            $profile['moving_date']
                                        )
                                    );

                                } else {

                                    echo 'Not set';
                                }

                                ?>

                            </div>

                        </div>

                    </div>



                    <!-- MONTHLY RENT -->

                    <div class="profile-detail-item">


                        <div class="profile-detail-icon">

                            <i class="bi bi-cash-coin"></i>

                        </div>


                        <div class="profile-detail-text">

                            <div class="profile-detail-label">

                                Monthly Rent

                            </div>


                            <div class="profile-detail-value">

                                Rs.
                                <?php
                                echo number_format(
                                    $profile['rent_amount'] ?? 0
                                );
                                ?>

                            </div>

                        </div>

                    </div>


                </div>



                <!-- =============================================
                     UNIT INFORMATION
                ============================================== -->

                <?php if (!empty($profile['unit_number'])): ?>


                    <div class="unit-card mb-4">


                        <div class="unit-icon">

                            <i class="bi bi-house-door-fill"></i>

                        </div>


                        <div class="unit-label">

                            My Unit

                        </div>


                        <div class="unit-number">

                            Unit
                            <?php
                            echo htmlspecialchars(
                                $profile['unit_number']
                            );
                            ?>

                        </div>


                        <div class="unit-details">

                            <?php
                            echo (int) $profile['bedrooms'];
                            ?>
                            Bedroom

                            &nbsp;·&nbsp;

                            <?php
                            echo (int) $profile['bathrooms'];
                            ?>
                            Bathroom

                        </div>


                    </div>


                <?php endif; ?>



                <!-- =============================================
                     MY STATS
                ============================================== -->

                <div class="profile-content-card">


                    <div class="profile-card-body">


                        <div class="stats-title">

                            My Stats

                        </div>



                        <!-- PAID RENTS -->

                        <div class="stat-list-item">


                            <div class="stat-left">


                                <div class="stat-small-icon">

                                    <i class="bi bi-cash-coin"></i>

                                </div>


                                <span class="stat-list-label">

                                    Paid Rents

                                </span>


                            </div>


                            <span class="stat-list-value">

                                <?php
                                echo $paid_rents;
                                ?>

                            </span>


                        </div>



                        <!-- PENDING BILLS -->

                        <div class="stat-list-item">


                            <div class="stat-left">


                                <div class="stat-small-icon">

                                    <i class="bi bi-lightning-charge"></i>

                                </div>


                                <span class="stat-list-label">

                                    Pending Bills

                                </span>


                            </div>


                            <span class="stat-list-value">

                                <?php
                                echo $pending_bills;
                                ?>

                            </span>


                        </div>



                        <!-- COMPLAINTS -->

                        <div class="stat-list-item">


                            <div class="stat-left">


                                <div class="stat-small-icon">

                                    <i class="bi bi-chat-left-text"></i>

                                </div>


                                <span class="stat-list-label">

                                    My Complaints

                                </span>


                            </div>


                            <span class="stat-list-value">

                                <?php
                                echo $my_complaints;
                                ?>

                            </span>


                        </div>



                        <!-- ACTIVITIES -->

                        <div class="stat-list-item">


                            <div class="stat-left">


                                <div class="stat-small-icon">

                                    <i class="bi bi-clock-history"></i>

                                </div>


                                <span class="stat-list-label">

                                    My Activities

                                </span>


                            </div>


                            <span class="stat-list-value">

                                <?php
                                echo $my_activities;
                                ?>

                            </span>


                        </div>


                    </div>

                </div>


            </div>



            <!-- =================================================
                 RIGHT COLUMN
            ================================================== -->

            <div class="col-lg-8">


                <!-- =============================================
                     EDIT PROFILE
                ============================================== -->

                <div class="
                    profile-content-card
                    mb-4
                ">


                    <div class="profile-card-body">


                        <!-- HEADER -->

                        <div class="form-section-header">


                            <div class="form-section-icon">

                                <i class="bi bi-pencil-square"></i>

                            </div>


                            <div>

                                <h6>
                                    Edit My Profile
                                </h6>

                                <small>
                                    Update your personal contact information
                                </small>

                            </div>


                        </div>



                        <!-- FORM -->

                        <form method="POST">


                            <div class="row g-3">


                                <!-- FULL NAME -->

                                <div class="col-md-6">


                                    <label class="profile-form-label">

                                        Full Name

                                    </label>


                                    <input
                                        type="text"
                                        name="name"
                                        class="
                                            form-control
                                            profile-form-control
                                        "
                                        value="<?php
                                            echo htmlspecialchars(
                                                $profile['name']
                                            );
                                        ?>"
                                        required
                                    >


                                </div>



                                <!-- EMAIL -->

                                <div class="col-md-6">


                                    <label class="profile-form-label">

                                        Email Address

                                    </label>


                                    <input
                                        type="email"
                                        name="email"
                                        class="
                                            form-control
                                            profile-form-control
                                        "
                                        value="<?php
                                            echo htmlspecialchars(
                                                $profile['email']
                                            );
                                        ?>"
                                        required
                                    >


                                </div>



                                <!-- PHONE -->

                                <div class="col-md-6">


                                    <label class="profile-form-label">

                                        Phone Number

                                    </label>


                                    <input
                                        type="text"
                                        name="phone"
                                        class="
                                            form-control
                                            profile-form-control
                                        "
                                        value="<?php
                                            echo htmlspecialchars(
                                                $profile['phone'] ?? ''
                                            );
                                        ?>"
                                        placeholder="Enter phone number"
                                    >


                                </div>



                                <!-- UNIT NUMBER -->

                                <div class="col-md-6">


                                    <label class="profile-form-label">

                                        Unit Number

                                    </label>


                                    <input
                                        type="text"
                                        class="
                                            form-control
                                            profile-form-control
                                        "
                                        value="<?php
                                            echo !empty(
                                                $profile['unit_number']
                                            )
                                            ? 'Unit ' .
                                                htmlspecialchars(
                                                    $profile['unit_number']
                                                )
                                            : 'Not assigned';
                                        ?>"
                                        disabled
                                    >


                                </div>



                                <!-- SAVE BUTTON -->

                                <div class="col-12 mt-4">


                                    <button
                                        type="submit"
                                        name="update_profile"
                                        class="save-profile-btn"
                                    >

                                        <i class="
                                            bi
                                            bi-check-circle
                                            me-2
                                        "></i>

                                        Save Changes

                                    </button>


                                </div>


                            </div>


                        </form>


                    </div>

                </div>



                <!-- =============================================
                     CHANGE PASSWORD
                ============================================== -->

                <div class="profile-content-card">


                    <div class="profile-card-body">


                        <!-- HEADER -->

                        <div class="form-section-header">


                            <div class="form-section-icon">

                                <i class="bi bi-shield-lock"></i>

                            </div>


                            <div>

                                <h6>
                                    Change Password
                                </h6>

                                <small>
                                    Keep your Apartment Hub account secure
                                </small>

                            </div>


                        </div>



                        <!-- PASSWORD INFO -->

                        <div class="password-info">


                            <i class="bi bi-info-circle-fill"></i>


                            <span>

                                Your new password must contain at least
                                6 characters. For better security, use a
                                combination of letters, numbers and symbols.

                            </span>


                        </div>



                        <!-- PASSWORD FORM -->

                        <form method="POST">


                            <div class="row g-3">


                                <!-- CURRENT PASSWORD -->

                                <div class="col-12">


                                    <label class="profile-form-label">

                                        Current Password

                                    </label>


                                    <div class="password-wrapper">


                                        <input
                                            type="password"
                                            name="old_password"
                                            id="oldPassword"
                                            class="
                                                form-control
                                                profile-form-control
                                            "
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
                                        >

                                            <i class="bi bi-eye"></i>

                                        </button>


                                    </div>


                                </div>



                                <!-- NEW PASSWORD -->

                                <div class="col-md-6">


                                    <label class="profile-form-label">

                                        New Password

                                    </label>


                                    <div class="password-wrapper">


                                        <input
                                            type="password"
                                            name="new_password"
                                            id="newPassword"
                                            class="
                                                form-control
                                                profile-form-control
                                            "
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
                                        >

                                            <i class="bi bi-eye"></i>

                                        </button>


                                    </div>


                                </div>



                                <!-- CONFIRM PASSWORD -->

                                <div class="col-md-6">


                                    <label class="profile-form-label">

                                        Confirm New Password

                                    </label>


                                    <div class="password-wrapper">


                                        <input
                                            type="password"
                                            name="confirm_password"
                                            id="confirmPassword"
                                            class="
                                                form-control
                                                profile-form-control
                                            "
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
                                        >

                                            <i class="bi bi-eye"></i>

                                        </button>


                                    </div>


                                </div>



                                <!-- CHANGE PASSWORD BUTTON -->

                                <div class="col-12 mt-4">


                                    <button
                                        type="submit"
                                        name="change_password"
                                        class="change-password-btn"
                                    >

                                        <i class="
                                            bi
                                            bi-shield-lock
                                            me-2
                                        "></i>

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



<!-- =========================================================
     PASSWORD VISIBILITY SCRIPT
========================================================= -->

<script>

function togglePassword(
    inputId,
    button
) {

    const input =
        document.getElementById(inputId);

    const icon =
        button.querySelector('i');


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