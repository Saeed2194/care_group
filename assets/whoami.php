<?php
// whoami.php - returns current user session info as JSON
// Visible to all; safe to expose only id/email/role/name. No sensitive data.
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');
// Prevent caching
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$user = current_user();
if ($user) {
  echo json_encode([
    'authenticated' => true,
    'user' => [
      'id' => (int)$user['id'],
      'email' => (string)$user['email'],
      'role' => (string)$user['role'],
      'name' => isset($user['name']) && $user['name'] !== '' ? (string)$user['name'] : null,
    ],
  ], JSON_UNESCAPED_UNICODE);
} else {
  echo json_encode(['authenticated' => false]);
}
