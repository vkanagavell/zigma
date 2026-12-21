<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Database credentials.
// For live/production, set DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME as environment variables
// (recommended), or replace the fallback values below with your live database details.
$host   = getenv('DB_HOST') ?: 'localhost';
$port   = (int) (getenv('DB_PORT') ?: 3306);
$user   = getenv('DB_USER') ?: 'root';
$pass   = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbName = getenv('DB_NAME') ?: 'zigma';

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
