<?php
session_start();
require 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = trim($_POST['email']);

    $stmt = $conn->prepare(
        "SELECT id, email FROM users WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {

        $_SESSION['reset_user_id'] = $user['id'];

        header("Location: reset_password.php");
        exit;

    } else {
        $error = "No account found with that email.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password - Apartment Hub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body style="
    background:#060810;
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
">

<div class="card border-0 shadow"
     style="width:400px; border-radius:20px;">

    <div class="card-body p-4">

        <h4 style="color:#0E1B48; font-weight:700;">
            Forgot Password
        </h4>

        <p style="font-size:13px; color:#87A7D0;">
            Enter your registered email address.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">
                    Email Address
                </label>

                <input type="email"
                       name="email"
                       class="form-control"
                       required>
            </div>

            <button type="submit"
                    class="btn w-100"
                    style="background:#0E1B48; color:white;">
                Continue
            </button>

        </form>

        <div class="text-center mt-3">
            <a href="login.php"
               style="color:#C18DB4; text-decoration:none;">
                ← Back to Login
            </a>
        </div>

    </div>
</div>

</body>
</html>