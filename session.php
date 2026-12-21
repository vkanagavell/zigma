<?php
// session.php : one place for the session settings. It prints nothing.

define('SESSION_TIMEOUT', 600);   // seconds without any activity before the user is signed out (600 = 10 minutes)

// the token sent by the mobile app:   Authorization: Bearer <token>
function get_bearer_token() {
  $header = '';

  if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $header = $_SERVER['HTTP_AUTHORIZATION'];
  } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
    $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
  } elseif (function_exists('getallheaders')) {
    foreach (getallheaders() as $key => $value) {
      if (strtolower($key) === 'authorization') {
        $header = $value;
      }
    }
  }

  if (preg_match('/^Bearer\s+(\S+)$/i', trim($header), $m)) {
    return $m[1];
  }
  return null;
}

// the mobile app uses tokens, not the session cookie. It sends a Bearer header, or client=app on login
function is_app_request() {
  return defined('NO_SESSION') || get_bearer_token() !== null || (($_POST['client'] ?? '') === 'app');
}

if (!is_app_request() && session_status() === PHP_SESSION_NONE) {
  ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
  session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
  session_start();
}

// true when the logged in user was idle for too long. The session is cleared then.
function session_is_expired() {
  if (!isset($_SESSION['user_id'])) {
    return false;
  }

  $last = (int) ($_SESSION['last_activity'] ?? 0);
  if ($last > 0 && (time() - $last) > SESSION_TIMEOUT) {
    $_SESSION = [];
    session_destroy();
    return true;
  }

  $_SESSION['last_activity'] = time();
  return false;
}

// js and css url with the file time, so the browser never keeps an old copy
function asset($path) {
  $file = __DIR__ . '/' . $path;
  return $path . '?v=' . (file_exists($file) ? filemtime($file) : time());
}
?>
