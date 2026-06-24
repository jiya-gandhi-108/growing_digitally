<?php
// logout.php
require_once __DIR__ . '/includes/auth.php';
logout_user();
setcookie('remember_me', '', time() - 3600, '/');
header('Location: ' . SITE_URL . '/index.php');
exit;
