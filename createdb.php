<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host   = 'localhost';
$port   = 3306;
$user   = 'root';
$pass   = '';
$dbName = 'zigma';

try {
  $conn = mysqli_connect($host, $user, $pass, '', $port);
  echo 'Connection Connected successfully<br/>';

  mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS $dbName CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  echo "Database $dbName created successfully.";

  mysqli_close($conn);
} catch (mysqli_sql_exception $e) {
  echo 'Error: ' . $e->getMessage();
}
?>
