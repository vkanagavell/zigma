<?php
require('session.php');
$_SESSION = [];
session_destroy();

// the page timer sends ?reason=idle so the login page can say why
header("Location: login.php" . (($_GET['reason'] ?? '') == 'idle' ? '?expired=1' : ''));
exit();
?>
