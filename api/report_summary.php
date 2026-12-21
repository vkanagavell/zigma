<?php
require('../connection.php');
require('../auth.php');

function counts($conn, $sql, $keys) {
  $out = array_fill_keys($keys, 0);
  $result = mysqli_query($conn, $sql);
  while ($row = mysqli_fetch_assoc($result)) {
    $out[$row["k"]] = (int) $row["c"];
  }
  return $out;
}

$user = current_user($conn);
require_permission($user, "report.view");

$data = [];

$data["employees"] = counts($conn, "SELECT status AS k, COUNT(*) AS c FROM loginregister GROUP BY status", ["active", "inactive"]);

$perRole = [];
$result = mysqli_query($conn, "SELECT r.name AS role, COUNT(l.id) AS total
                               FROM roles r LEFT JOIN loginregister l ON l.role_id = r.id
                               GROUP BY r.id, r.name ORDER BY r.id");
while ($row = mysqli_fetch_assoc($result)) {
  $perRole[] = ["role" => $row["role"], "total" => (int) $row["total"]];
}
$data["employees_per_role"] = $perRole;

$data["tasks_by_status"]   = counts($conn, "SELECT status AS k, COUNT(*) AS c FROM tasks GROUP BY status", ["pending", "in_progress", "completed"]);
$data["tasks_by_priority"] = counts($conn, "SELECT priority AS k, COUNT(*) AS c FROM tasks GROUP BY priority", ["low", "medium", "high"]);

$row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tasks WHERE due_date < CURDATE() AND status <> 'completed'"));
$data["tasks_overdue"] = (int) $row["c"];

$data["leaves_by_status"] = counts($conn, "SELECT status AS k, COUNT(*) AS c FROM leave_requests GROUP BY status", ["pending", "approved", "rejected"]);

json_out(["status" => true, "data" => $data]);
?>
