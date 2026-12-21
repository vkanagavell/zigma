<?php
// The app calls this when the access token has expired. It sends the refresh token, and gets a NEW pair of tokens.
// The old refresh token stops working (rotation).
define('NO_SESSION', true);
require('../connection.php');
require('../auth.php');

require_method("POST");

$plain = trim($_POST["refresh_token"] ?? "");
if (!preg_match('/^[a-f0-9]{64}$/', $plain)) {
  json_out(["status" => false, "message" => "Invalid refresh token"], 401);
}

$hash   = hash('sha256', $plain);
$result = mysqli_query($conn, "SELECT id, user_id, expires_at, revoked FROM refresh_tokens WHERE token_hash='$hash'");

if (mysqli_num_rows($result) == 0) {
  json_out(["status" => false, "message" => "Invalid refresh token"], 401);
}
$row    = mysqli_fetch_assoc($result);
$userId = (int) $row["user_id"];

// a cancelled or used token comes again: it may be stolen, so every login of this user ends
if ($row["revoked"] == 1) {
  mysqli_query($conn, "UPDATE refresh_tokens SET revoked=1 WHERE user_id=$userId");
  json_out(["status" => false, "message" => "Refresh token is not valid any more. Please login again"], 401);
}

if (strtotime($row["expires_at"]) < time()) {
  json_out(["status" => false, "message" => "Refresh token expired. Please login again"], 401);
}

// the user must still be active
$u = mysqli_query($conn, "SELECT status FROM loginregister WHERE id=$userId");
$user = mysqli_fetch_assoc($u);
if (!$user || $user["status"] != "active") {
  mysqli_query($conn, "UPDATE refresh_tokens SET revoked=1 WHERE user_id=$userId");
  json_out(["status" => false, "message" => "Account is inactive"], 403);
}

// rotate: old token off, new tokens on
mysqli_query($conn, "UPDATE refresh_tokens SET revoked=1 WHERE id=" . (int) $row["id"]);

json_out(array_merge(["status" => true, "message" => "Token refreshed"], issue_tokens($conn, $userId)));
?>
