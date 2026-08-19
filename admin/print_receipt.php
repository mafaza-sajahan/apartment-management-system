<?php
session_start();

date_default_timezone_set('Asia/Colombo');

require '../db.php';

/* =========================================================
   ACCESS CONTROL
========================================================= */

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}


/* =========================================================
   VALIDATE RECEIPT ID
========================================================= */

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header("Location: rents.php");
    exit;
}


/* =========================================================
   GET RENT RECEIPT SAFELY
========================================================= */

$stmt = $conn->prepare("
    SELECT
        rents.*,
        users.name AS resident_name,
        users.email,
        users.phone,
        units.unit_number,
        units.bedrooms,
        units.bathrooms
    FROM rents
    LEFT JOIN users
        ON rents.resident_id = users.id
    LEFT JOIN units
        ON rents.unit_id = units.id
    WHERE rents.id = ?
    LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();

$rent = $stmt->get_result()->fetch_assoc();

$stmt->close();


/* =========================================================
   CHECK RECEIPT EXISTS
========================================================= */

if (!$rent) {
    header("Location: rents.php");
    exit;
}


/* =========================================================
   NUMBER TO WORDS
========================================================= */

function numberToWords($number)
{
    $ones = array(
        '',
        'One',
        'Two',
        'Three',
        'Four',
        'Five',
        'Six',
        'Seven',
        'Eight',
        'Nine',
        'Ten',
        'Eleven',
        'Twelve',
        'Thirteen',
        'Fourteen',
        'Fifteen',
        'Sixteen',
        'Seventeen',
        'Eighteen',
        'Nineteen'
    );

    $tens = array(
        '',
        '',
        'Twenty',
        'Thirty',
        'Forty',
        'Fifty',
        'Sixty',
        'Seventy',
        'Eighty',
        'Ninety'
    );

    $number = (int) $number;

    if ($number === 0) {
        return 'Zero';
    }

    $words = '';

    if ($number >= 100000) {
        $words .= numberToWords(
            floor($number / 100000)
        ) . ' Lakh ';

        $number %= 100000;
    }

    if ($number >= 1000) {
        $words .= numberToWords(
            floor($number / 1000)
        ) . ' Thousand ';

        $number %= 1000;
    }

    if ($number >= 100) {
        $words .= $ones[
            floor($number / 100)
        ] . ' Hundred ';

        $number %= 100;
    }

    if ($number >= 20) {
        $words .= $tens[
            floor($number / 10)
        ] . ' ';

        $number %= 10;
    }

    if ($number > 0) {
        $words .= $ones[$number] . ' ';
    }

    return trim($words);
}


/* =========================================================
   RECEIPT NUMBER
========================================================= */

$receipt_no =
    "AH-" .
    date('Y') .
    "-" .
    str_pad(
        $rent['id'],
        4,
        '0',
        STR_PAD_LEFT
    );


/* =========================================================
   STATUS SETTINGS
========================================================= */

$status = strtolower(
    $rent['status'] ?? 'pending'
);

if ($status === 'paid') {

    $status_text = 'PAID';
    $status_icon = 'bi-check-circle-fill';

} elseif ($status === 'overdue') {

    $status_text = 'OVERDUE';
    $status_icon = 'bi-exclamation-circle-fill';

} else {

    $status_text = 'PENDING';
    $status_icon = 'bi-clock-fill';
}


/* =========================================================
   AMOUNT LABEL
========================================================= */

if ($status === 'paid') {

    $amount_label = 'Amount Paid';

} elseif ($status === 'overdue') {

    $amount_label = 'Overdue Amount';

} else {

    $amount_label = 'Amount Due';
}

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
        Rent Receipt -
        <?php echo htmlspecialchars($receipt_no); ?>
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
           THEME COLORS

           DARK       #26352E
           SAGE       #4F6259
           LATTE      #E6DED3
           CREAM      #F7F5F0
           WHITE      #FFFFFF
        ===================================================== */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        body {
            font-family: 'Segoe UI', sans-serif;

            background:
                linear-gradient(
                    135deg,
                    #E6DED3 0%,
                    #F7F5F0 48%,
                    #DCE3DD 100%
                );

            min-height: 100vh;

            padding: 38px 20px;

            color: #26352E;
        }


        /* =====================================================
           WRAPPER
        ===================================================== */

        .receipt-wrapper {
            max-width: 760px;
            margin: 0 auto;
        }


        /* =====================================================
           ACTION BUTTONS
        ===================================================== */

        .no-print {
            display: flex;
            justify-content: center;
            align-items: center;

            gap: 12px;

            margin-bottom: 22px;
        }


        .btn-print {
            background: #26352E;
            color: #FFFFFF;

            border: none;

            padding: 12px 25px;

            border-radius: 11px;

            font-size: 13px;
            font-weight: 700;

            cursor: pointer;

            transition: all 0.25s ease;

            box-shadow:
                0 7px 18px
                rgba(38, 53, 46, 0.18);
        }


        .btn-print:hover {
            background: #1C2923;

            color: #FFFFFF;

            transform: translateY(-2px);

            box-shadow:
                0 10px 22px
                rgba(38, 53, 46, 0.24);
        }


        .btn-back {
            display: inline-flex;

            align-items: center;

            background: #E6DED3;
            color: #26352E;

            text-decoration: none;

            padding: 12px 25px;

            border-radius: 11px;

            font-size: 13px;
            font-weight: 700;

            transition: all 0.25s ease;

            border:
                1px solid
                rgba(38, 53, 46, 0.08);
        }


        .btn-back:hover {
            background: #D8CCBE;

            color: #26352E;

            transform: translateY(-2px);
        }


        /* =====================================================
           RECEIPT CARD
        ===================================================== */

        .receipt {
            background: #FFFFFF;

            border-radius: 22px;

            overflow: hidden;

            border:
                1px solid
                rgba(38, 53, 46, 0.08);

            box-shadow:
                0 25px 70px
                rgba(38, 53, 46, 0.16);
        }


        /* =====================================================
           DARK HEADER
        ===================================================== */

        .receipt-header {
            position: relative;

            overflow: hidden;

            background:
                linear-gradient(
                    135deg,
                    #26352E 0%,
                    #35473E 100%
                );

            padding: 31px 36px;

            color: #FFFFFF;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;
        }


        .receipt-header::after {
            content: '';

            position: absolute;

            width: 170px;
            height: 170px;

            border-radius: 50%;

            background:
                rgba(230, 222, 211, 0.07);

            right: -55px;
            top: -75px;
        }


        .receipt-logo {
            position: relative;

            z-index: 2;

            display: flex;

            align-items: center;

            gap: 14px;
        }


        .receipt-logo-icon {
            width: 53px;
            height: 53px;

            border-radius: 15px;

            background: #E6DED3;
            color: #26352E;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 23px;

            flex-shrink: 0;
        }


        .receipt-logo-text h4 {
            margin: 0 0 3px;

            color: #FFFFFF;

            font-size: 20px;
            font-weight: 800;
        }


        .receipt-logo-text p {
            margin: 0;

            color: #D7E0DA;

            font-size: 11px;
        }


        /* =====================================================
           STATUS
        ===================================================== */

        .receipt-status {
            position: relative;
            z-index: 2;

            text-align: right;
        }


        .status-badge {
            display: inline-flex;

            align-items: center;

            gap: 7px;

            background: #4F6259;

            color: #FFFFFF;

            border:
                1px solid
                rgba(255, 255, 255, 0.18);

            border-radius: 30px;

            padding: 8px 15px;

            font-size: 11px;
            font-weight: 800;

            letter-spacing: 0.6px;
        }


        /* =====================================================
           RECEIPT BODY
        ===================================================== */

        .receipt-body {
            padding: 36px;
        }


        /* =====================================================
           TITLE SECTION
        ===================================================== */

        .receipt-title-row {
            display: flex;

            justify-content: space-between;

            align-items: flex-start;

            gap: 20px;

            margin-bottom: 27px;

            padding-bottom: 23px;

            border-bottom:
                2px dashed #E6DED3;
        }


        .receipt-title-row h2 {
            margin-bottom: 4px;

            color: #26352E;

            font-size: 25px;
            font-weight: 800;
        }


        .receipt-title-row p {
            margin: 0;

            color: #829088;

            font-size: 12px;
        }


        /* =====================================================
           RECEIPT NUMBER
        ===================================================== */

        .receipt-no-box {
            min-width: 145px;

            text-align: right;

            background: #F7F5F0;

            border-left:
                4px solid #4F6259;

            border-radius: 11px;

            padding: 10px 13px;
        }


        .receipt-no-box .label {
            margin-bottom: 3px;

            color: #8A958F;

            font-size: 9px;
            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: 1px;
        }


        .receipt-no-box .value {
            color: #26352E;

            font-size: 14px;
            font-weight: 800;
        }


        /* =====================================================
           INFO GRID
        ===================================================== */

        .info-grid {
            display: grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap: 16px;

            margin-bottom: 25px;
        }


        .info-block {
            background: #F7F5F0;

            border:
                1px solid #ECE6DE;

            border-radius: 14px;

            padding: 17px;

            transition: all 0.2s ease;
        }


        .info-block:hover {
            border-color:
                rgba(79, 98, 89, 0.25);
        }


        .info-block .label {
            margin-bottom: 7px;

            color: #7F8D85;

            font-size: 9px;
            font-weight: 750;

            text-transform: uppercase;

            letter-spacing: 1px;
        }


        .info-block .label i {
            color: #4F6259;
        }


        .info-block .value {
            color: #26352E;

            font-size: 14px;
            font-weight: 750;
        }


        .info-block .sub {
            margin-top: 3px;

            color: #718078;

            font-size: 11px;

            word-break: break-word;
        }


        /* =====================================================
           AMOUNT BOX
        ===================================================== */

        .amount-box {
            position: relative;

            overflow: hidden;

            background:
                linear-gradient(
                    135deg,
                    #4F6259 0%,
                    #62766C 100%
                );

            border-radius: 17px;

            padding: 29px;

            text-align: center;

            margin-bottom: 25px;

            box-shadow:
                0 13px 28px
                rgba(79, 98, 89, 0.20);
        }


        .amount-box::before {
            content: '';

            position: absolute;

            width: 120px;
            height: 120px;

            border-radius: 50%;

            background:
                rgba(255, 255, 255, 0.05);

            left: -45px;
            bottom: -65px;
        }


        .amount-box .label {
            position: relative;

            color: #E4EBE6;

            font-size: 10px;
            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: 1.2px;

            margin-bottom: 7px;
        }


        .amount-box .amount {
            position: relative;

            color: #FFFFFF;

            font-size: 40px;
            font-weight: 900;

            line-height: 1.2;
        }


        .amount-box .words {
            position: relative;

            color: #E6EEE8;

            font-size: 11px;

            margin-top: 8px;

            font-style: italic;
        }


        /* =====================================================
           PAYMENT DETAILS
        ===================================================== */

        .details-card {
            background: #FFFFFF;

            border:
                1px solid #E8E1D8;

            border-radius: 15px;

            overflow: hidden;
        }


        .detail-row {
            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            padding: 13px 17px;

            border-bottom:
                1px solid #EEE8E0;

            font-size: 12px;
        }


        .detail-row:nth-child(even) {
            background: #FAF8F4;
        }


        .detail-row:last-child {
            border-bottom: none;
        }


        .detail-row .label {
            color: #7E8B84;
        }


        .detail-row .label i {
            color: #4F6259;
        }


        .detail-row .value {
            color: #26352E;

            font-weight: 750;

            text-align: right;
        }


        /* =====================================================
           FOOTER
        ===================================================== */

        .receipt-footer {
            margin-top: 30px;

            padding-top: 24px;

            border-top:
                2px dashed #E6DED3;

            display: flex;

            justify-content: space-between;

            align-items: flex-end;

            gap: 25px;
        }


        .signature-box {
            text-align: center;
        }


        .signature-line {
            width: 145px;

            padding-top: 30px;

            margin-bottom: 7px;

            border-bottom:
                1.5px solid #26352E;
        }


        .signature-box p {
            margin: 0;

            color: #7E8B84;

            font-size: 10px;
        }


        .footer-note {
            max-width: 285px;

            color: #7E8B84;

            font-size: 10px;

            line-height: 1.6;

            text-align: right;
        }


        /* =====================================================
           BOTTOM STRIP
        ===================================================== */

        .receipt-bottom {
            background: #26352E;

            color: #D8E0DB;

            padding: 13px 36px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            font-size: 9px;
        }


        .receipt-bottom strong {
            color: #FFFFFF;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 600px) {

            body {
                padding: 20px 12px;
            }


            .no-print {
                flex-direction: column;
            }


            .btn-print,
            .btn-back {
                width: 100%;

                justify-content: center;

                text-align: center;
            }


            .receipt-header {
                padding: 24px 20px;

                flex-direction: column;

                align-items: flex-start;
            }


            .receipt-status {
                text-align: left;
            }


            .receipt-body {
                padding: 24px 20px;
            }


            .receipt-title-row {
                flex-direction: column;
            }


            .receipt-no-box {
                width: 100%;

                text-align: left;
            }


            .info-grid {
                grid-template-columns: 1fr;
            }


            .amount-box .amount {
                font-size: 30px;
            }


            .detail-row {
                align-items: flex-start;
            }


            .receipt-footer {
                flex-direction: column;

                align-items: flex-start;
            }


            .footer-note {
                text-align: left;
            }


            .receipt-bottom {
                padding: 13px 20px;

                flex-direction: column;

                align-items: flex-start;
            }
        }


        /* =====================================================
           PRINT
        ===================================================== */

        @media print {

            @page {
                size: A4 portrait;
                margin: 10mm;
            }


            * {
                -webkit-print-color-adjust:
                    exact !important;

                print-color-adjust:
                    exact !important;
            }


            html,
            body {
                width: 100%;

                margin: 0 !important;

                padding: 0 !important;

                background:
                    #FFFFFF !important;
            }


            .no-print {
                display: none !important;
            }


            .receipt-wrapper {
                width: 100% !important;

                max-width:
                    700px !important;

                margin:
                    0 auto !important;
            }


            .receipt {
                width: 100% !important;

                box-shadow:
                    none !important;

                border:
                    1px solid
                    #E6DED3 !important;
            }


            .receipt-header {
                background:
                    #26352E !important;

                color:
                    #FFFFFF !important;
            }


            .receipt-logo-icon {
                background:
                    #E6DED3 !important;

                color:
                    #26352E !important;
            }


            .status-badge {
                background:
                    #4F6259 !important;

                color:
                    #FFFFFF !important;
            }


            .amount-box {
                background:
                    #4F6259 !important;

                color:
                    #FFFFFF !important;
            }


            .amount-box .amount {
                color:
                    #FFFFFF !important;
            }


            .amount-box .label {
                color:
                    #E4EBE6 !important;
            }


            .amount-box .words {
                color:
                    #E6EEE8 !important;
            }


            .receipt-bottom {
                background:
                    #26352E !important;

                color:
                    #D8E0DB !important;
            }
        }

    </style>

</head>


<body>


<div class="receipt-wrapper">


    <!-- =====================================================
         ACTION BUTTONS
    ====================================================== -->

    <div class="no-print">


        <button
            type="button"
            onclick="window.print()"
            class="btn-print"
        >

            <i class="bi bi-printer me-2"></i>

            Print Receipt

        </button>


        <a
            href="rents.php"
            class="btn-back"
        >

            <i class="bi bi-arrow-left me-2"></i>

            Back to Rents

        </a>


    </div>



    <!-- =====================================================
         RECEIPT
    ====================================================== -->

    <div class="receipt">


        <!-- =================================================
             HEADER
        ================================================== -->

        <div class="receipt-header">


            <div class="receipt-logo">


                <div class="receipt-logo-icon">

                    <i class="bi bi-buildings-fill"></i>

                </div>


                <div class="receipt-logo-text">

                    <h4>
                        Apartment Hub
                    </h4>

                    <p>
                        22/11 Soysakella Road,
                        Nawalapitiya
                    </p>

                </div>


            </div>



            <div class="receipt-status">

                <span class="status-badge">

                    <i class="
                        bi
                        <?php echo $status_icon; ?>
                    "></i>

                    <?php
                    echo htmlspecialchars(
                        $status_text
                    );
                    ?>

                </span>

            </div>


        </div>



        <!-- =================================================
             BODY
        ================================================== -->

        <div class="receipt-body">


            <!-- TITLE -->

            <div class="receipt-title-row">


                <div>

                    <h2>
                        Rent Receipt
                    </h2>

                    <p>
                        Official payment record
                    </p>

                </div>


                <div class="receipt-no-box">

                    <div class="label">
                        Receipt No.
                    </div>

                    <div class="value">

                        <?php
                        echo htmlspecialchars(
                            $receipt_no
                        );
                        ?>

                    </div>

                </div>


            </div>



            <!-- =================================================
                 RESIDENT AND UNIT
            ================================================== -->

            <div class="info-grid">


                <!-- RESIDENT -->

                <div class="info-block">

                    <div class="label">

                        <i class="bi bi-person me-1"></i>

                        Resident Name

                    </div>


                    <div class="value">

                        <?php
                        echo htmlspecialchars(
                            $rent['resident_name']
                            ?? 'Not Available'
                        );
                        ?>

                    </div>


                    <div class="sub">

                        <?php
                        echo htmlspecialchars(
                            $rent['email']
                            ?? ''
                        );
                        ?>

                    </div>

                </div>



                <!-- UNIT -->

                <div class="info-block">

                    <div class="label">

                        <i class="bi bi-house-door me-1"></i>

                        Unit Details

                    </div>


                    <div class="value">

                        Unit
                        <?php
                        echo htmlspecialchars(
                            $rent['unit_number']
                            ?? '-'
                        );
                        ?>

                    </div>


                    <div class="sub">

                        <?php
                        echo (int) (
                            $rent['bedrooms']
                            ?? 0
                        );
                        ?>
                        Bed

                        &nbsp;·&nbsp;

                        <?php
                        echo (int) (
                            $rent['bathrooms']
                            ?? 0
                        );
                        ?>
                        Bath

                    </div>

                </div>


            </div>



            <!-- =================================================
                 AMOUNT
            ================================================== -->

            <div class="amount-box">


                <div class="label">

                    <?php
                    echo htmlspecialchars(
                        $amount_label
                    );
                    ?>

                </div>


                <div class="amount">

                    Rs.
                    <?php
                    echo number_format(
                        (float) $rent['amount']
                    );
                    ?>

                </div>


                <div class="words">

                    Sri Lankan Rupees

                    <?php
                    echo htmlspecialchars(
                        numberToWords(
                            $rent['amount']
                        )
                    );
                    ?>

                    Only

                </div>


            </div>



            <!-- =================================================
                 DETAILS
            ================================================== -->

            <div class="details-card">


                <!-- DUE DATE -->

                <div class="detail-row">

                    <span class="label">

                        <i class="bi bi-calendar-event me-2"></i>

                        Due Date

                    </span>


                    <span class="value">

                        <?php

                        if (
                            !empty($rent['due_date']) &&
                            $rent['due_date'] !== '0000-00-00'
                        ) {

                            echo date(
                                'd F Y',
                                strtotime(
                                    $rent['due_date']
                                )
                            );

                        } else {

                            echo 'Not Set';
                        }

                        ?>

                    </span>

                </div>



                <!-- PAYMENT DATE -->

                <div class="detail-row">

                    <span class="label">

                        <i class="bi bi-calendar-check me-2"></i>

                        Payment Date

                    </span>


                    <span class="value">

                        <?php

                        if (!empty($rent['paid_date'])) {

                            echo date(
                                'd F Y',
                                strtotime(
                                    $rent['paid_date']
                                )
                            );

                        } else {

                            echo '—';
                        }

                        ?>

                    </span>

                </div>



                <!-- STATUS -->

                <div class="detail-row">

                    <span class="label">

                        <i class="bi bi-check2-circle me-2"></i>

                        Payment Status

                    </span>


                    <span class="value">

                        <?php
                        echo htmlspecialchars(
                            ucfirst($status)
                        );
                        ?>

                    </span>

                </div>



                <!-- PAYMENT PERIOD -->

                <div class="detail-row">

                    <span class="label">

                        <i class="bi bi-calendar3 me-2"></i>

                        Payment Period

                    </span>


                    <span class="value">

                        <?php

                        if (
                            !empty($rent['due_date']) &&
                            $rent['due_date'] !== '0000-00-00'
                        ) {

                            echo date(
                                'F Y',
                                strtotime(
                                    $rent['due_date']
                                )
                            );

                        } else {

                            echo date('F Y');
                        }

                        ?>

                    </span>

                </div>


            </div>



            <!-- =================================================
                 FOOTER
            ================================================== -->

            <div class="receipt-footer">


                <div class="signature-box">

                    <div class="signature-line"></div>

                    <p>
                        Admin Signature
                    </p>

                </div>


                <div class="footer-note">

                    This is a computer-generated receipt
                    from Apartment Hub Management System.
                    No physical signature is required.

                </div>


            </div>


        </div>



        <!-- =================================================
             DARK BOTTOM STRIP
        ================================================== -->

        <div class="receipt-bottom">


            <span>

                <strong>
                    Apartment Hub
                </strong>

                · Property Management System

            </span>


            <span>

                Generated
                <?php
                echo date(
                    'd M Y · H:i'
                );
                ?>

            </span>


        </div>


    </div>


</div>


</body>

</html>