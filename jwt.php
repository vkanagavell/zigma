<?php
// jwt.php : JWT using the firebase/php-jwt library (HS256).
//   access token  = short life (15 minutes). The app sends it in every request:  Authorization: Bearer <token>
//   refresh token = long life (7 days). Random text, only its hash is stored in the database.
//
// Install once, in the folder that holds this file:   composer require firebase/php-jwt

require_once __DIR__ . '/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Make your own secret with:  php -r "echo bin2hex(random_bytes(32));"
// Best: keep it in an environment variable named JWT_SECRET. Never share it or commit it to GitHub.
//define('JWT_SECRET', getenv('JWT_SECRET') ?: '7c4294e6f6f7a9a14deb9cd43046ea22d098f61e660f9b2be836321811f116e3');
$secretFile = __DIR__ . '/jwt_secret.php';
if (!getenv('JWT_SECRET') && !file_exists($secretFile)) {
  file_put_contents($secretFile, "<?php return '" . bin2hex(random_bytes(32)) . "';", LOCK_EX);
}
define('JWT_SECRET', getenv('JWT_SECRET') ?: (require $secretFile));
define('JWT_ISSUER', 'zigma');
define('ACCESS_TOKEN_TTL', 900);        // 15 minutes
define('REFRESH_TOKEN_TTL', 604800);    // 7 days

JWT::$leeway = 30;   // allows 30 seconds of clock difference between phone and server

function jwt_encode($payload) {
  return JWT::encode($payload, JWT_SECRET, 'HS256');
}

// gives the payload (as an array) when the token is real and not expired, otherwise false
function jwt_decode($token) {
  try {
    // the library checks the signature, the algorithm and exp
    $payload = (array) JWT::decode($token, new Key(JWT_SECRET, 'HS256'));
  } catch (Throwable $e) {
    return false;
  }

  if (($payload["iss"] ?? "") !== JWT_ISSUER) {
    return false;
  }

  return $payload;
}

function create_access_token($user_id) {
  $now = time();
  return jwt_encode([
    "iss" => JWT_ISSUER,
    "sub" => (int) $user_id,
    "typ" => "access",
    "iat" => $now,
    "exp" => $now + ACCESS_TOKEN_TTL
  ]);
}

// random text for the app. Only its hash is saved in the database
function create_refresh_token($conn, $user_id) {
  $user_id = (int) $user_id;
  $plain   = bin2hex(random_bytes(32));
  $hash    = hash('sha256', $plain);
  $expires = date('Y-m-d H:i:s', time() + REFRESH_TOKEN_TTL);

  mysqli_query($conn, "INSERT INTO refresh_tokens (user_id, token_hash, expires_at) VALUES ($user_id, '$hash', '$expires')");
  mysqli_query($conn, "DELETE FROM refresh_tokens WHERE expires_at < '" . date('Y-m-d H:i:s') . "'");

  return $plain;
}

function issue_tokens($conn, $user_id) {
  return [
    "access_token"  => create_access_token($user_id),
    "refresh_token" => create_refresh_token($conn, $user_id),
    "token_type"    => "Bearer",
    "expires_in"    => ACCESS_TOKEN_TTL
  ];
}
?>