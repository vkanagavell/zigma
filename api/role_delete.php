<?php
require('../connection.php');
require('../auth.php');

require_method("POST");
$user = current_user($conn);
require_permission($user, "role.manage");

$id = (int) ($_POST["id"] ?? 0);

$result = mysqli_query($conn, "SELECT id, name, is_system FROM roles WHERE id=$id");
if (mysqli_num_rows($result) == 0) {
  json_out(["status" => false, "message" => "Role not found"], 404);
}
$role = mysqli_fetch_assoc($result);

if ($role["is_system"] == 1) {
  json_out(["status" => false, "message" => "A system role cannot be deleted"], 403);
}

$row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM loginregister WHERE role_id=$id"));
if ($row["c"] > 0) {
  json_out(["status" => false, "message" => "This role is used by " . $row["c"] . " user(s). Move them to another role first"], 409);
}

mysqli_query($conn, "DELETE FROM roles WHERE id=$id");

log_activity($conn, $user["id"], "role_delete", "role", 0, "Deleted role " . $role["name"]);
json_out(["status" => true, "message" => "Role deleted successfully"]);
?>
