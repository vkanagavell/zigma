<?php
require('../connection.php');
require('../auth.php');

require_method("POST");
$user = current_user($conn);
require_permission($user, "leave.apply");
$me = (int) $user["id"];

$errors    = [];
$type      = $_POST["leave_type"] ?? "casual";
$startDate = trim($_POST["start_date"] ?? "");
$endDate   = trim($_POST["end_date"] ?? "");
$reason    = trim($_POST["reason"] ?? "");
$uuid      = trim($_POST["client_uuid"] ?? "");     // the app sends this when it syncs an offline request

if (!in_array($type, ["casual", "sick", "annual", "other"], true)) {
  $errors["leave_type"] = "Leave type must be casual, sick, annual or other";
}

if ($startDate == "" || !valid_date($startDate)) {
  $errors["start_date"] = "Use the date format YYYY-MM-DD";
} elseif ($startDate < date("Y-m-d")) {
  $errors["start_date"] = "Start date cannot be in the past";
}

if ($endDate == "" || !valid_date($endDate)) {
  $errors["end_date"] = "Use the date format YYYY-MM-DD";
} elseif (!isset($errors["start_date"]) && $endDate < $startDate) {
  $errors["end_date"] = "End date cannot be before the start date";
}

if (strlen($reason) > 500) {
  $errors["reason"] = "Reason can be 500 characters at most";
}

if ($uuid != "" && !preg_match('/^[a-fA-F0-9-]{36}$/', $uuid)) {
  $errors["client_uuid"] = "Invalid client_uuid";
}

if (!empty($errors)) {
  json_out(["status" => false, "message" => "Please fix the errors", "errors" => $errors], 422);
}

// the same offline request sent twice must not be saved twice
if ($uuid != "") {
  $result = mysqli_query($conn, "SELECT id FROM leave_requests WHERE client_uuid='$uuid' AND user_id=$me");
  if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    json_out(["status" => true, "message" => "Leave request already submitted", "id" => (int) $row["id"]]);
  }
}

// no overlap with another pending or approved request
$result = mysqli_query($conn, "SELECT id FROM leave_requests
                               WHERE user_id=$me AND status IN ('pending','approved')
                               AND start_date <= '$endDate' AND end_date >= '$startDate'");
if (mysqli_num_rows($result) > 0) {
  json_out(["status" => false, "message" => "You already have a leave request for these dates", "errors" => ["start_date" => "Dates overlap with another request"]], 409);
}

$reasonSafe = mysqli_real_escape_string($conn, $reason);
$uuidSql    = $uuid != "" ? "'$uuid'" : "NULL";

mysqli_query($conn, "INSERT INTO leave_requests (client_uuid, user_id, leave_type, start_date, end_date, reason)
                     VALUES ($uuidSql, $me, '$type', '$startDate', '$endDate', '$reasonSafe')");
$newId = (int) mysqli_insert_id($conn);

log_activity($conn, $me, "leave_apply", "leave", $newId, "Applied $type leave $startDate to $endDate");
json_out(["status" => true, "message" => "Leave request submitted", "id" => $newId], 201);
?>
