<?php
require('../connection.php');
require('../auth.php');

require_method("POST");
$user = current_user($conn);
require_permission($user, "task.update_status");
$me = (int) $user["id"];

$id     = (int) ($_POST["id"] ?? 0);
$status = $_POST["status"] ?? "";

if (!in_array($status, ["pending", "in_progress", "completed"], true)) {
  json_out(["status" => false, "message" => "Status must be pending, in_progress or completed"], 422);
}

$result = mysqli_query($conn, "SELECT id, title, status, assigned_to FROM tasks WHERE id=$id");
if (mysqli_num_rows($result) == 0) {
  json_out(["status" => false, "message" => "Task not found"], 404);
}
$task = mysqli_fetch_assoc($result);

// the person who got the task can change it. Users who can see all tasks can too
if ($task["assigned_to"] != $me && !has_permission($user, "task.view_all")) {
  json_out(["status" => false, "message" => "You can update only your own tasks"], 403);
}

mysqli_query($conn, "UPDATE tasks SET status='$status' WHERE id=$id");

log_activity($conn, $me, "task_status", "task", $id, $task["title"] . ": " . $task["status"] . " to " . $status);
json_out(["status" => true, "message" => "Task status updated"]);
?>
