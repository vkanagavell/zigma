<?php
// jwt.php : JSON Web Token (HS256) for the mobile app. No library needed.
//   access token  = short life (15 minutes). The app sends it in every request:  Authorization: Bearer <token>
//   refresh token = long life (7 days). Stored hashed in the database, so it can be revoked.

define('JWT_SECRET', '738dc6946088cf78d2a509f47fe258dc335d85e7e333dc02142cccf9c2f1d261');   // CHANGE THIS to your own long random text and never share it
define('JWT_ISSUER', 'zigma');
define('ACCESS_TOKEN_TTL', 900);        // 15 minutes
define('REFRESH_TOKEN_TTL', 604800);    // 7 days

function base64url_encode($data) {
  return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode($data) {
  return base64_decode(strtr($data, '-_', '+/'));
}

function jwt_encode($payload) {
  $header = base64url_encode(json_encode(["alg" => "HS256", "typ" => "JWT"]));
  $body   = base64url_encode(json_encode($payload));
  $sig    = base64url_encode(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));

  return "$header.$body.$sig";
}

// gives the payload when the token is real and not expired, otherwise false
function jwt_decode($token) {
  $parts = explode('.', $token);
  if (count($parts) !== 3) {
    return false;
  }
  list($h, $b, $s) = $parts;

  $header = json_decode(base64url_decode($h), true);
  if (!is_array($header) || ($header["alg"] ?? "") !== "HS256" || ($header["typ"] ?? "") !== "JWT") {
    return false;    // only HS256 is accepted ("none" and other types are refused)
  }

  $expected = base64url_encode(hash_hmac('sha256', "$h.$b", JWT_SECRET, true));
  if (!hash_equals($expected, $s)) {
    return false;    // the token was changed
  }

  $payload = json_decode(base64url_decode($b), true);
  if (!is_array($payload) || ($payload["iss"] ?? "") !== JWT_ISSUER) {
    return false;
  }
  if (!isset($payload["exp"]) || $payload["exp"] < time()) {
    return false;    // expired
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

  // remove tokens that are already expired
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
