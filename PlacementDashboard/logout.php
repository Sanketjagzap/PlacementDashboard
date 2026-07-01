<?php
require_once 'auth.php';

// Logout user
$auth->logout();

// Redirect to login page
header('Location: index.php');
exit();
?>