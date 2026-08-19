<?php
session_start();

require '../db.php';
require '../log_activity.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'resident') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$success = "";


/* =========================================================
   GET RESIDENT UNIT
========================================================= */

$resident_result = $conn->query("
    SELECT unit_id
    FROM users
    WHERE id = $user_id
");

$resident = $resident_result->fetch_assoc();


/* =========================================================
   SUBMIT COMPLAINT
========================================================= */

if (isset($_POST['submit_complaint'])) {

    $title = trim($_POST['category']);
    $description = trim($_POST['description']);
    $unit_id = $resident['unit_id'];
    $category = trim($_POST['category']);
    $priority = trim($_POST['priority']);

    $stmt = $conn->prepare("
        INSERT INTO requests
        (
            resident_id,
            unit_id,
            type,
            category,
            priority,
            title,
            description

        )
        VALUES (?, ?, 'complaint', ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iiss",
        $user_id,
        $unit_id,
        $category,
        $priority,
        $title,
        $description
    );

    if ($stmt->execute()) {

        $success = "Complaint submitted successfully!";

        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['name'],
            'resident',
            "Submitted complaint: $title",
            'Complaints'
        );
    }
}


/* =========================================================
   GET COMPLAINT HISTORY
========================================================= */

$complaints = $conn->query("
    SELECT *
    FROM requests
    WHERE resident_id = $user_id
    AND type = 'complaint'
    ORDER BY created_at DESC
");


/* =========================================================
   COMPLAINT STATISTICS
========================================================= */

$total_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM requests
    WHERE resident_id = $user_id
    AND type = 'complaint'
");

$total_complaints =
    $total_result->fetch_assoc()['total'];


$pending_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM requests
    WHERE resident_id = $user_id
    AND type = 'complaint'
    AND status = 'pending'
");

$pending_complaints =
    $pending_result->fetch_assoc()['total'];


$completed_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM requests
    WHERE resident_id = $user_id
    AND type = 'complaint'
    AND status = 'completed'
");

$completed_complaints =
    $completed_result->fetch_assoc()['total'];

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
        My Complaints - Apartment Hub

        <div class="mb-3">

    <label class="complaint-label">

        <i class="bi bi-grid me-1"></i>

        Complaint Category

    </label>

    <select
        name="category"
        class="form-select complaint-input"
        required
    >

        <option value="">
            Select Category
        </option>

        <option value="Electrical">
            Electrical
        </option>

        <option value="Water">
            Water
        </option>

        <option value="Cleaning">
            Cleaning
        </option>

        <option value="Security">
            Security
        </option>

        <option value="Parking">
            Parking
        </option>

        <option value="Noise">
            Noise
        </option>

        <option value="Other">
            Other
        </option>

    </select>

</div>
                   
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

        /* =====================================================
           PAGE
        ===================================================== */

        .complaints-page {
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
            color: #5f6f78;
            font-size: 13px;
            margin: 0;
        }


        /* =====================================================
           SUCCESS MESSAGE
        ===================================================== */

        .success-message {
            background: #DCE6DE;
            color: #3F594A;
            border: none;
            border-left: 4px solid #4F6259;
            border-radius: 12px;
            padding: 14px 17px;
            margin-bottom: 22px;
            font-size: 13px;
            font-weight: 600;
        }


        /* =====================================================
           STAT CARDS
        ===================================================== */

        .complaint-stat-card {
            background: #4F6259;
            border-radius: 18px;
            padding: 22px;
            min-height: 135px;

            display: flex;
            align-items: center;
            gap: 17px;

            box-shadow:
                0 8px 20px rgba(14, 27, 72, 0.10);

            transition:
                transform 0.25s ease,
                box-shadow 0.25s ease;
        }

        .complaint-stat-card:hover {
            transform: translateY(-4px);

            box-shadow:
                0 14px 28px rgba(14, 27, 72, 0.16);
        }

        .complaint-stat-icon {
            width: 55px;
            height: 55px;

            background: #F7F5F0;

            border-radius: 15px;

            display: flex;
            align-items: center;
            justify-content: center;

            flex-shrink: 0;

            font-size: 23px;
            color: #4F6259;
        }

        .complaint-stat-label {
            color: #D9E0DA;

            font-size: 11px;
            font-weight: 700;

            text-transform: uppercase;
            letter-spacing: 0.8px;

            margin-bottom: 6px;
        }

        .complaint-stat-value {
            color: #ffffff;

            font-size: 25px;
            font-weight: 750;

            line-height: 1.2;
        }


        /* =====================================================
           MAIN CARDS
        ===================================================== */

        .content-card {
            background: #ffffff;

            border: none;

            border-radius: 18px;

            box-shadow:
                0 8px 24px rgba(14, 27, 72, 0.08);

            height: 100%;
        }

        .content-card-body {
            padding: 25px;
        }


        /* =====================================================
           CARD HEADER
        ===================================================== */

        .section-header {
            display: flex;
            align-items: center;
            gap: 12px;

            margin-bottom: 22px;
        }

        .section-header-icon {
            width: 43px;
            height: 43px;

            background: #E6DED3;

            border-radius: 12px;

            display: flex;
            align-items: center;
            justify-content: center;

            color: #4F6259;

            font-size: 18px;

            flex-shrink: 0;
        }

        .section-header h6 {
            color: #0E1B48;

            font-size: 16px;
            font-weight: 750;

            margin: 0;
        }

        .section-header small {
            color: #839098;
            font-size: 11px;
        }


        /* =====================================================
           FORM
        ===================================================== */

        .complaint-label {
            color: #4F6259;

            font-size: 12px;
            font-weight: 700;

            margin-bottom: 7px;
        }

        .complaint-input {
            border:
                1px solid #DCE2DE;

            border-radius: 11px;

            padding: 11px 13px;

            font-size: 13px;

            color: #394850;

            background: #FBFCFB;

            transition: all 0.2s ease;
        }

        .complaint-input:focus {
            border-color: #4F6259;

            box-shadow:
                0 0 0 3px rgba(79, 98, 89, 0.12);

            background: #ffffff;
        }

        .complaint-input::placeholder {
            color: #A4ADAA;
        }


        /* =====================================================
           SUBMIT BUTTON
        ===================================================== */

        .submit-complaint-btn {
            width: 100%;

            background: #4F6259;

            color: #ffffff;

            border: none;

            border-radius: 11px;

            padding: 12px 18px;

            font-size: 13px;
            font-weight: 700;

            transition: all 0.25s ease;
        }

        .submit-complaint-btn:hover {
            background: #43554C;

            color: #ffffff;

            transform: translateY(-1px);

            box-shadow:
                0 7px 15px rgba(79, 98, 89, 0.22);
        }


        /* =====================================================
           COMPLAINT HISTORY ITEM
        ===================================================== */

        .complaint-item {
            background: #F7F5F0;

            border-radius: 14px;

            border-left:
                4px solid #4F6259;

            padding: 17px;

            margin-bottom: 13px;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .complaint-item:hover {
            transform: translateX(3px);

            box-shadow:
                0 6px 16px rgba(14, 27, 72, 0.07);
        }

        .complaint-title {
            color: #0E1B48;

            font-size: 14px;
            font-weight: 700;

            margin-bottom: 5px;
        }

        .complaint-description {
            color: #5F6F78;

            font-size: 12px;

            line-height: 1.6;

            margin-bottom: 7px;
        }

        .complaint-date {
            color: #8A9891;

            font-size: 11px;

            display: flex;

            align-items: center;

            gap: 5px;
        }


        /* =====================================================
           STATUS BADGES
        ===================================================== */

        .status-badge {
            display: inline-flex;

            align-items: center;

            gap: 5px;

            padding: 6px 11px;

            border-radius: 20px;

            font-size: 10px;
            font-weight: 700;

            white-space: nowrap;
        }

        .status-pending {
            background: #E6DED3;
            color: #75604D;
        }

        .status-progress {
            background: #DCE6DE;
            color: #3F594A;
        }

        .status-completed {
            background: #4F6259;
            color: #ffffff;
        }


        /* =====================================================
           EMPTY STATE
        ===================================================== */

        .empty-state {
            text-align: center;

            padding: 50px 20px;

            color: #87939A;
        }

        .empty-state i {
            display: block;

            font-size: 36px;

            color: #B7C2BA;

            margin-bottom: 10px;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 768px) {

            .complaints-page {
                padding: 18px;
            }

            .page-heading h2 {
                font-size: 23px;
            }

            .complaint-stat-card {
                min-height: 115px;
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

            <i class="bi bi-chat-left-text me-2"></i>

            My Complaints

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

    <div class="complaints-page">


        <!-- PAGE HEADING -->

        <div class="page-heading">

            <h2>Complaint Management</h2>

            <p>
                Submit apartment-related complaints
                and track their progress.
            </p>

        </div>



        <!-- SUCCESS -->

        <?php if ($success): ?>

            <div class="success-message">

                <i class="bi bi-check-circle me-2"></i>

                <?php
                echo htmlspecialchars($success);
                ?>

            </div>

        <?php endif; ?>



        <!-- =================================================
             STAT CARDS
        ================================================== -->

        <div class="row g-3 mb-4">


            <!-- TOTAL -->

            <div class="col-lg-4 col-md-6">

                <div class="complaint-stat-card">

                    <div class="complaint-stat-icon">

                        <i class="bi bi-chat-left-text"></i>

                    </div>


                    <div>

                        <div class="complaint-stat-label">

                            Total Complaints

                        </div>


                        <div class="complaint-stat-value">

                            <?php
                            echo $total_complaints;
                            ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- PENDING -->

            <div class="col-lg-4 col-md-6">

                <div class="complaint-stat-card">

                    <div class="complaint-stat-icon">

                        <i class="bi bi-hourglass-split"></i>

                    </div>


                    <div>

                        <div class="complaint-stat-label">

                            Pending

                        </div>


                        <div class="complaint-stat-value">

                            <?php
                            echo $pending_complaints;
                            ?>

                        </div>

                    </div>

                </div>

            </div>



            <!-- COMPLETED -->

            <div class="col-lg-4 col-md-6">

                <div class="complaint-stat-card">

                    <div class="complaint-stat-icon">

                        <i class="bi bi-check-circle"></i>

                    </div>


                    <div>

                        <div class="complaint-stat-label">

                            Completed

                        </div>


                        <div class="complaint-stat-value">

                            <?php
                            echo $completed_complaints;
                            ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>



        <!-- =================================================
             FORM + HISTORY
        ================================================== -->

        <div class="row g-4">


            <!-- SUBMIT FORM -->

            <div class="col-lg-4">


                <div class="content-card">


                    <div class="content-card-body">


                        <div class="section-header">


                            <div class="section-header-icon">

                                <i class="bi bi-plus-circle"></i>

                            </div>


                            <div>

                                <h6>Submit Complaint</h6>

                                <small>
                                    Report a new issue
                                </small>

                            </div>

                        </div>



                        <form method="POST">


                        <div class="mb-3">

    <label class="complaint-label">

        <i class="bi bi-flag me-1"></i>

        Priority

    </label>

    <select
        name="priority"
        class="form-select complaint-input"
        required
    >

        <option value="Low">
            Low
        </option>

        <option
            value="Medium"
            selected
        >
            Medium
        </option>

        <option value="High">
            High
        </option>

    </select>

</div>


                            <!-- TITLE -->

                            <div class="mb-3">

                                <label class="complaint-label">

                                    <i class="bi bi-card-text me-1"></i>

                                    Title

                                </label>


                                <input
                                    type="text"
                                    name="title"
                                    class="form-control complaint-input"
                                    placeholder="Brief title of issue"
                                    required
                                >

                            </div>



                            <!-- DESCRIPTION -->

                            <div class="mb-3">

                                <label class="complaint-label">

                                    <i class="bi bi-chat-square-text me-1"></i>

                                    Description

                                </label>


                                <textarea
                                    name="description"
                                    rows="5"
                                    class="form-control complaint-input"
                                    placeholder="Describe your complaint in detail..."
                                    required
                                ></textarea>

                            </div>



                            <!-- BUTTON -->

                            <button
                                type="submit"
                                name="submit_complaint"
                                class="submit-complaint-btn"
                            >

                                <i class="bi bi-send me-2"></i>

                                Submit Complaint

                            </button>

                        </form>

                    </div>

                </div>

            </div>



            <!-- COMPLAINT HISTORY -->

            <div class="col-lg-8">


                <div class="content-card">


                    <div class="content-card-body">


                        <div class="section-header">


                            <div class="section-header-icon">

                                <i class="bi bi-clock-history"></i>

                            </div>


                            <div>

                                <h6>My Complaint History</h6>

                                <small>
                                    Track your submitted complaints
                                </small>

                            </div>

                        </div>



                        <?php
                        if (
                            $complaints &&
                            $complaints->num_rows > 0
                        ):
                        ?>


                            <?php
                            while (
                                $c =
                                $complaints->fetch_assoc()
                            ):
                            ?>


                                <?php

                                $status =
                                    strtolower(
                                        trim($c['status'])
                                    );

                                if ($status == 'completed') {

                                    $status_class =
                                        'status-completed';

                                    $status_icon =
                                        'bi-check-circle';

                                }
                                elseif (
                                    $status == 'in progress'
                                ) {

                                    $status_class =
                                        'status-progress';

                                    $status_icon =
                                        'bi-arrow-repeat';

                                }
                                else {

                                    $status_class =
                                        'status-pending';

                                    $status_icon =
                                        'bi-hourglass-split';

                                }

                                ?>


                                <div class="complaint-item">


                                    <div class="
                                        d-flex
                                        justify-content-between
                                        align-items-start
                                        gap-3
                                    ">


                                        <div>


                                        <div class="complaint-title">

    <?php
    echo htmlspecialchars($c['title']);
    ?>

</div>

<div class="d-flex gap-2 mb-2">

<span class="unit-badge">

<i class="bi bi-grid"></i>

<?php
echo htmlspecialchars(
$c['category']
);
?>

</span>

<span
class="status-badge"

style="
background:
<?php

switch($c['priority']){

case 'High':
echo '#F8D7DA';
break;

case 'Low':
echo '#D1E7DD';
break;

default:
echo '#FFF3CD';

}

?>;

color:#333;
"

>

<i class="bi bi-flag-fill"></i>

<?php
echo htmlspecialchars(
$c['priority']
);
?>

</span>

</div>

<i class="bi bi-grid"></i>

<?php
echo htmlspecialchars($c['category']);
?>

</div>


                                            
                                                
                                                
                                                
                                                
                                        
                                                

                                            </div>


                                            <div class="
                                                complaint-description
                                            ">

                                                <?php
                                                echo nl2br(
                                                    htmlspecialchars(
                                                        $c['description']
                                                    )
                                                );
                                                ?>

                                            </div>


                                            <div class="complaint-date">

                                                <i class="
                                                    bi
                                                    bi-calendar3
                                                "></i>

                                                <?php
                                                echo date(
                                                    'd M Y',
                                                    strtotime(
                                                        $c['created_at']
                                                    )
                                                );
                                                ?>

                                            </div>

                                        </div>



                                        <span class="
                                            status-badge
                                            <?php
                                            echo $status_class;
                                            ?>
                                        ">

                                            <i class="
                                                bi
                                                <?php
                                                echo $status_icon;
                                                ?>
                                            "></i>

                                            <?php
                                            echo ucfirst($status);
                                            ?>

                                        </span>


                                    </div>

                                </div>


                            <?php endwhile; ?>


                        <?php else: ?>


                            <div class="empty-state">

                                <i class="
                                    bi
                                    bi-chat-left-text
                                "></i>

                                No complaints submitted yet.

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