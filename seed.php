<?php
// Run once: creates the first Super Admin and two demo users. Delete this file afterwards.
$remote   = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocal  = in_array($remote, ['127.0.0.1', '::1'], true) || php_sapi_name() === 'cli';
$allowKey = 'zigma-seed-once'; // temporary key for live hosting; delete this file after running
if (!$isLocal && (($_GET['key'] ?? '') !== $allowKey)) {
  die('Blocked for safety. On live server run once as: seed.php?key=zigma-seed-once then DELETE this file. (Or import database.sql via phpMyAdmin instead.)');
}
require('connection.php');

function add_user($conn, $role_id, $manager_id, $name, $email, $phone, $pass, $department, $designation) {
  $emailSafe = mysqli_real_escape_string($conn, $email);
  $result = mysqli_query($conn, "SELECT id FROM loginregister WHERE email='$emailSafe'");

  if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    echo "$email already exists<br/>";
    return (int) $row['id'];
  }

  $hash       = mysqli_real_escape_string($conn, password_hash($pass, PASSWORD_DEFAULT));
  $nameSafe   = mysqli_real_escape_string($conn, $name);
  $phoneSafe  = mysqli_real_escape_string($conn, $phone);
  $deptSafe   = mysqli_real_escape_string($conn, $department);
  $desigSafe  = mysqli_real_escape_string($conn, $designation);
  $mgr        = $manager_id > 0 ? (int) $manager_id : "NULL";

  mysqli_query($conn, "INSERT INTO loginregister (role_id, manager_id, name, email, phone, department, designation, password, confirmpwd)
                       VALUES ($role_id, $mgr, '$nameSafe', '$emailSafe', '$phoneSafe', '$deptSafe', '$desigSafe', '$hash', '$hash')");
  echo "$email created (password: $pass)<br/>";
  return (int) mysqli_insert_id($conn);
}

add_user($conn, 1, 0, 'Super Admin', 'admin@gmail.com', '9999999999', 'Admin@123', 'Management', 'Super Admin');
$managerId = add_user($conn, 2, 0, 'Demo Manager', 'manager@gmail.com', '9888888888', 'Manager@123', 'Development', 'Team Lead');
add_user($conn, 3, $managerId, 'Demo Employee', 'employee@gmail.com', '9777777777', 'Employee@123', 'Development', 'Developer');

mysqli_close($conn);
?>
