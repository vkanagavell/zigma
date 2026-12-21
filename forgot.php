<?php
require('session.php');
if (isset($_SESSION['user_id']) && !session_is_expired()) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset password</title>
    <link rel="shortcut icon" href="https://cdn-icons-png.flaticon.com/512/295/295128.png">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css">
    <link rel="stylesheet" href="<?php echo asset('css/app.css'); ?>">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</head>

<body>
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1100;">
        <div id="toastBox" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastMsg"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <div class="auth-wrap">
        <form id="resetform" class="auth-card" novalidate>
            <h1>Reset your password</h1>
            <p class="text-muted mb-4">Enter your email or mobile number and choose a new password.</p>

            <label for="login_id" class="form-label">Email or mobile number</label>
            <div class="position-relative">
                <input type="text" name="login_id" id="login_id" class="form-control">
                <span id="user-check" class="position-absolute" style="right: 12px; top: 8px;"></span>
            </div>
            <span class="error" id="loginIdErr"></span>

            <label for="password" class="form-label mt-2">New password</label>
            <input type="password" name="password" id="password" class="form-control">
            <span class="error" id="passErr"></span>

            <label for="confirm_password" class="form-label mt-2">Confirm new password</label>
            <input type="password" name="confirm_password" id="confirm_password" class="form-control">
            <span class="error" id="confirmErr"></span>

            <button type="submit" id="btnSubmit" class="btn btn-primary w-100 mt-3">Reset password</button>

            <p class="text-center mt-3 mb-0"><a href="login.php">Back to sign in</a></p>
        </form>
    </div>

    <script src="<?php echo asset('js/common.js'); ?>"></script>
    <script src="<?php echo asset('js/forgotpwd.js'); ?>"></script>
</body>

</html>
