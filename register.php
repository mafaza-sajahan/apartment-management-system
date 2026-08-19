<?php
require 'db.php';

$error = "";

$name = "";
$email = "";
$phone = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');

    /* =====================================================
       VALIDATION
    ====================================================== */

    if (
        $name === '' ||
        $email === '' ||
        $password === '' ||
        $confirm === '' ||
        $phone === ''
    ) {
        $error = "Please complete all required fields.";

    } elseif (strlen($name) < 2 || strlen($name) > 100) {

        $error = "Please enter a valid full name.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif ($password !== $confirm) {

        $error = "Passwords do not match.";

    } elseif (strlen($password) < 6) {

        $error = "Password must contain at least 6 characters.";

    } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {

        $error = "Please enter a valid phone number.";

    } else {

        /* =================================================
           CHECK DUPLICATE EMAIL
        ================================================== */

        $checkEmail = $conn->prepare(
            "SELECT id
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        if (!$checkEmail) {

            $error = "Unable to process registration right now.";

        } else {

            $checkEmail->bind_param("s", $email);

            if (!$checkEmail->execute()) {

                $error = "Unable to process registration right now.";

            } else {

                $checkEmail->store_result();

                if ($checkEmail->num_rows > 0) {

                    $error = "Email already registered.";

                } else {

                    /* =====================================
                       CREATE RESIDENT ACCOUNT

                       IMPORTANT:
                       - No unit assignment
                       - No moving date
                       - Resident books later
                    ====================================== */

                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $conn->prepare(
                        "INSERT INTO users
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
                            NULL,
                            NULL,
                            'resident',
                            'active'
                        )"
                    );

                    if (!$stmt) {

                        $error = "Unable to create account right now.";

                    } else {

                        $stmt->bind_param(
                            "ssss",
                            $name,
                            $email,
                            $hashedPassword,
                            $phone
                        );

                        if ($stmt->execute()) {

                            $stmt->close();
                            $checkEmail->close();

                            header(
                                "Location: login.php?registered=1"
                            );
                            exit;

                        } else {

                            if ($stmt->errno === 1062) {

                                $error = "Email already registered.";

                            } else {

                                $error = "Registration failed. Please try again.";
                            }

                            $stmt->close();
                        }
                    }
                }
            }

            $checkEmail->close();
        }
    }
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

<title>Create Account - Apartment Hub</title>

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

/* =========================================================
   THEME
========================================================= */

:root {
    --peacock: #102F30;
    --peacock-soft: #183F40;

    --sage: #627460;
    --sage-dark: #4F6150;
    --sage-light: #DDE5DC;
    --sage-soft: #EEF3ED;

    --latte: #B3A692;
    --latte-light: #EAE4DB;
    --latte-soft: #F3EFE9;

    --snow: #FAF9F7;
    --page: #F5F3EF;

    --border: #DDD7CE;

    --text: #102F30;
    --text-medium: #596762;
    --text-light: #8A918C;

    --danger: #A8574F;
    --danger-soft: #F5E4E1;
}

/* =========================================================
   RESET
========================================================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html,
body {
    min-height: 100%;
}

body {
    min-height: 100vh;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 28px;

    font-family: 'Inter', sans-serif;

    background:
        radial-gradient(
            circle at 10% 15%,
            rgba(179, 166, 146, 0.22),
            transparent 27%
        ),
        radial-gradient(
            circle at 90% 85%,
            rgba(98, 116, 96, 0.18),
            transparent 30%
        ),
        linear-gradient(
            135deg,
            #F5F3EF 0%,
            #FAF9F7 52%,
            #EEF3ED 100%
        );

    color: var(--text);
}

/* =========================================================
   REGISTER SHELL
========================================================= */

.register-shell {
    width: min(100%, 1060px);
    min-height: 650px;

    display: grid;

    grid-template-columns:
        minmax(320px, 0.82fr)
        minmax(0, 1.38fr);

    background: var(--snow);

    border:
        1px solid
        rgba(221, 215, 206, 0.92);

    border-radius: 24px;

    overflow: hidden;

    box-shadow:
        0 28px 70px
        rgba(16, 47, 48, 0.15);
}

/* =========================================================
   LEFT BRAND PANEL
========================================================= */

.brand-panel {
    position: relative;

    padding: 46px 40px;

    display: flex;
    flex-direction: column;
    justify-content: space-between;

    overflow: hidden;

    background:
        linear-gradient(
            145deg,
            var(--peacock) 0%,
            #163A3B 58%,
            #274746 100%
        );
}

.brand-panel::before {
    content: '';

    position: absolute;

    width: 310px;
    height: 310px;

    right: -130px;
    bottom: -125px;

    border-radius: 50%;

    background:
        rgba(179, 166, 146, 0.13);
}

.brand-panel::after {
    content: '';

    position: absolute;

    width: 190px;
    height: 190px;

    left: -85px;
    top: -75px;

    border-radius: 50%;

    background:
        rgba(221, 229, 220, 0.08);
}

/* =========================================================
   LOGO
========================================================= */

.brand-logo {
    position: relative;
    z-index: 2;

    display: flex;
    align-items: center;

    gap: 12px;
}

.brand-logo-icon {
    width: 46px;
    height: 46px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 13px;

    background:
        rgba(255, 255, 255, 0.12);

    border:
        1px solid
        rgba(255, 255, 255, 0.15);

    color: #FFFFFF;

    font-size: 20px;
}

.brand-logo-text {
    color: #FFFFFF;

    font-size: 19px;
    font-weight: 800;

    letter-spacing: -0.3px;
}

.brand-logo-text span {
    color: #C7D2C4;
}

/* =========================================================
   BRAND CONTENT
========================================================= */

.brand-content {
    position: relative;
    z-index: 2;

    margin: 35px 0;
}

.brand-kicker {
    margin-bottom: 14px;

    display: inline-flex;
    align-items: center;

    gap: 7px;

    padding: 7px 11px;

    border-radius: 20px;

    background:
        rgba(255, 255, 255, 0.09);

    border:
        1px solid
        rgba(255, 255, 255, 0.10);

    color: #DDE5DC;

    font-size: 10px;
    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: 0.8px;
}

.brand-content h1 {
    margin: 0 0 12px;

    color: #FFFFFF;

    font-size:
        clamp(28px, 4vw, 38px);

    font-weight: 800;
    line-height: 1.12;

    letter-spacing: -1px;
}

.brand-content h1 span {
    color: #C7D2C4;
}

.brand-content > p {
    margin-bottom: 28px;

    color:
        rgba(255, 255, 255, 0.62);

    font-size: 12px;
    line-height: 1.7;
}

/* =========================================================
   STEPS
========================================================= */

.steps-list {
    margin: 0;
    padding: 0;

    list-style: none;

    display: grid;

    gap: 16px;
}

.steps-list li {
    display: flex;
    align-items: flex-start;

    gap: 12px;
}

.step-number {
    width: 29px;
    height: 29px;
    min-width: 29px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 9px;

    background:
        rgba(221, 229, 220, 0.14);

    border:
        1px solid
        rgba(221, 229, 220, 0.12);

    color: #DDE5DC;

    font-size: 11px;
    font-weight: 800;
}

.step-text strong {
    margin-bottom: 2px;

    display: block;

    color: #FFFFFF;

    font-size: 12px;
    font-weight: 700;
}

.step-text span {
    color:
        rgba(255, 255, 255, 0.44);

    font-size: 10px;
    line-height: 1.5;
}

/* =========================================================
   BRAND FOOTER
========================================================= */

.brand-footer {
    position: relative;
    z-index: 2;
}

.brand-location {
    margin-bottom: 5px;

    display: flex;
    align-items: center;

    gap: 7px;

    color: #DDE5DC;

    font-size: 10px;
    font-weight: 600;
}

.brand-footer p {
    margin: 0;

    color:
        rgba(255, 255, 255, 0.36);

    font-size: 9px;
    line-height: 1.6;
}

/* =========================================================
   FORM PANEL
========================================================= */

.form-panel {
    padding: 42px 44px;

    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #FFFFFF 100%
        );

    overflow-y: auto;
}

.form-heading {
    margin-bottom: 23px;
}

.form-heading-top {
    display: flex;
    align-items: center;

    gap: 12px;

    margin-bottom: 6px;
}

.form-heading-badge {
    width: 40px;
    height: 40px;
    min-width: 40px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 11px;

    background: var(--sage-soft);

    color: var(--sage-dark);

    font-size: 16px;
}

.form-heading h2 {
    margin: 0;

    color: var(--peacock);

    font-size: 24px;
    font-weight: 800;

    letter-spacing: -0.6px;
}

.form-heading p {
    margin: 0 0 0 52px;

    color: var(--text-light);

    font-size: 11px;
}

/* =========================================================
   ERROR
========================================================= */

.auth-alert {
    margin-bottom: 18px;

    padding: 11px 13px;

    display: flex;
    align-items: flex-start;

    gap: 9px;

    border-radius: 11px;

    background: var(--danger-soft);

    border:
        1px solid
        #E7C5C0;

    color: var(--danger);

    font-size: 11px;
    font-weight: 600;
    line-height: 1.5;
}

/* =========================================================
   WORKFLOW INFO
========================================================= */

.workflow-info {
    margin-bottom: 20px;

    padding: 12px 14px;

    display: flex;
    align-items: flex-start;

    gap: 10px;

    border:
        1px solid
        #D5DED3;

    border-radius: 11px;

    background: var(--sage-soft);

    color: var(--text-medium);

    font-size: 10px;
    line-height: 1.55;
}

.workflow-info i {
    margin-top: 1px;

    color: var(--sage-dark);

    font-size: 14px;
}

.workflow-info strong {
    color: var(--peacock);
}

/* =========================================================
   FORM
========================================================= */

.form-grid {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 0 14px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-label {
    margin-bottom: 6px;

    display: block;

    color: var(--text-medium);

    font-size: 9px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.7px;
}

.input-wrap {
    position: relative;
}

.input-icon {
    position: absolute;

    left: 13px;
    top: 50%;

    transform:
        translateY(-50%);

    color: var(--text-light);

    font-size: 13px;

    pointer-events: none;
}

.form-input {
    width: 100%;
    min-height: 44px;

    padding:
        9px 40px
        9px 39px;

    border:
        1px solid
        var(--border);

    border-radius: 10px;

    background: #FFFFFF;

    color: var(--peacock);

    font-family:
        'Inter',
        sans-serif;

    font-size: 11px;

    outline: none;

    transition:
        border-color 0.2s ease,
        box-shadow 0.2s ease;
}

.form-input::placeholder {
    color: #A7ADA9;
}

.form-input:focus {
    border-color: var(--sage);

    box-shadow:
        0 0 0 3px
        rgba(98, 116, 96, 0.12);
}

/* PASSWORD TOGGLE */

.password-toggle {
    position: absolute;

    right: 10px;
    top: 50%;

    transform:
        translateY(-50%);

    width: 28px;
    height: 28px;

    display: flex;
    align-items: center;
    justify-content: center;

    border: none;

    border-radius: 7px;

    background: transparent;

    color: var(--text-light);

    cursor: pointer;
}

.password-toggle:hover {
    background: var(--sage-soft);

    color: var(--sage-dark);
}

/* =========================================================
   BUTTON
========================================================= */

.register-button {
    width: 100%;
    min-height: 46px;

    margin-top: 3px;

    display: flex;
    align-items: center;
    justify-content: center;

    gap: 8px;

    border: none;

    border-radius: 11px;

    background:
        linear-gradient(
            135deg,
            var(--peacock),
            var(--peacock-soft)
        );

    color: #FFFFFF;

    font-family:
        'Inter',
        sans-serif;

    font-size: 12px;
    font-weight: 750;

    cursor: pointer;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease;
}

.register-button:hover {
    transform:
        translateY(-2px);

    box-shadow:
        0 10px 24px
        rgba(16, 47, 48, 0.20);
}

/* =========================================================
   BOTTOM LINKS
========================================================= */

.login-text {
    margin-top: 17px;

    text-align: center;

    color: var(--text-medium);

    font-size: 10px;
}

.login-text a {
    color: var(--sage-dark);

    font-weight: 750;

    text-decoration: none;
}

.login-text a:hover {
    color: var(--peacock);
}

.back-home {
    margin-top: 10px;

    text-align: center;
}

.back-home a {
    display: inline-flex;
    align-items: center;

    gap: 5px;

    color: var(--text-light);

    font-size: 10px;

    text-decoration: none;
}

.back-home a:hover {
    color: var(--peacock);
}

/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 900px) {

    body {
        padding: 20px;
    }

    .register-shell {
        grid-template-columns:
            minmax(290px, 0.8fr)
            minmax(0, 1.2fr);
    }

    .brand-panel {
        padding: 40px 30px;
    }

    .form-panel {
        padding: 38px 30px;
    }
}

@media (max-width: 760px) {

    body {
        padding: 15px;

        align-items: flex-start;
    }

    .register-shell {
        width: 100%;
        min-height: auto;

        grid-template-columns: 1fr;

        margin: 10px 0;
    }

    .brand-panel {
        padding: 27px 25px;

        gap: 25px;
    }

    .brand-content {
        margin: 0;
    }

    .brand-content h1 {
        font-size: 27px;
    }

    .steps-list {
        display: none;
    }

    .brand-footer {
        display: none;
    }

    .form-panel {
        padding: 34px 25px;
    }
}

@media (max-width: 560px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .form-heading p {
        margin-left: 0;
        margin-top: 8px;
    }
}

@media (max-width: 420px) {

    body {
        padding: 9px;
    }

    .register-shell {
        margin: 4px 0;

        border-radius: 18px;
    }

    .brand-panel {
        padding: 22px 19px;
    }

    .brand-content h1 {
        font-size: 24px;
    }

    .brand-content > p {
        margin-bottom: 0;

        font-size: 10px;
    }

    .form-panel {
        padding: 28px 19px;
    }

    .form-heading h2 {
        font-size: 21px;
    }
}

</style>

</head>

<body>

<div class="register-shell">

    <!-- =====================================================
         LEFT BRAND PANEL
    ====================================================== -->
    <section class="brand-panel">

        <div class="brand-logo">

            <div class="brand-logo-icon">
                <i class="bi bi-buildings"></i>
            </div>

            <div class="brand-logo-text">
                Apartment<span>Hub</span>
            </div>

        </div>

        <div class="brand-content">

            <div class="brand-kicker">
                <i class="bi bi-person-plus"></i>
                Resident Registration
            </div>

            <h1>
                Find your
                <span>next home.</span>
            </h1>

            <p>
                Create your resident account, explore available
                apartment units and submit a booking request
                that suits your stay.
            </p>

            <ul class="steps-list">

                <li>

                    <div class="step-number">
                        01
                    </div>

                    <div class="step-text">

                        <strong>
                            Create your account
                        </strong>

                        <span>
                            Add your personal and contact information.
                        </span>

                    </div>

                </li>

                <li>

                    <div class="step-number">
                        02
                    </div>

                    <div class="step-text">

                        <strong>
                            Browse available units
                        </strong>

                        <span>
                            View apartment details, rent and availability.
                        </span>

                    </div>

                </li>

                <li>

                    <div class="step-number">
                        03
                    </div>

                    <div class="step-text">

                        <strong>
                            Request your booking
                        </strong>

                        <span>
                            Select a 3 or 6 month stay and submit your request.
                        </span>

                    </div>

                </li>

            </ul>

        </div>

        <div class="brand-footer">

            <div class="brand-location">

                <i class="bi bi-geo-alt"></i>

                22/1 Soysakella Road, Nawalapitiya

            </div>

            <p>
                Apartment Hub Management System<br>

                © <?php echo date('Y'); ?>
                All rights reserved.
            </p>

        </div>

    </section>

    <!-- =====================================================
         RIGHT FORM PANEL
    ====================================================== -->
    <section class="form-panel">

        <div class="form-heading">

            <div class="form-heading-top">

                <div class="form-heading-badge">
                    <i class="bi bi-person-plus"></i>
                </div>

                <h2>
                    Create account
                </h2>

            </div>

            <p>
                Register first, then explore and request an available unit.
            </p>

        </div>

        <!-- ERROR -->
        <?php if ($error !== ''): ?>

            <div class="auth-alert">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?php echo htmlspecialchars($error); ?>
                </span>

            </div>

        <?php endif; ?>

        <!-- WORKFLOW INFO -->
        <div class="workflow-info">

            <i class="bi bi-info-circle-fill"></i>

            <div>
                After registration, sign in to
                <strong>browse available units</strong>,
                view full apartment details and submit a
                <strong>3 or 6 month booking request</strong>.
            </div>

        </div>

        <!-- REGISTER FORM -->
        <form method="POST">

            <div class="form-grid">

                <!-- FULL NAME -->
                <div class="form-group full">

                    <label
                        for="name"
                        class="form-label"
                    >
                        Full Name
                    </label>

                    <div class="input-wrap">

                        <i
                            class="bi bi-person input-icon"
                        ></i>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-input"
                            placeholder="Enter your full name"
                            value="<?php
                            echo htmlspecialchars($name);
                            ?>"
                            autocomplete="name"
                            maxlength="100"
                            required
                        >

                    </div>

                </div>

                <!-- EMAIL -->
                <div class="form-group full">

                    <label
                        for="email"
                        class="form-label"
                    >
                        Email Address
                    </label>

                    <div class="input-wrap">

                        <i
                            class="bi bi-envelope input-icon"
                        ></i>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-input"
                            placeholder="your@email.com"
                            value="<?php
                            echo htmlspecialchars($email);
                            ?>"
                            autocomplete="email"
                            maxlength="100"
                            required
                        >

                    </div>

                </div>

                <!-- PHONE -->
                <div class="form-group full">

                    <label
                        for="phone"
                        class="form-label"
                    >
                        Phone Number
                    </label>

                    <div class="input-wrap">

                        <i
                            class="bi bi-telephone input-icon"
                        ></i>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            class="form-input"
                            placeholder="07X XXX XXXX"
                            value="<?php
                            echo htmlspecialchars($phone);
                            ?>"
                            autocomplete="tel"
                            maxlength="20"
                            required
                        >

                    </div>

                </div>

                <!-- PASSWORD -->
                <div class="form-group">

                    <label
                        for="password"
                        class="form-label"
                    >
                        Password
                    </label>

                    <div class="input-wrap">

                        <i
                            class="bi bi-lock input-icon"
                        ></i>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input"
                            placeholder="Minimum 6 characters"
                            autocomplete="new-password"
                            minlength="6"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            onclick="togglePassword(
                                'password',
                                'passwordEye'
                            )"
                            aria-label="Show or hide password"
                        >

                            <i
                                id="passwordEye"
                                class="bi bi-eye"
                            ></i>

                        </button>

                    </div>

                </div>

                <!-- CONFIRM PASSWORD -->
                <div class="form-group">

                    <label
                        for="confirm_password"
                        class="form-label"
                    >
                        Confirm Password
                    </label>

                    <div class="input-wrap">

                        <i
                            class="bi bi-shield-lock input-icon"
                        ></i>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            class="form-input"
                            placeholder="Repeat your password"
                            autocomplete="new-password"
                            minlength="6"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            onclick="togglePassword(
                                'confirm_password',
                                'confirmEye'
                            )"
                            aria-label="Show or hide password"
                        >

                            <i
                                id="confirmEye"
                                class="bi bi-eye"
                            ></i>

                        </button>

                    </div>

                </div>

            </div>

            <!-- SUBMIT -->
            <button
                type="submit"
                class="register-button"
            >

                Create My Account

                <i class="bi bi-arrow-right"></i>

            </button>

        </form>

        <!-- LOGIN LINK -->
        <div class="login-text">

            Already have an account?

            <a href="login.php">
                Sign in here
            </a>

        </div>

        <!-- HOME LINK -->
        <div class="back-home">

            <a href="index.php">

                <i class="bi bi-arrow-left"></i>

                Back to Home

            </a>

        </div>

    </section>

</div>

<script>

function togglePassword(inputId, eyeId) {

    const input =
        document.getElementById(inputId);

    const eye =
        document.getElementById(eyeId);

    if (input.type === 'password') {

        input.type = 'text';

        eye.classList.remove('bi-eye');
        eye.classList.add('bi-eye-slash');

    } else {

        input.type = 'password';

        eye.classList.remove('bi-eye-slash');
        eye.classList.add('bi-eye');
    }
}

</script>

</body>

</html>