<?php
session_start();
require 'db.php';

$error = "";

if (!isset($_SESSION['reset_user_id'])) {
    header("Location: forgot_password.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if (empty($password) || empty($confirm)) {

        $error = "Please fill in both password fields.";

    } elseif ($password !== $confirm) {

        $error = "Passwords do not match.";

    } elseif (strlen($password) < 6) {

        $error = "Password must contain at least 6 characters.";

    } else {

        $hashed = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $user_id = $_SESSION['reset_user_id'];

        $stmt = $conn->prepare(
            "UPDATE users SET password = ? WHERE id = ?"
        );

        $stmt->bind_param(
            "si",
            $hashed,
            $user_id
        );

        if ($stmt->execute()) {

            unset($_SESSION['reset_user_id']);

            header(
                "Location: login.php?password_reset=1"
            );
            exit;

        } else {
            $error = "Password reset failed.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password - Apartment Hub</title>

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
            Reset Password
        </h4>

        <p style="font-size:13px; color:#87A7D0;">
            Create your new password.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">
                    New Password
                </label>

                <input type="password"
                       name="password"
                       class="form-control"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Confirm Password
                </label>

                <input type="password"
                       name="confirm_password"
                       class="form-control"
                       required>
            </div>

            <button type="submit"
                    class="btn w-100"
                    style="background:#0E1B48; color:white;">
                Reset Password
            </button>

        </form>

    </div>
</div>

</body>
</html>