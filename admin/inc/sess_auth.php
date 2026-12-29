<?php
if (session_status() === PHP_SESSION_NONE) {
    start_secure_session();
}

$scriptName = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
$isPublicAuthPage = in_array($scriptName, array('login.php', 'register.php'), true);

if (!is_logged_in() && !$isPublicAuthPage) {
    redirect('admin/login.php');
}
if (is_logged_in() && $isPublicAuthPage) {
    redirect('admin/');
}
