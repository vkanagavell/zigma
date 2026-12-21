<?php
require('../connection.php');
require('../auth.php');

$user = current_user($conn);
$id   = (int) $user["id"];

$sql = "SELECT l.id, l.name, l.email, l.phone, l.department, l.designation,
               l.role_id, r.name AS role_name, l.manager_id, m.name AS manager_name
        FROM loginregister l
        JOIN roles r ON r.id = l.role_id
        LEFT JOIN loginregister m ON m.id = l.manager_id
        WHERE l.id=$id";
$row = mysqli_fetch_assoc(mysqli_query($conn, $sql));

json_out(["status" => true, "user" => $row, "permissions" => $user["permissions"], "session_timeout" => SESSION_TIMEOUT]);
?>
