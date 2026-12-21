<?php
require('../connection.php');
require('../auth.php');

require_method("POST");
$user = current_user($conn);
require_permission($user, "role.manage");

$role_id = (int) ($_POST["role_id"] ?? 0);
if (!role_exists($conn, $role_id)) {
  json_out(["status" => false, "message" => "Role not found"], 404);
}
if ($role_id == (int) $user["role_id"]) {
  json_out(["status" => false, "message" => "You cannot change the permissions of your own role"], 403);
}

// permission_ids can be an array (permission_ids[]=1&permission_ids[]=2) or text "1,2,3"
$input = $_POST["permission_ids"] ?? [];
if (!is_array($input)) {
  $input = $input === "" ? [] : explode(",", $input);
}
$ids = array_values(array_unique(array_filter(array_map("intval", $input), function ($v) {
  return $v > 0;
})));

if (count($ids) > 0) {
  $list = implode(",", $ids);
  $row  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM permissions WHERE id IN ($list)"));
  if ($row["c"] != count($ids)) {
    json_out(["status" => false, "message" => "One or more permissions do not exist"], 422);
  }
}

mysqli_begin_transaction($conn);
try {
  mysqli_query($conn, "DELETE FROM role_permissions WHERE role_id=$role_id");

  if (count($ids) > 0) {
    $values = [];
    foreach ($ids as $pid) {
      $values[] = "($role_id, $pid)";
    }
    mysqli_query($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES " . implode(",", $values));
  }

  mysqli_commit($conn);
} catch (mysqli_sql_exception $e) {
  mysqli_rollback($conn);
  throw $e;
}

log_activity($conn, $user["id"], "role_permissions", "role", $role_id, "Set " . count($ids) . " permissions");
json_out(["status" => true, "message" => "Permissions saved successfully"]);
?>
