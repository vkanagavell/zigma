<?php
require('../connection.php');
require('../auth.php');

$user  = current_user($conn);
$me    = (int) $user["id"];
$scope = list_scope($user, "leave");

if ($scope === null) {
  json_out(["status" => false, "message" => "You do not have permission to view leave"], 403);
}

$where = scope_sql($scope, $me, "l.user_id");

$status = $_GET["status"] ?? "";
if ($status != "") {
  if (!in_array($status, ["pending", "approved", "rejected"], true)) {
    json_out(["status" => false, "message" => "Invalid status"], 400);
  }
  $where .= " AND l.status='$status'";
}

$sql = "SELECT l.id, l.user_id, u.name AS user_name, l.leave_type, l.start_date, l.end_date,
               (DATEDIFF(l.end_date, l.start_date) + 1) AS days,
               l.reason, l.status, l.reviewed_by, rv.name AS reviewed_by_name,
               l.reviewed_at, l.review_note, l.created_at
        FROM leave_requests l
        JOIN loginregister u ON u.id = l.user_id
        LEFT JOIN loginregister rv ON rv.id = l.reviewed_by
        WHERE $where
        ORDER BY l.id DESC";
$result = mysqli_query($conn, $sql);

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
  $rows[] = $row;
}

json_out(["status" => true, "scope" => $scope, "data" => $rows]);
?>
