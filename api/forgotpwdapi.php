<?php
header('Content-Type: application/json');
require('../connection.php');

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

if ($_SERVER["REQUEST_METHOD"] != "POST") {
  echo json_encode(["status" => false, "message" => "Only POST allowed"]);
  exit;
}

$errors  = [];
$loginId = test_input($_POST["login_id"] ?? "");
$pass    = $_POST["password"] ?? "";
$pass2   = $_POST["confirm_password"] ?? "";
$field   = "";

if ($loginId == "") {
  $errors["login_id"] = "Email or mobile number is required";
} elseif (ctype_digit($loginId)) {
  if (preg_match('/^[0-9]{10}$/', $loginId)) {
    $field = "phone";
  } else {
    $errors["login_id"] = "Mobile number must be 10 digits";
  }
} elseif (email_validation($loginId)) {
  $field = "email";
} else {
  $errors["login_id"] = "Enter a valid email or 10 digit mobile number";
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
  $errors["confirm_password"] = "Confirm password is empty";
} elseif ($pass2 != $pass) {
  $errors["confirm_password"] = "Oops! Password did not match! Try again...";
}

if (!empty($errors)) {
  echo json_encode(["status" => false, "message" => "Please fix the errors", "errors" => $errors]);
  exit;
}

try {
  $loginIdSafe = mysqli_real_escape_string($conn, $loginId);

  // 1. find the user and get the current password hash
  // $field is set by our own code above (phone or email), never by the user
  $sql = "SELECT id, password FROM loginregister WHERE $field='$loginIdSafe'";
  $result = mysqli_query($conn, $sql);

  if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
  } else {
    echo json_encode(["status" => false, "message" => "Account not found", "errors" => ["login_id" => "Account not found"]]);
    exit;
  }

  // 2. new password must not be the same as the old password
  if (password_verify($pass, $user["password"])) {
    echo json_encode(["status" => false, "message" => "Password already exists, enter a new password", "errors" => ["password" => "Password already exists, enter a new password"]]);
    exit;
  }

  // 3. save the new password
  $hash  = mysqli_real_escape_string($conn, password_hash($pass, PASSWORD_DEFAULT));
  $hash2 = mysqli_real_escape_string($conn, password_hash($pass2, PASSWORD_DEFAULT));
  $id    = (int) $user["id"];

  $sql = "UPDATE loginregister SET password='$hash', confirmpwd='$hash2' WHERE id=$id";

  if (mysqli_query($conn, $sql)) {
    mysqli_query($conn, "UPDATE refresh_tokens SET revoked=1 WHERE user_id=$id");   // app logins end
    echo json_encode(["status" => true, "message" => "Password changed successfully"]);
  } else {
    echo json_encode(["status" => false, "message" => "Error updating record: " . mysqli_error($conn)]);
  }
} catch (mysqli_sql_exception $e) {
  echo json_encode(["status" => false, "message" => "Server error"]);
}
mysqli_close($conn);
?>
