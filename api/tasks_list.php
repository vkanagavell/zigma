<?php
require('../connection.php');
require('../auth.php');

$user  = current_user($conn);
$me    = (int) $user["id"];
$scope = list_scope($user, "task");

if ($scope === null) {
  json_out(["status" => false, "message" => "You do not have permission to view tasks"], 403);
}

$where = scope_sql($scope, $me, "t.assigned_to");

$status = $_GET["status"] ?? "";
if ($status != "") {
  if (!in_array($status, ["pending", "in_progress", "completed"], true)) {
    json_out(["status" => false, "message" => "Invalid status"], 400);
  }
  $where .= " AND t.status='$status'";
}

$assignedTo = (int) ($_GET["assigned_to"] ?? 0);
if ($assignedTo > 0) {
  $where .= " AND t.assigned_to=$assignedTo";
}

$sql = "SELECT t.id, t.title, t.description, t.status, t.priority, t.due_date,
               t.assigned_to, u.name AS assigned_to_name,
               t.assigned_by, b.name AS assigned_by_name,
               t.created_at, t.updated_at
        FROM tasks t
        JOIN loginregister u ON u.id = t.assigned_to
        LEFT JOIN loginregister b ON b.id = t.assigned_by
        WHERE $where
        ORDER BY t.id DESC";
$result = mysqli_query($conn, $sql);

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
  $rows[] = $row;
}

json_out(["status" => true, "scope" => $scope, "data" => $rows]);
?>
