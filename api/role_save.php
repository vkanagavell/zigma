<?php
require('../connection.php');
require('../auth.php');

require_method("POST");
$user = current_user($conn);
require_permission($user, "role.manage");

$errors      = [];
$id          = (int) ($_POST["id"] ?? 0);        // 0 = new role
$name        = trim($_POST["name"] ?? "");
$description = trim($_POST["description"] ?? "");

if ($name == "") {
  $errors["name"] = "Role name is required";
} elseif (!preg_match('/^[a-zA-Z0-9_ ]{2,30}$/', $name)) {
  $errors["name"] = "Role name can have only letters, numbers, spaces and underscores (2 to 30)";
}

if (strlen($description) > 100) {
  $errors["description"] = "Description can be 100 characters at most";
}

if ($id > 0) {
  $result = mysqli_query($conn, "SELECT id, name, is_system FROM roles WHERE id=$id");
  if (mysqli_num_rows($result) == 0) {
    json_out(["status" => false, "message" => "Role not found"], 404);
  }
  $role = mysqli_fetch_assoc($result);
  if ($role["is_system"] == 1 && $name != $role["name"]) {
    $errors["name"] = "The name of a system role cannot be changed";
  }
}

if (!empty($errors)) {
  json_out(["status" => false, "message" => "Please fix the errors", "errors" => $errors], 422);
}

$nameSafe = mysqli_real_escape_string($conn, $name);
$descSafe = mysqli_real_escape_string($conn, $description);

try {
  if ($id > 0) {
    mysqli_query($conn, "UPDATE roles SET name='$nameSafe', description='$descSafe' WHERE id=$id");
    log_activity($conn, $user["id"], "role_update", "role", $id, "Updated role $name");
    json_out(["status" => true, "message" => "Role updated successfully"]);
  }

  mysqli_query($conn, "INSERT INTO roles (name, description) VALUES ('$nameSafe', '$descSafe')");
  $newId = (int) mysqli_insert_id($conn);
  log_activity($conn, $user["id"], "role_create", "role", $newId, "Created role $name");
  json_out(["status" => true, "message" => "Role created successfully", "id" => $newId], 201);
} catch (mysqli_sql_exception $e) {
  if ($e->getCode() == 1062) {
    json_out(["status" => false, "message" => "Role name already exists", "errors" => ["name" => "Role name already exists"]], 409);
  }
  throw $e;
}
?>
