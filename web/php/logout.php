<?php
// php/logout.php
session_start();

// 1. Unset all session variables
$_SESSION = array();

// 2. Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Destroy the session
session_destroy();

// 4. Redirect to registration.html
// Note: Since this file is in 'php/', we go up one level '../' to find 'registration.html'
header("Location: ../registration.html");
exit;
?>