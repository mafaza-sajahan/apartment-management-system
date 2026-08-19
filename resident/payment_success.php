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

$resident_id =
    (int) $_SESSION['user_id'];


/* =========================================================
   GET RECEIPT ID
========================================================= */

$receipt_id = filter_input(
    INPUT_GET,
    'receipt_id',
    FILTER_VALIDATE_INT
);

if (!$receipt_id || $receipt_id < 1) {

    header(
        'Location: my_bookings.php?error=invalid_receipt'
    );

    exit;
}


/* =========================================================
   GET RECEIPT + PAYMENT + BOOKING + UNIT

   SECURITY:
   p.resident_id = ? prevents another resident
   from opening someone else's receipt.
========================================================= */

$stmt = $conn->prepare(
    "SELECT
        r.id AS receipt_id,
        r.receipt_number,
        r.issued_at,

        p.id AS payment_id,
        p.payment_type,
        p.amount,
        p.payment_method,
        p.status AS payment_status,
        p.transaction_reference,
        p.paid_at,

        b.id AS booking_id,
        b.duration_months,
        b.preferred_start_date,
        b.monthly_rent,

        u.id AS unit_id,
        u.unit_number,

        usr.name AS resident_name,
        usr.email AS resident_email

     FROM receipts r

     INNER JOIN payments p
        ON p.id = r.payment_id

     INNER JOIN bookings b
        ON b.id = p.booking_id

     INNER JOIN units u
        ON u.id = b.unit_id

     INNER JOIN users usr
        ON usr.id = p.resident_id

     WHERE r.id = ?
       AND p.resident_id = ?

     LIMIT 1"
);

if (!$stmt) {
    die('Unable to load payment receipt.');
}


$stmt->bind_param(
    "ii",
    $receipt_id,
    $resident_id
);


$stmt->execute();

$result =
    $stmt->get_result();


if ($result->num_rows !== 1) {

    $stmt->close();

    header(
        'Location: my_bookings.php?error=receipt_not_found'
    );

    exit;
}


$data =
    $result->fetch_assoc();

$stmt->close();


/* =========================================================
   EXTRA SECURITY CHECK
========================================================= */

if (
    $data['payment_status']
    !== 'confirmed'
) {

    header(
        'Location: my_bookings.php?error=payment_not_confirmed'
    );

    exit;
}


/* =========================================================
   DISPLAY VALUES
========================================================= */

$residentName =
    $data['resident_name']
    ?? 'Resident';


$nameParts = preg_split(
    '/\s+/',
    trim($residentName)
);


$initials = '';

if (!empty($nameParts[0])) {

    $initials .= strtoupper(
        substr(
            $nameParts[0],
            0,
            1
        )
    );
}

if (count($nameParts) > 1) {

    $initials .= strtoupper(
        substr(
            $nameParts[
                count($nameParts) - 1
            ],
            0,
            1
        )
    );
}

if ($initials === '') {
    $initials = 'R';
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
    Payment Successful - Apartment Hub
</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
    rel="stylesheet"
>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<style>

:root {
    --peacock: #102F30;
    --peacock-soft: #183F40;

    --sage: #627460;
    --sage-dark: #4F6150;
    --sage-soft: #EEF3ED;

    --latte: #B3A692;
    --latte-light: #EAE4DB;
    --latte-soft: #F3EFE9;

    --border: #DDD7CE;

    --text-medium: #596762;
    --text-light: #8A918C;
}

.success-wrapper {
    max-width: 760px;

    margin: 0 auto;
}

.success-card {
    overflow: hidden;

    background: #FFFFFF;

    border:
        1px solid var(--border);

    border-radius: 18px;

    box-shadow:
        0 12px 35px
        rgba(16, 47, 48, 0.08);
}

.success-top {
    padding: 30px 25px;

    text-align: center;

    background:
        linear-gradient(
            135deg,
            var(--peacock),
            var(--peacock-soft)
        );

    color: #FFFFFF;
}

.success-icon {
    width: 62px;
    height: 62px;

    margin:
        0 auto 14px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 50%;

    background:
        rgba(255, 255, 255, 0.14);

    font-size: 27px;
}

.success-top h1 {
    margin: 0;

    font-size: 23px;
    font-weight: 800;
}

.success-top p {
    margin:
        7px 0 0;

    color:
        rgba(255, 255, 255, 0.68);

    font-size: 10px;
}

.success-body {
    padding: 24px;
}

.amount-box {
    margin-bottom: 18px;

    padding: 18px;

    text-align: center;

    background: var(--sage-soft);

    border-radius: 13px;
}

.amount-box span {
    display: block;

    color: var(--text-light);

    font-size: 8px;

    text-transform: uppercase;

    letter-spacing: 0.6px;
}

.amount-box strong {
    margin-top: 5px;

    display: block;

    color: var(--peacock);

    font-size: 27px;
    font-weight: 800;
}

.details-grid {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 11px;
}

.detail-box {
    padding: 13px;

    background: var(--latte-soft);

    border:
        1px solid var(--latte-light);

    border-radius: 10px;
}

.detail-box span {
    display: block;

    color: var(--text-light);

    font-size: 7px;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}

.detail-box strong {
    margin-top: 4px;

    display: block;

    color: var(--peacock);

    font-size: 10px;
    font-weight: 750;

    word-break: break-word;
}

.action-row {
    margin-top: 20px;

    display: flex;

    gap: 10px;

    flex-wrap: wrap;
}

.action-btn {
    min-height: 42px;

    padding:
        0 16px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 7px;

    border-radius: 10px;

    font-size: 9px;
    font-weight: 750;

    text-decoration: none;
}

.primary-btn {
    background: var(--peacock);

    color: #FFFFFF;
}

.primary-btn:hover {
    background: var(--peacock-soft);

    color: #FFFFFF;
}

.secondary-btn {
    background: var(--sage-soft);

    color: var(--sage-dark);

    border:
        1px solid #D6E0D4;
}

.secondary-btn:hover {
    color: var(--peacock);
}

@media (max-width: 600px) {

    .details-grid {
        grid-template-columns: 1fr;
    }

    .action-row {
        flex-direction: column;
    }

    .action-btn {
        width: 100%;
    }
}

</style>

</head>

<body>


<?php require 'sidebar.php'; ?>


<div class="main-content">


    <div class="topbar">

        <h5>
            Payment Successful
        </h5>


        <div class="user-info">

            <div class="user-details">

                <div class="user-name">
                    <?php
                    echo htmlspecialchars(
                        $residentName
                    );
                    ?>
                </div>

                <div class="user-role">
                    Resident
                </div>

            </div>


            <div class="user-avatar">
                <?php
                echo htmlspecialchars(
                    $initials
                );
                ?>
            </div>

        </div>

    </div>


    <div class="page-body">


        <div class="success-wrapper">


            <div class="success-card">


                <div class="success-top">


                    <div class="success-icon">
                        <i class="bi bi-check-lg"></i>
                    </div>


                    <h1>
                        Payment Successful
                    </h1>


                    <p>
                        Your advance payment has been
                        confirmed successfully.
                    </p>


                </div>


                <div class="success-body">


                    <div class="amount-box">

                        <span>
                            Amount Paid
                        </span>

                        <strong>
                            Rs.
                            <?php
                            echo number_format(
                                (float)
                                $data['amount'],
                                2
                            );
                            ?>
                        </strong>

                    </div>


                    <div class="details-grid">


                        <div class="detail-box">

                            <span>
                                Receipt Number
                            </span>

                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    $data[
                                        'receipt_number'
                                    ]
                                );
                                ?>
                            </strong>

                        </div>


                        <div class="detail-box">

                            <span>
                                Transaction Reference
                            </span>

                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    $data[
                                        'transaction_reference'
                                    ]
                                );
                                ?>
                            </strong>

                        </div>


                        <div class="detail-box">

                            <span>
                                Unit
                            </span>

                            <strong>
                                Unit
                                <?php
                                echo htmlspecialchars(
                                    $data[
                                        'unit_number'
                                    ]
                                );
                                ?>
                            </strong>

                        </div>


                        <div class="detail-box">

                            <span>
                                Payment Type
                            </span>

                            <strong>
                                <?php
                                echo ucfirst(
                                    htmlspecialchars(
                                        $data[
                                            'payment_type'
                                        ]
                                    )
                                );
                                ?>
                            </strong>

                        </div>


                        <div class="detail-box">

                            <span>
                                Payment Method
                            </span>

                            <strong>
                                <?php
                                echo ucfirst(
                                    htmlspecialchars(
                                        $data[
                                            'payment_method'
                                        ]
                                    )
                                );
                                ?>
                            </strong>

                        </div>


                        <div class="detail-box">

                            <span>
                                Paid At
                            </span>

                            <strong>
                                <?php
                                echo date(
                                    'd M Y, h:i A',
                                    strtotime(
                                        $data['paid_at']
                                    )
                                );
                                ?>
                            </strong>

                        </div>


                    </div>


                    <div class="action-row">


                        <a
href="download_advance_receipt.php?receipt_id=<?= (int)$data['receipt_id']; ?>"
class="action-btn primary-btn">

<i class="bi bi-download"></i>

Download Receipt

</a>


                        <a
                            href="my_bookings.php"
                            class="action-btn secondary-btn"
                        >
                            <i class="bi bi-building-check"></i>
                            View My Bookings
                        </a>


                    </div>


                </div>


            </div>


        </div>


    </div>


</div>


</body>

</html>