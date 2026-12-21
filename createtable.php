<?php
require('connection.php');

// order matters: a table must come after the tables it points to
$files = [
  'roles.sql',
  'permissions.sql',
  'role_permissions.sql',
  'loginregister.sql',
  'refresh_tokens.sql',
  'tasks.sql',
  'leave_requests.sql',
  'activity_logs.sql',
  'seed_data.sql'
];

foreach ($files as $file) {
  $sql = file_get_contents('sql/' . $file);

  try {
    mysqli_multi_query($conn, $sql);
    do {
      if ($result = mysqli_store_result($conn)) {
        mysqli_free_result($result);
      }
    } while (mysqli_more_results($conn) && mysqli_next_result($conn));

    echo "$file done<br/>";
  } catch (mysqli_sql_exception $e) {
    echo "Error in $file: " . $e->getMessage() . "<br/>";
  }
}
mysqli_close($conn);
?>
