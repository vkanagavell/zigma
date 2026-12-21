<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Local/setup helper. For live DB, set env vars or edit the fallbacks below.
$host   = getenv('DB_HOST') ?: 'localhost';
$port   = (int) (getenv('DB_PORT') ?: 3306);
$user   = getenv('DB_USER') ?: 'root';
$pass   = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbName = getenv('DB_NAME') ?: 'zigma';

try {
  $conn = mysqli_connect($host, $user, $pass, '', $port);
  echo 'Connection Connected successfully<br/>';

  mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  echo "Database $dbName created successfully.";

  mysqli_close($conn);
} catch (mysqli_sql_exception $e) {
  echo 'Error: ' . $e->getMessage();
}
?>
