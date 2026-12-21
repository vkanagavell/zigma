<?php
require('../connection.php');
require('../auth.php');

require_method("POST");
$user = current_user($conn);
require_permission($user, "leave.approve");
$me = (int) $user["id"];

$id     = (int) ($_POST["id"] ?? 0);
$action = $_POST["action"] ?? "";
$note   = trim($_POST["note"] ?? "");

if (!in_array($action, ["approve", "reject"], true)) {
  json_out(["status" => false, "message" => "Action must be approve or reject"], 422);
}
if (strlen($note) > 255) {
  json_out(["status" => false, "message" => "Note can be 255 characters at most"], 422);
}

$sql = "SELECT l.id, l.user_id, l.status, u.manager_id
        FROM leave_requests l
        JOIN loginregister u ON u.id = l.user_id
        WHERE l.id=$id";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) == 0) {
  json_out(["status" => false, "message" => "Leave request not found"], 404);
}
$leave = mysqli_fetch_assoc($result);

if ($leave["user_id"] == $me) {
  json_out(["status" => false, "message" => "You cannot review your own leave request"], 403);
}

// all leave, or only my team
if (!has_permission($user, "leave.view_all") && $leave["manager_id"] != $me) {
  json_out(["status" => false, "message" => "You can review only your team members' leave"], 403);
}

if ($leave["status"] != "pending") {
  json_out(["status" => false, "message" => "This request is already " . $leave["status"]], 409);
}

$newStatus = $action == "approve" ? "approved" : "rejected";
$noteSafe  = mysqli_real_escape_string($conn, $note);

mysqli_query($conn, "UPDATE leave_requests
                     SET status='$newStatus', reviewed_by=$me, reviewed_at=NOW(), review_note='$noteSafe'
                     WHERE id=$id");

log_activity($conn, $me, "leave_review", "leave", $id, "Leave $newStatus");
json_out(["status" => true, "message" => "Leave request $newStatus"]);
?>
