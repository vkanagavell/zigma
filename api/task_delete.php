<?php
require('../connection.php');
require('../auth.php');

require_method("POST");
$user = current_user($conn);
require_permission($user, "task.delete");
$me = (int) $user["id"];

$id = (int) ($_POST["id"] ?? 0);

$result = mysqli_query($conn, "SELECT id, title, assigned_to, assigned_by FROM tasks WHERE id=$id");
if (mysqli_num_rows($result) == 0) {
  json_out(["status" => false, "message" => "Task not found"], 404);
}
$task = mysqli_fetch_assoc($result);

if (!has_permission($user, "task.view_all")) {
  $mine = $task["assigned_by"] == $me || is_team_member($conn, $me, $task["assigned_to"]);
  if (!$mine) {
    json_out(["status" => false, "message" => "You can delete only tasks of your team"], 403);
  }
}

mysqli_query($conn, "DELETE FROM tasks WHERE id=$id");

log_activity($conn, $me, "task_delete", "task", 0, "Deleted task: " . $task["title"]);
json_out(["status" => true, "message" => "Task deleted successfully"]);
?>
