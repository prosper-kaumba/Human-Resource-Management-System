<?php
// Start session
session_start();

// Destroy all session variables
$_SESSION = [];

// Destroy the session itself
session_destroy();

// Redirect to login page with success message
header("Location: login.php?logout=1");
exit();
?>