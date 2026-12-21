<?php
require('../connection.php');
require('../auth.php');

$user = current_user($conn);
$me   = (int) $user["id"];

if (has_permission($user, "employee.view_all")) {
  $where = "1=1";
} elseif (has_permission($user, "employee.view_team")) {
  $where = "l.manager_id=$me";
} else {
  json_out(["status" => false, "message" => "You do not have permission: employee.view_all or employee.view_team"], 403);
}

$sql = "SELECT l.id, l.name, l.email, l.phone, l.department, l.designation, l.status,
               l.role_id, r.name AS role_name, l.manager_id, m.name AS manager_name, l.reg_date
        FROM loginregister l
        JOIN roles r ON r.id = l.role_id
        LEFT JOIN loginregister m ON m.id = l.manager_id
        WHERE $where
        ORDER BY l.id DESC";
$result = mysqli_query($conn, $sql);

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
  $rows[] = $row;
}

json_out(["status" => true, "data" => $rows]);
?>
