<?php
// auth.php : login check + permission check + activity log
// Every protected API starts with:
//    $user = current_user($conn);
//    require_permission($user, 'some.code');

date_default_timezone_set('Asia/Kolkata');

require_once(__DIR__ . '/session.php');
require_once(__DIR__ . '/jwt.php');
header('Content-Type: application/json');

function json_out($data, $code = 200) {
  http_response_code($code);
  echo json_encode($data);
  exit;
}

// any error that is not handled in a file ends here
set_exception_handler(function ($e) {
  error_log($e->getMessage());
  json_out(["status" => false, "message" => "Server error"], 500);
});

function require_method($method) {
  if ($_SERVER["REQUEST_METHOD"] != $method) {
    json_out(["status" => false, "message" => "Only $method allowed"], 405);
  }
}

// permission codes of a role, read from the database (nothing is hardcoded)
function get_permissions($conn, $role_id) {
  $role_id = (int) $role_id;
  $sql = "SELECT p.code FROM role_permissions rp
          JOIN permissions p ON p.id = rp.permission_id
          WHERE rp.role_id=$role_id";
  $result = mysqli_query($conn, $sql);

  $list = [];
  while ($row = mysqli_fetch_assoc($result)) {
    $list[] = $row["code"];
  }
  return $list;
}

// who is calling?  The mobile app sends a token (Authorization: Bearer ...). The website uses the session cookie.
function current_user($conn) {
  $token = get_bearer_token();

  if ($token !== null) {
    $payload = jwt_decode($token);
    if (!$payload || ($payload["typ"] ?? "") !== "access") {
      json_out(["status" => false, "message" => "Invalid or expired token"], 401);
    }
    $id = (int) $payload["sub"];
  } else {
    if (session_is_expired()) {
      json_out(["status" => false, "message" => "Session expired. Please login again"], 401);
    }
    $id = (int) ($_SESSION["user_id"] ?? 0);
  }

  if ($id <= 0) {
    json_out(["status" => false, "message" => "Please login"], 401);
  }

  $result = mysqli_query($conn, "SELECT id, role_id, manager_id, name, status FROM loginregister WHERE id=$id");
  if (mysqli_num_rows($result) == 0) {
    json_out(["status" => false, "message" => "Please login"], 401);
  }

  $user = mysqli_fetch_assoc($result);
  if ($user["status"] != "active") {
    json_out(["status" => false, "message" => "Account is inactive"], 403);
  }

  $user["permissions"] = get_permissions($conn, $user["role_id"]);
  return $user;
}

function has_permission($user, $code) {
  return in_array($code, $user["permissions"], true);
}

function require_permission($user, $code) {
  if (!has_permission($user, $code)) {
    json_out(["status" => false, "message" => "You do not have permission: $code"], 403);
  }
}

// 'all' | 'team' | 'own' | null  (null = no access to this module)
function list_scope($user, $module) {
  if (has_permission($user, "$module.view_all"))  return "all";
  if (has_permission($user, "$module.view_team")) return "team";
  if (has_permission($user, "$module.view_own"))  return "own";
  return null;
}

// SQL condition for a scope. $column is written by our code, never by the user
function scope_sql($scope, $me, $column) {
  $me = (int) $me;
  if ($scope == "all")  return "1=1";
  if ($scope == "team") return "($column=$me OR $column IN (SELECT id FROM loginregister WHERE manager_id=$me))";
  return "$column=$me";
}

function is_team_member($conn, $manager_id, $user_id) {
  $manager_id = (int) $manager_id;
  $user_id    = (int) $user_id;
  $result = mysqli_query($conn, "SELECT id FROM loginregister WHERE id=$user_id AND manager_id=$manager_id");
  return mysqli_num_rows($result) > 0;
}

// a role is an "admin role" when it can manage roles
function role_is_admin($conn, $role_id) {
  $role_id = (int) $role_id;
  $sql = "SELECT rp.role_id FROM role_permissions rp
          JOIN permissions p ON p.id = rp.permission_id
          WHERE rp.role_id=$role_id AND p.code='role.manage'";
  return mysqli_num_rows(mysqli_query($conn, $sql)) > 0;
}

function role_exists($conn, $role_id) {
  $role_id = (int) $role_id;
  return mysqli_num_rows(mysqli_query($conn, "SELECT id FROM roles WHERE id=$role_id")) > 0;
}

function valid_date($d) {
  $dt = DateTime::createFromFormat('Y-m-d', $d);
  return $dt && $dt->format('Y-m-d') === $d;
}

function log_activity($conn, $user_id, $action, $entity = "", $entity_id = 0, $details = "") {
  $uid     = (int) $user_id > 0 ? (int) $user_id : "NULL";
  $eid     = (int) $entity_id > 0 ? (int) $entity_id : "NULL";
  $action  = mysqli_real_escape_string($conn, $action);
  $entity  = mysqli_real_escape_string($conn, $entity);
  $details = mysqli_real_escape_string($conn, substr($details, 0, 250));

  mysqli_query($conn, "INSERT INTO activity_logs (user_id, action, entity, entity_id, details)
                       VALUES ($uid, '$action', '$entity', $eid, '$details')");
}
?>
