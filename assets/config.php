<?php
/* Database configuration for Care Group (mysqli)
   Adjust these constants to match your XAMPP MySQL setup.
*/

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default for XAMPP is empty password
define('DB_NAME', 'mediguide');

/**
 * Returns a connected mysqli instance pointing to DB_NAME.
 * No auto-migrations here: import assets/schema.sql manually.
 */
function db() : mysqli {
  $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS);
  if ($mysqli->connect_errno) {
    http_response_code(500);
    die('Database connection failed: ' . htmlspecialchars($mysqli->connect_error));
  }

  if (!$mysqli->select_db(DB_NAME)) {
    http_response_code(500);
    die('Database "' . htmlspecialchars(DB_NAME) . '" not found. Please import assets/schema.sql via phpMyAdmin and try again.');
  }

  return $mysqli;
}
