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
require_permission($user, "employee.create");
$me = (int) $user["id"];

$errors      = [];
$name        = test_input($_POST["name"] ?? "");
$email       = test_input($_POST["email"] ?? "");
$phone       = test_input($_POST["phone"] ?? "");
$department  = trim($_POST["department"] ?? "");
$designation = trim($_POST["designation"] ?? "");
$pass        = $_POST["password"] ?? "";
$pass2       = $_POST["confirmpwd"] ?? "";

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

if ($pass == "") {
  $errors["password"] = "Password is required";
} elseif (strlen($pass) < 8) {
  $errors["password"] = "Minimum pwd length is 8";
} elseif (strlen($pass) > 20) {
  $errors["password"] = "Maximum pwd length is 20";
} elseif (!preg_match("#[0-9]+#", $pass)) {
  $errors["password"] = "Password must include at least one number!";
} elseif (!preg_match("#[a-zA-Z]+#", $pass)) {
  $errors["password"] = "Password must include at least one letter!";
}

if ($pass2 == "") {
  $errors["confirmpwd"] = "Confirm password is empty";
} elseif ($pass2 != $pass) {
  $errors["confirmpwd"] = "Oops! Password did not match! Try again...";
}

// role and manager: only a user with employee.set_role can choose them
// everyone else creates an Employee (role 3) under himself
$role_id    = 3;
$manager_id = $me;
if (has_permission($user, "employee.set_role")) {
  $role_id    = (int) ($_POST["role_id"] ?? 3);
  $manager_id = (int) ($_POST["manager_id"] ?? 0);   // 0 = no manager
}

if (!role_exists($conn, $role_id)) {
  $errors["role_id"] = "Role not found";
} elseif (role_is_admin($conn, $role_id)) {
  $errors["role_id"] = "This role cannot be given from here";
}

if ($manager_id > 0) {
  $r = mysqli_query($conn, "SELECT id FROM loginregister WHERE id=$manager_id");
  if (mysqli_num_rows($r) == 0) {
    $errors["manager_id"] = "Manager not found";
  }
}

if (!empty($errors)) {
  json_out(["status" => false, "message" => "Please fix the errors", "errors" => $errors], 422);
}

$nameSafe  = mysqli_real_escape_string($conn, $name);
$emailSafe = mysqli_real_escape_string($conn, $email);
$phoneSafe = mysqli_real_escape_string($conn, $phone);
$deptSafe  = mysqli_real_escape_string($conn, $department);
$desigSafe = mysqli_real_escape_string($conn, $designation);
$hash      = mysqli_real_escape_string($conn, password_hash($pass, PASSWORD_DEFAULT));
$hash2     = mysqli_real_escape_string($conn, password_hash($pass2, PASSWORD_DEFAULT));
$mgrSql    = $manager_id > 0 ? $manager_id : "NULL";

try {
  $sql = "INSERT INTO loginregister (role_id, manager_id, name, email, phone, department, designation, password, confirmpwd)
          VALUES ($role_id, $mgrSql, '$nameSafe', '$emailSafe', '$phoneSafe', '$deptSafe', '$desigSafe', '$hash', '$hash2')";
  mysqli_query($conn, $sql);
  $newId = (int) mysqli_insert_id($conn);
} catch (mysqli_sql_exception $e) {
  if ($e->getCode() == 1062) {
    if (strpos($e->getMessage(), "phone") !== false) {
      json_out(["status" => false, "message" => "This mobile number is already registered", "errors" => ["phone" => "Mobile number already exists"]], 409);
    }
    json_out(["status" => false, "message" => "This email is already registered", "errors" => ["email" => "Email already exists"]], 409);
  }
  throw $e;
}

log_activity($conn, $me, "employee_create", "user", $newId, "Created $name");
json_out(["status" => true, "message" => "Employee created successfully", "id" => $newId], 201);
?>
