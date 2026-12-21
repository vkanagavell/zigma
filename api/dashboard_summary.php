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
require_permission($user, "dashboard.view");
$me = (int) $user["id"];

$taskKeys  = ["pending", "in_progress", "completed"];
$leaveKeys = ["pending", "approved", "rejected"];

$data = [];
$data["my_tasks"]  = counts($conn, "SELECT status AS k, COUNT(*) AS c FROM tasks WHERE assigned_to=$me GROUP BY status", $taskKeys);
$data["my_leaves"] = counts($conn, "SELECT status AS k, COUNT(*) AS c FROM leave_requests WHERE user_id=$me GROUP BY status", $leaveKeys);

// my 5 latest tasks
$recent = [];
$result = mysqli_query($conn, "SELECT id, title, status, priority, due_date FROM tasks WHERE assigned_to=$me ORDER BY id DESC LIMIT 5");
while ($row = mysqli_fetch_assoc($result)) {
  $recent[] = $row;
}
$data["recent_tasks"] = $recent;

// team size
if (has_permission($user, "employee.view_all")) {
  $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM loginregister WHERE status='active'"));
  $data["team_size"] = (int) $row["c"];
} elseif (has_permission($user, "employee.view_team")) {
  $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM loginregister WHERE manager_id=$me AND status='active'"));
  $data["team_size"] = (int) $row["c"];
}

// team tasks
$taskScope = list_scope($user, "task");
if ($taskScope == "team" || $taskScope == "all") {
  $where = scope_sql($taskScope, $me, "assigned_to");
  $data["team_tasks"] = counts($conn, "SELECT status AS k, COUNT(*) AS c FROM tasks WHERE $where GROUP BY status", $taskKeys);
}

// leave requests waiting for me
if (has_permission($user, "leave.approve")) {
  if (has_permission($user, "leave.view_all")) {
    $sql = "SELECT COUNT(*) AS c FROM leave_requests WHERE status='pending' AND user_id<>$me";
  } else {
    $sql = "SELECT COUNT(*) AS c FROM leave_requests l JOIN loginregister u ON u.id=l.user_id
            WHERE l.status='pending' AND u.manager_id=$me";
  }
  $row = mysqli_fetch_assoc(mysqli_query($conn, $sql));
  $data["pending_approvals"] = (int) $row["c"];
}

json_out(["status" => true, "data" => $data]);
?>
