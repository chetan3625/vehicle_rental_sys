<?php
// logout.php - Destroy session and redirect to login page
session_start();

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: index.html");
exit();
?>
