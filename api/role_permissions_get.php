<?php
require('../connection.php');
require('../auth.php');

$user = current_user($conn);
require_permission($user, "role.view");

$role_id = (int) ($_GET["role_id"] ?? 0);
if (!role_exists($conn, $role_id)) {
  json_out(["status" => false, "message" => "Role not found"], 404);
}

$result = mysqli_query($conn, "SELECT p.id, p.code FROM role_permissions rp
                               JOIN permissions p ON p.id = rp.permission_id
                               WHERE rp.role_id=$role_id ORDER BY p.id");

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
  $rows[] = $row;
}

json_out(["status" => true, "role_id" => $role_id, "data" => $rows]);
?>
