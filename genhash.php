<?php
$pass = 'Admin@123';
echo password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
?>