<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host   = 'localhost';
$port   = 3306;
$user   = 'root';
$pass   = '';
$dbName = 'zigma';

try {
  $conn = mysqli_init();
  mysqli_options($conn, MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);   // numbers come back as numbers in JSON
  mysqli_real_connect($conn, $host, $user, $pass, $dbName, $port);
  mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
  header('Content-Type: application/json');
  http_response_code(500);
  die(json_encode(["status" => false, "message" => "Database connection failed"]));
}
?>
