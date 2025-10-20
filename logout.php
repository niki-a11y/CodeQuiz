<?php
// logout.php

// 1. Include the config file to get the BASE_URL.
require_once 'includes/config.php';

// 2. Start the session so we can access it.
session_start();

// 3. Unset all of the session variables.
$_SESSION = array();

// 4. Destroy the session.
session_destroy();

// 5. Redirect to the login page.
header("Location: " . BASE_URL . "index.php");
exit(); // It's a good practice to call exit() after a redirect.
?>