<?php
require('../connection.php');
require('../auth.php');

function email_validation($email) {
    $pattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';

    return preg_match($pattern, $email) === 1;
}

function test_input($data) {
  $data = trim($data);
  $data = stripslashes($data);
  $data = htmlspecialchars($data);
  return $data;
}

require_method("POST");
$user = current_user($conn);
require_permission($user, "employee.update");
$me = (int) $user["id"];

$id = (int) ($_POST["id"] ?? 0);
if ($id <= 0) {
  json_out(["status" => false, "message" => "Invalid user"], 400);
}

$result = mysqli_query($conn, "SELECT id, role_id, manager_id FROM loginregister WHERE id=$id");
if (mysqli_num_rows($result) == 0) {
  json_out(["status" => false, "message" => "User not found"], 404);
}
$target = mysqli_fetch_assoc($result);

// scope: all employees, or only my team
$all = has_permission($user, "employee.view_all");
if (!$all && !($target["manager_id"] == $me && $id != $me)) {
  json_out(["status" => false, "message" => "You can edit only your team members"], 403);
}
if ($id != $me && role_is_admin($conn, $target["role_id"])) {
  json_out(["status" => false, "message" => "An admin account cannot be edited by another user"], 403);
}

$errors      = [];
$name        = test_input($_POST["name"] ?? "");
$email       = test_input($_POST["email"] ?? "");
$phone       = test_input($_POST["phone"] ?? "");
$department  = trim($_POST["department"] ?? "");
$designation = trim($_POST["designation"] ?? "");

if ($name == "") {
  $errors["name"] = "Name is required";
} elseif (!preg_match('/^[a-zA-Z0-9_ ]{2,50}$/', $name)) {
  $errors["name"] = "Name can have only letters, numbers, spaces and underscores (2 to 50)";
}

if ($email == "") {
  $errors["email"] = "Email is required";
} elseif (!email_validation($email) || strlen($email) > 50) {
  $errors["email"] = "Invalid email format";
}

if ($phone == "") {
  $errors["phone"] = "Mobile Number is empty";
} elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
  $errors["phone"] = "Only 10 digit Number";
}

if (!preg_match('/^[a-zA-Z0-9 _.-]{0,50}$/', $department)) {
  $errors["department"] = "Department has invalid characters";
}
if (!preg_match('/^[a-zA-Z0-9 _.-]{0,50}$/', $designation)) {
  $errors["designation"] = "Designation has invalid characters";
}

$nameSafe  = mysqli_real_escape_string($conn, $name);
$emailSafe = mysqli_real_escape_string($conn, $email);
$phoneSafe = mysqli_real_escape_string($conn, $phone);
$deptSafe  = mysqli_real_escape_string($conn, $department);
$desigSafe = mysqli_real_escape_string($conn, $designation);

$set = [
  "name='$nameSafe'",
  "email='$emailSafe'",
  "phone='$phoneSafe'",
  "department='$deptSafe'",
  "designation='$desigSafe'"
];

$revokeTokens = false;   // set to true when the app logins of this user must end

// status (optional)
$status = $_POST["status"] ?? "";
if ($status != "") {
  if (!in_array($status, ["active", "inactive"], true)) {
    $errors["status"] = "Status must be active or inactive";
  } elseif ($id == $me && $status != "active") {
    $errors["status"] = "You cannot deactivate your own account";
  } else {
    $set[] = "status='$status'";
    if ($status == "inactive") {
      $revokeTokens = true;
    }
  }
}

// role and manager (optional, only with employee.set_role)
if (has_permission($user, "employee.set_role")) {
  $roleInput = $_POST["role_id"] ?? "";
  if ($roleInput !== "" && (int) $roleInput != (int) $target["role_id"]) {
    $role_id = (int) $roleInput;
    if ($id == $me) {
      $errors["role_id"] = "You cannot change your own role";
    } elseif (!role_exists($conn, $role_id)) {
      $errors["role_id"] = "Role not found";
    } elseif (role_is_admin($conn, $role_id)) {
      $errors["role_id"] = "This role cannot be given from here";
    } else {
      $set[] = "role_id=$role_id";
    }
  }

  if (isset($_POST["manager_id"])) {      // empty or 0 = remove the manager
    $manager_id = (int) $_POST["manager_id"];
    if ($manager_id == $id) {
      $errors["manager_id"] = "A user cannot be his own manager";
    } elseif ($manager_id > 0 && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM loginregister WHERE id=$manager_id")) == 0) {
      $errors["manager_id"] = "Manager not found";
    } else {
      $set[] = "manager_id=" . ($manager_id > 0 ? $manager_id : "NULL");
    }
  }
}

// new password (optional)
$pass  = $_POST["password"] ?? "";
$pass2 = $_POST["confirmpwd"] ?? "";
if ($pass != "") {
  if (strlen($pass) < 8) {
    $errors["password"] = "Minimum pwd length is 8";
  } elseif (strlen($pass) > 20) {
    $errors["password"] = "Maximum pwd length is 20";
  } elseif (!preg_match("#[0-9]+#", $pass)) {
    $errors["password"] = "Password must include at least one number!";
  } elseif (!preg_match("#[a-zA-Z]+#", $pass)) {
    $errors["password"] = "Password must include at least one letter!";
  } elseif ($pass2 != $pass) {
    $errors["confirmpwd"] = "Oops! Password did not match! Try again...";
  } else {
    $hash  = mysqli_real_escape_string($conn, password_hash($pass, PASSWORD_DEFAULT));
    $hash2 = mysqli_real_escape_string($conn, password_hash($pass2, PASSWORD_DEFAULT));
    $set[] = "password='$hash'";
    $set[] = "confirmpwd='$hash2'";
    $revokeTokens = true;
  }
}

if (!empty($errors)) {
  json_out(["status" => false, "message" => "Please fix the errors", "errors" => $errors], 422);
}

try {
  mysqli_query($conn, "UPDATE loginregister SET " . implode(", ", $set) . " WHERE id=$id");
} catch (mysqli_sql_exception $e) {
  if ($e->getCode() == 1062) {
    if (strpos($e->getMessage(), "phone") !== false) {
      json_out(["status" => false, "message" => "This mobile number is already registered", "errors" => ["phone" => "Mobile number already exists"]], 409);
    }
    json_out(["status" => false, "message" => "This email is already registered", "errors" => ["email" => "Email already exists"]], 409);
  }
  throw $e;
}

if ($revokeTokens) {
  mysqli_query($conn, "UPDATE refresh_tokens SET revoked=1 WHERE user_id=$id");
}

log_activity($conn, $me, "employee_update", "user", $id, "Updated $name");
json_out(["status" => true, "message" => "Employee updated successfully"]);
?>
