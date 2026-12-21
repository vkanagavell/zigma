<?php
// App: send the refresh_token, so it is cancelled on the server. Then delete both tokens from flutter_secure_storage.
// Website or Postman: the session is destroyed.
require('../connection.php');
require('../auth.php');

$plain = trim($_POST["refresh_token"] ?? "");
if (preg_match('/^[a-f0-9]{64}$/', $plain)) {
  $hash = hash('sha256', $plain);
  mysqli_query($conn, "UPDATE refresh_tokens SET revoked=1 WHERE token_hash='$hash'");
}

if (session_status() === PHP_SESSION_ACTIVE) {
  $_SESSION = [];
  session_destroy();
}

json_out(["status" => true, "message" => "Logged out"]);
?>
