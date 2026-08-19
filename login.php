<?php
session_start();
require 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE email = ?"
    );

    if ($stmt) {

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {

            if (password_verify($password, $user['password'])) {

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: resident/dashboard.php");
                }

                exit;

            } else {
                $error = "Incorrect password.";
            }

        } else {
            $error = "No account found with that email.";
        }

        $stmt->close();

    } else {
        $error = "Unable to sign in right now.";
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

<title>Sign In - Apartment Hub</title>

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
   LOGIN SHELL
========================================================= */

.login-shell {

    width: min(100%, 980px);
    min-height: 610px;

    display: grid;

    grid-template-columns:
        minmax(0, 1.08fr)
        minmax(360px, 0.92fr);

    background: var(--snow);

    border:
        1px solid rgba(221, 215, 206, 0.92);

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

    padding: 48px;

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

    width: 330px;
    height: 330px;

    right: -120px;
    bottom: -135px;

    border-radius: 50%;

    background:
        rgba(179, 166, 146, 0.13);
}

.brand-panel::after {

    content: '';

    position: absolute;

    width: 210px;
    height: 210px;

    left: -90px;
    top: -80px;

    border-radius: 50%;

    background:
        rgba(221, 229, 220, 0.08);
}


/* BRAND */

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


/* MIDDLE */

.brand-content {

    position: relative;
    z-index: 2;

    margin:
        42px 0;
}

.brand-kicker {

    margin-bottom: 14px;

    display: inline-flex;
    align-items: center;

    gap: 7px;

    padding:
        7px 11px;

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

    max-width: 430px;

    margin:
        0 0 14px;

    color: #FFFFFF;

    font-size:
        clamp(30px, 4vw, 42px);

    font-weight: 800;

    line-height: 1.12;

    letter-spacing: -1.3px;
}

.brand-content h1 span {

    color: #C7D2C4;
}

.brand-content > p {

    max-width: 450px;

    margin-bottom: 28px;

    color:
        rgba(255, 255, 255, 0.62);

    font-size: 13px;

    line-height: 1.75;
}


/* FEATURES */

.feature-list {

    margin: 0;
    padding: 0;

    list-style: none;

    display: grid;

    gap: 12px;
}

.feature-list li {

    display: flex;
    align-items: center;

    gap: 10px;

    color:
        rgba(255, 255, 255, 0.78);

    font-size: 12px;
}

.feature-check {

    width: 22px;
    height: 22px;

    min-width: 22px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 7px;

    background:
        rgba(221, 229, 220, 0.12);

    color: #DDE5DC;

    font-size: 11px;
}


/* FOOTER */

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

    font-size: 11px;
    font-weight: 600;
}

.brand-footer p {

    margin: 0;

    color:
        rgba(255, 255, 255, 0.38);

    font-size: 10px;

    line-height: 1.6;
}


/* =========================================================
   FORM PANEL
========================================================= */

.form-panel {

    padding:
        54px 46px;

    display: flex;
    flex-direction: column;
    justify-content: center;

    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #FFFFFF 100%
        );
}

.form-heading {

    margin-bottom: 28px;
}

.form-heading-badge {

    width: 42px;
    height: 42px;

    margin-bottom: 16px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 12px;

    background:
        var(--sage-soft);

    color:
        var(--sage-dark);

    font-size: 17px;
}

.form-heading h2 {

    margin:
        0 0 6px;

    color:
        var(--peacock);

    font-size: 25px;
    font-weight: 800;

    letter-spacing: -0.6px;
}

.form-heading p {

    margin: 0;

    color:
        var(--text-light);

    font-size: 12px;
}


/* =========================================================
   ALERTS
========================================================= */

.auth-alert {

    margin-bottom: 20px;

    padding:
        12px 14px;

    display: flex;
    align-items: flex-start;

    gap: 9px;

    border-radius: 11px;

    font-size: 11px;
    font-weight: 600;

    line-height: 1.5;
}

.auth-alert.error {

    background:
        var(--danger-soft);

    border:
        1px solid #E7C5C0;

    color:
        var(--danger);
}

.auth-alert.success {

    background:
        var(--sage-soft);

    border:
        1px solid #CBD8C9;

    color:
        var(--sage-dark);
}


/* =========================================================
   FORM
========================================================= */

.form-group {

    margin-bottom: 18px;
}

.form-label {

    margin-bottom: 7px;

    display: block;

    color:
        var(--text-medium);

    font-size: 10px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 0.7px;
}

.input-wrap {

    position: relative;
}

.input-icon {

    position: absolute;

    left: 14px;
    top: 50%;

    transform:
        translateY(-50%);

    color:
        var(--text-light);

    font-size: 14px;

    pointer-events: none;
}

.form-input {

    width: 100%;

    min-height: 46px;

    padding:
        10px 44px
        10px 42px;

    border:
        1px solid
        var(--border);

    border-radius: 11px;

    background: #FFFFFF;

    color:
        var(--peacock);

    font-family:
        'Inter',
        sans-serif;

    font-size: 12px;

    outline: none;

    transition:
        border-color 0.2s ease,
        box-shadow 0.2s ease;
}

.form-input::placeholder {

    color: #A7ADA9;
}

.form-input:focus {

    border-color:
        var(--sage);

    box-shadow:
        0 0 0 3px
        rgba(98, 116, 96, 0.12);
}


/* PASSWORD TOGGLE */

.password-toggle {

    position: absolute;

    right: 12px;
    top: 50%;

    transform:
        translateY(-50%);

    width: 30px;
    height: 30px;

    display: flex;
    align-items: center;
    justify-content: center;

    border: none;

    border-radius: 8px;

    background: transparent;

    color:
        var(--text-light);

    cursor: pointer;
}

.password-toggle:hover {

    background:
        var(--sage-soft);

    color:
        var(--sage-dark);
}


/* OPTIONS */

.form-options {

    margin:
        -2px 0 20px;

    display: flex;
    justify-content: flex-end;
}

.forgot-link {

    color:
        var(--sage-dark);

    font-size: 11px;
    font-weight: 700;

    text-decoration: none;
}

.forgot-link:hover {

    color:
        var(--peacock);
}


/* BUTTON */

.login-button {

    width: 100%;

    min-height: 47px;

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

.login-button:hover {

    transform:
        translateY(-2px);

    box-shadow:
        0 10px 24px
        rgba(16, 47, 48, 0.20);
}


/* DIVIDER */

.auth-divider {

    margin:
        22px 0;

    display: flex;
    align-items: center;

    gap: 12px;

    color:
        var(--text-light);

    font-size: 10px;
}

.auth-divider::before,
.auth-divider::after {

    content: '';

    flex: 1;

    height: 1px;

    background:
        var(--border);
}


/* LINKS */

.register-text {

    text-align: center;

    color:
        var(--text-medium);

    font-size: 11px;
}

.register-text a {

    color:
        var(--sage-dark);

    font-weight: 750;

    text-decoration: none;
}

.register-text a:hover {

    color:
        var(--peacock);
}

.back-home {

    margin-top: 15px;

    text-align: center;
}

.back-home a {

    display: inline-flex;
    align-items: center;

    gap: 5px;

    color:
        var(--text-light);

    font-size: 10px;

    text-decoration: none;
}

.back-home a:hover {

    color:
        var(--peacock);
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 900px) {

    body {
        padding: 20px;
    }

    .login-shell {

        grid-template-columns:
            minmax(0, 0.95fr)
            minmax(340px, 1.05fr);
    }

    .brand-panel {

        padding:
            40px 32px;
    }

    .form-panel {

        padding:
            46px 34px;
    }

    .brand-content h1 {

        font-size: 31px;
    }
}


@media (max-width: 720px) {

    body {

        padding: 16px;

        align-items:
            flex-start;
    }

    .login-shell {

        width: 100%;

        min-height: auto;

        grid-template-columns: 1fr;

        margin:
            12px 0;
    }

    .brand-panel {

        min-height: auto;

        padding:
            28px 26px;

        gap: 28px;
    }

    .brand-content {

        margin: 0;
    }

    .brand-content h1 {

        font-size: 29px;
    }

    .feature-list {

        display: none;
    }

    .brand-footer {

        display: none;
    }

    .form-panel {

        padding:
            36px 26px;
    }
}


@media (max-width: 420px) {

    body {

        padding: 10px;
    }

    .login-shell {

        margin:
            5px 0;

        border-radius: 18px;
    }

    .brand-panel {

        padding:
            23px 20px;
    }

    .brand-content h1 {

        font-size: 25px;
    }

    .brand-content > p {

        margin-bottom: 0;

        font-size: 11px;
    }

    .form-panel {

        padding:
            30px 20px;
    }

    .form-heading h2 {

        font-size: 22px;
    }
}

</style>

</head>


<body>


<div class="login-shell">


    <!-- =====================================================
         LEFT BRAND PANEL
    ====================================================== -->
    <section class="brand-panel">


        <div class="brand-logo">

            <div class="brand-logo-icon">

                <i class="bi bi-buildings"></i>

            </div>

            <div class="brand-logo-text">

                Apartment
                <span>Hub</span>

            </div>

        </div>


        <div class="brand-content">


            <div class="brand-kicker">

                <i class="bi bi-house-heart"></i>

                Smart Apartment Living

            </div>


            <h1>

                Everything your
                community needs,
                <span>in one place.</span>

            </h1>


            <p>

                Manage rent, utilities, maintenance,
                parking and resident services through
                one secure apartment management system.

            </p>


            <ul class="feature-list">


                <li>

                    <span class="feature-check">

                        <i class="bi bi-check2"></i>

                    </span>

                    Track rent and utility payments

                </li>


                <li>

                    <span class="feature-check">

                        <i class="bi bi-check2"></i>

                    </span>

                    Submit complaints and maintenance requests

                </li>


                <li>

                    <span class="feature-check">

                        <i class="bi bi-check2"></i>

                    </span>

                    View parking and community updates

                </li>


                <li>

                    <span class="feature-check">

                        <i class="bi bi-check2"></i>

                    </span>

                    Send emergency alerts instantly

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


            <div class="form-heading-badge">

                <i class="bi bi-person-lock"></i>

            </div>


            <h2>
                Welcome back
            </h2>


            <p>
                Sign in to access your Apartment Hub account.
            </p>


        </div>


        <!-- ERROR -->
        <?php if ($error !== ''): ?>

            <div class="auth-alert error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>

                    <?php
                    echo htmlspecialchars($error);
                    ?>

                </span>

            </div>

        <?php endif; ?>


        <!-- REGISTER SUCCESS -->
        <?php if (isset($_GET['registered'])): ?>

            <div class="auth-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Registered successfully. Please sign in.
                </span>

            </div>

        <?php endif; ?>


        <!-- PASSWORD RESET SUCCESS -->
        <?php if (isset($_GET['password_reset'])): ?>

            <div class="auth-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Password reset successfully. Please sign in.
                </span>

            </div>

        <?php endif; ?>


        <!-- LOGOUT SUCCESS -->
        <?php if (isset($_GET['logout'])): ?>

            <div class="auth-alert success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    Logged out successfully.
                </span>

            </div>

        <?php endif; ?>


        <!-- LOGIN FORM -->
        <form method="POST">


            <!-- EMAIL -->
            <div class="form-group">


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
                        echo htmlspecialchars(
                            $_POST['email'] ?? ''
                        );
                        ?>"
                        autocomplete="email"
                        required
                    >


                </div>


            </div>


            <!-- PASSWORD -->
            <div class="form-group">


                <label
                    for="passIn"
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
                        id="passIn"
                        name="password"
                        class="form-input"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >


                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePw()"
                        aria-label="Show or hide password"
                    >

                        <i
                            id="passwordEye"
                            class="bi bi-eye"
                        ></i>

                    </button>


                </div>


            </div>


            <!-- FORGOT PASSWORD -->
            <div class="form-options">


                <a
                    href="forgot_password.php"
                    class="forgot-link"
                >

                    Forgot password?

                </a>


            </div>


            <!-- SUBMIT -->
            <button
                type="submit"
                class="login-button"
            >

                Sign In

                <i class="bi bi-arrow-right"></i>

            </button>


        </form>


        <!-- DIVIDER -->
        <div class="auth-divider">

            New to Apartment Hub?

        </div>


        <!-- REGISTER -->
        <div class="register-text">

            New resident?

            <a href="register.php">

                Create your account

            </a>

        </div>


        <!-- HOME -->
        <div class="back-home">

            <a href="index.php">

                <i class="bi bi-arrow-left"></i>

                Back to Home

            </a>

        </div>


    </section>


</div>


<script>

function togglePw() {

    const input =
        document.getElementById('passIn');

    const eye =
        document.getElementById('passwordEye');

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