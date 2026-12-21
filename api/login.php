<?php
header('Content-Type: application/json');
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

if ($_SERVER["REQUEST_METHOD"] != "POST") {
  echo json_encode(["status" => false, "message" => "Only POST allowed"]);
  exit;
}

$errors  = [];
$loginId = trim($_POST["login_id"] ?? "");
$pass    = $_POST["password"] ?? "";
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
}

if (!empty($errors)) {
  echo json_encode(["status" => false, "message" => "Please fix the errors", "errors" => $errors]);
  exit;
}

try {
  $loginIdSafe = mysqli_real_escape_string($conn, $loginId);

  // $field is set by our own code above (phone or email), never by the user
  $sql = "SELECT l.id, l.role_id, l.name, l.password, l.status, r.name AS role_name
          FROM loginregister l
          JOIN roles r ON r.id = l.role_id
          WHERE l.$field='$loginIdSafe'";
  $result = mysqli_query($conn, $sql);

  // Process the result set
  if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);

    if (password_verify($pass, $user["password"])) {

      if ($user["status"] != "active") {
        echo json_encode(["status" => false, "message" => "Your account is inactive. Contact your admin"]);
        exit;
      }

      $response = [
        "status"      => true,
        "message"     => "Login successful",
        "user"        => [
          "id"        => (int) $user["id"],
          "name"      => $user["name"],
          "role_id"   => (int) $user["role_id"],
          "role_name" => $user["role_name"]
        ],
        "permissions" => get_permissions($conn, $user["role_id"])
      ];

      if (is_app_request()) {
        // mobile app (it sends client=app): give tokens. The app keeps them in flutter_secure_storage
        $response = array_merge($response, issue_tokens($conn, $user["id"]));
      } else {
        // website: session cookie
        session_regenerate_id(true);
        $_SESSION["user_id"]       = $user["id"];
        $_SESSION["role_id"]       = $user["role_id"];
        $_SESSION["name"]          = $user["name"];
        $_SESSION["last_activity"] = time();
      }

      log_activity($conn, $user["id"], "login", "user", $user["id"], is_app_request() ? "Logged in from the app" : "Logged in");

      echo json_encode($response);
    } else {
      echo json_encode(["status" => false, "message" => "Invalid login details"]);
    }
  } else {
    echo json_encode(["status" => false, "message" => "Invalid login details"]);
  }
} catch (mysqli_sql_exception $e) {
  echo json_encode(["status" => false, "message" => "Server error"]);
}
mysqli_close($conn);
?>
