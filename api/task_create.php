<?php
require('../connection.php');
require('../auth.php');

require_method("POST");
$user = current_user($conn);
require_permission($user, "task.assign");
$me = (int) $user["id"];

$errors      = [];
$title       = trim($_POST["title"] ?? "");
$description = trim($_POST["description"] ?? "");
$assignedTo  = (int) ($_POST["assigned_to"] ?? 0);
$priority    = $_POST["priority"] ?? "medium";
$dueDate     = trim($_POST["due_date"] ?? "");

if ($title == "") {
  $errors["title"] = "Title is required";
} elseif (strlen($title) < 3 || strlen($title) > 150) {
  $errors["title"] = "Title must be 3 to 150 characters";
}

if (strlen($description) > 2000) {
  $errors["description"] = "Description is too long";
}

if (!in_array($priority, ["low", "medium", "high"], true)) {
  $errors["priority"] = "Priority must be low, medium or high";
}

if ($dueDate != "") {
  if (!valid_date($dueDate)) {
    $errors["due_date"] = "Use the date format YYYY-MM-DD";
  } elseif ($dueDate < date("Y-m-d")) {
    $errors["due_date"] = "Due date cannot be in the past";
  }
}

if ($assignedTo <= 0) {
  $errors["assigned_to"] = "Choose who gets this task";
} else {
  $result = mysqli_query($conn, "SELECT id, status FROM loginregister WHERE id=$assignedTo");
  if (mysqli_num_rows($result) == 0) {
    $errors["assigned_to"] = "User not found";
  } else {
    $target = mysqli_fetch_assoc($result);
    if ($target["status"] != "active") {
      $errors["assigned_to"] = "This user is inactive";
    } elseif (!has_permission($user, "task.view_all") && !is_team_member($conn, $me, $assignedTo)) {
      $errors["assigned_to"] = "You can assign tasks only to your team members";
    }
  }
}

if (!empty($errors)) {
  json_out(["status" => false, "message" => "Please fix the errors", "errors" => $errors], 422);
}

$titleSafe = mysqli_real_escape_string($conn, $title);
$descSafe  = mysqli_real_escape_string($conn, $description);
$dueSql    = $dueDate != "" ? "'$dueDate'" : "NULL";

mysqli_query($conn, "INSERT INTO tasks (title, description, assigned_to, assigned_by, priority, due_date)
                     VALUES ('$titleSafe', '$descSafe', $assignedTo, $me, '$priority', $dueSql)");
$newId = (int) mysqli_insert_id($conn);

log_activity($conn, $me, "task_create", "task", $newId, "Assigned task: $title");
json_out(["status" => true, "message" => "Task assigned successfully", "id" => $newId], 201);
?>
