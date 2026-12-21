<?php
require('../connection.php');
require('../auth.php');

$user = current_user($conn);
require_permission($user, "role.view");

$sql = "SELECT r.id, r.name, r.description, r.is_system,
               (SELECT COUNT(*) FROM loginregister l WHERE l.role_id = r.id) AS user_count,
               (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count,
               (SELECT COUNT(*) FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id
                WHERE rp.role_id = r.id AND p.code = 'role.manage') AS is_admin
        FROM roles r
        ORDER BY r.id";
$result = mysqli_query($conn, $sql);

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
  $rows[] = $row;
}

json_out(["status" => true, "data" => $rows]);
?>
