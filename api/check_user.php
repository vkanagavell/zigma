<?php
header('Content-Type: application/json');
require('../connection.php');

function email_validation($email) {
    $pattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';

    return preg_match($pattern, $email) === 1;
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
  echo json_encode(["status" => false, "message" => "Only POST allowed"]);
  exit;
}

$loginId = trim($_POST["login_id"] ?? "");
$field   = "";

if (preg_match('/^[0-9]{10}$/', $loginId)) {
  $field = "phone";
} elseif (email_validation($loginId)) {
  $field = "email";
} else {
  echo json_encode(["status" => true, "exists" => false]);
  exit;
}

try {
  $loginIdSafe = mysqli_real_escape_string($conn, $loginId);

  // $field is set by our own code above (phone or email), never by the user
  $result = mysqli_query($conn, "SELECT id FROM loginregister WHERE $field='$loginIdSafe'");

  echo json_encode(["status" => true, "exists" => mysqli_num_rows($result) > 0]);
} catch (mysqli_sql_exception $e) {
  echo json_encode(["status" => false, "message" => "Server error"]);
}
mysqli_close($conn);
?>
