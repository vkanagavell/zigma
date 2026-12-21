<?php
require('../connection.php');
require('../auth.php');

$user = current_user($conn);
$me   = (int) $user["id"];

if (has_permission($user, "activity.view_all")) {
  $where = "1=1";
} elseif (has_permission($user, "activity.view_team")) {
  $where = scope_sql("team", $me, "a.user_id");
} else {
  json_out(["status" => false, "message" => "You do not have permission: activity.view_all or activity.view_team"], 403);
}

$limit = (int) ($_GET["limit"] ?? 100);
if ($limit < 1)   $limit = 100;
if ($limit > 500) $limit = 500;

$sql = "SELECT a.id, a.user_id, u.name AS user_name, a.action, a.entity, a.entity_id, a.details, a.created_at
        FROM activity_logs a
        LEFT JOIN loginregister u ON u.id = a.user_id
        WHERE $where
        ORDER BY a.id DESC
        LIMIT $limit";
$result = mysqli_query($conn, $sql);

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
  $rows[] = $row;
}

json_out(["status" => true, "data" => $rows]);
?>
