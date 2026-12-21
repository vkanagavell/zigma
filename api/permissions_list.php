<?php
require('../connection.php');
require('../auth.php');

$user = current_user($conn);
require_permission($user, "role.view");

$result = mysqli_query($conn, "SELECT id, code, module, description FROM permissions ORDER BY module, id");

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
  $rows[] = $row;
}

json_out(["status" => true, "data" => $rows]);
?>
