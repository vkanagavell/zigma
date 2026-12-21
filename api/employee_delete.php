<?php
require('../connection.php');
require('../auth.php');

require_method("POST");
$user = current_user($conn);
require_permission($user, "employee.delete");
$me = (int) $user["id"];

$id = (int) ($_POST["id"] ?? 0);
if ($id <= 0) {
  json_out(["status" => false, "message" => "Invalid user"], 400);
}
if ($id == $me) {
  json_out(["status" => false, "message" => "You cannot delete your own account"], 400);
}

$result = mysqli_query($conn, "SELECT id, name, role_id, manager_id FROM loginregister WHERE id=$id");
if (mysqli_num_rows($result) == 0) {
  json_out(["status" => false, "message" => "User not found"], 404);
}
$target = mysqli_fetch_assoc($result);

if (role_is_admin($conn, $target["role_id"])) {
  json_out(["status" => false, "message" => "An admin account cannot be deleted"], 403);
}

$all = has_permission($user, "employee.view_all");
if (!$all && $target["manager_id"] != $me) {
  json_out(["status" => false, "message" => "You can delete only your team members"], 403);
}

mysqli_query($conn, "DELETE FROM loginregister WHERE id=$id");

log_activity($conn, $me, "employee_delete", "user", 0, "Deleted " . $target["name"]);
json_out(["status" => true, "message" => "Employee deleted successfully"]);
?>
