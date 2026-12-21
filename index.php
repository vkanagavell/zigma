<?php
require('session.php');

if (isset($_SESSION['user_id']) && !session_is_expired()) {
    header("Location: dashboard.php");
} else {
    header("Location: login.php");
}
exit();
?>
