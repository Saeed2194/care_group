<?php
/* auth.php - Session and auth helpers for Care Group */
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

function current_user(): ?array {
  if (!empty($_SESSION['user'])) {
    return $_SESSION['user'];
  }
  return null;
}

function login_user(array $user): void {
  // Keep only safe fields in session
  $_SESSION['user'] = [
    'id' => (int)$user['id'],
    'email' => (string)$user['email'],
    'role' => (string)$user['role'],
    'name' => isset($user['name']) ? (string)$user['name'] : null,
  ];
}

function logout_user(): void {
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
      $params['path'], $params['domain'], $params['secure'], $params['httponly']
    );
  }
  session_destroy();
}

function require_login(): void {
  if (!current_user()) {
    header('Location: /php/E-Project/assets/login.php');
    exit;
  }
}

function require_role(string $role): void {
  require_login();
  $user = current_user();
  if (!$user || $user['role'] !== $role) {
    http_response_code(403);
    echo '<!doctype html><html><head><meta charset="utf-8"><title>Forbidden</title></head><body>';
    echo '<div style="max-width:720px;margin:2rem auto;font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;">';
    echo '<h1>403 - Forbidden</h1><p>You do not have permission to access this page.</p>';
    echo '<p><a href="/php/E-Project/assets/logout.php">Logout</a></p>';
    echo '</div></body></html>';
    exit;
  }
}

function role_redirect(string $role): void {
  switch ($role) {
    case 'admin':
      header('Location: /php/E-Project/assets/admin/admin.php');
      break;
    case 'doctor':
      header('Location: /php/E-Project/assets/doctor/doctor.php');
      break;
    default:
      header('Location: /php/E-Project/assets/patient/patient.php');
  }
  exit;
}

?>
