<?php /* Logout - Care Group */
require_once __DIR__ . '/auth.php';
logout_user();
header('Location: /php/E-Project/assets/login.php');
exit;
