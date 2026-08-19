<?php
require 'db.php';

/* =========================================================
   GET AND VALIDATE UNIT NUMBER
========================================================= */

$unit_number = isset($_GET['unit'])
    ? trim($_GET['unit'])
    : '';

if ($unit_number === '') {
    die("Invalid unit number.");
}


/* =========================================================
   GET UNIT SAFELY USING PREPARED STATEMENT
========================================================= */

$stmt = $conn->prepare("
    SELECT *
    FROM units
    WHERE unit_number = ?
    LIMIT 1
");

$stmt->bind_param("s", $unit_number);
$stmt->execute();

$unit = $stmt->get_result()->fetch_assoc();

$stmt->close();


/* CHECK UNIT EXISTS */

if (!$unit) {
    die("Unit not found.");
}


/* =========================================================
   GET RESIDENT SAFELY
========================================================= */

$resident = null;

$stmt = $conn->prepare("
    SELECT name
    FROM users
    WHERE unit_id = ?
    AND role = 'resident'
    LIMIT 1
");

$stmt->bind_param("i", $unit['id']);
$stmt->execute();

$resident = $stmt->get_result()->fetch_assoc();

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>
        Unit <?php echo htmlspecialchars($unit['unit_number']); ?>
        - Apartment Hub
    </title>

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <style>

        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(
                135deg,
                #0E1B48,
                #27425D
            );
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .unit-card {
            background: white;
            border-radius: 24px;
            max-width: 400px;
            width: 100%;
            overflow: hidden;
            box-shadow:
                0 30px 80px rgba(0, 0, 0, 0.4);
        }

        .unit-header {
            background: linear-gradient(
                135deg,
                #C18DB4,
                #87A7D0
            );
            padding: 35px;
            text-align: center;
            color: white;
        }

        .unit-header .icon {
            font-size: 40px;
            margin-bottom: 10px;
        }

        .unit-header h2 {
            font-weight: 800;
            margin: 0;
        }

        .unit-body {
            padding: 30px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 14px 0;
            border-bottom: 1px solid #E2CAD8;
            font-size: 14px;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-row .label {
            color: #87A7D0;
        }

        .info-row .value {
            color: #0E1B48;
            font-weight: 700;
        }

        .btn-login-unit {
            display: block;
            background: #0E1B48;
            color: white;
            text-align: center;
            padding: 14px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            margin-top: 20px;
        }

        .btn-login-unit:hover {
            background: #27425D;
            color: white;
        }

    </style>

</head>

<body>

<div class="unit-card">

    <div class="unit-header">

        <div class="icon">
            🏠
        </div>

        <h2>
            Unit
            <?php
            echo htmlspecialchars(
                $unit['unit_number']
            );
            ?>
        </h2>

        <div style="
            font-size:13px;
            opacity:0.9;
            margin-top:5px;
        ">
            Apartment Hub · Nawalapitiya
        </div>

    </div>


    <div class="unit-body">


        <!-- BEDROOMS -->

        <div class="info-row">

            <span class="label">
                Bedrooms
            </span>

            <span class="value">
                <?php
                echo (int) $unit['bedrooms'];
                ?>
            </span>

        </div>


        <!-- BATHROOMS -->

        <div class="info-row">

            <span class="label">
                Bathrooms
            </span>

            <span class="value">
                <?php
                echo (int) $unit['bathrooms'];
                ?>
            </span>

        </div>


        <!-- MONTHLY RENT -->

        <div class="info-row">

            <span class="label">
                Monthly Rent
            </span>

            <span class="value">
                Rs.
                <?php
                echo number_format(
                    (float) $unit['rent_amount']
                );
                ?>
            </span>

        </div>


        <!-- STATUS -->

        <div class="info-row">

            <span class="label">
                Status
            </span>

            <span class="value">
                <?php
                echo htmlspecialchars(
                    ucfirst($unit['status'])
                );
                ?>
            </span>

        </div>


        <!-- RESIDENT -->

        <?php if ($resident): ?>

            <div class="info-row">

                <span class="label">
                    Resident
                </span>

                <span class="value">
                    <?php
                    echo htmlspecialchars(
                        $resident['name']
                    );
                    ?>
                </span>

            </div>

        <?php endif; ?>


        <!-- LOGIN BUTTON -->

        <a
            href="login.php"
            class="btn-login-unit"
        >
            Login to Apartment Hub
        </a>

    </div>

</div>

</body>

</html>