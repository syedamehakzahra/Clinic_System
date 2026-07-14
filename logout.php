<?php
// FIX: Full secure session teardown
session_start();

// 1. Clear all session variables
session_unset();

// 2. Destroy the session data on the server
session_destroy();

// 3. FIX: Expire the session cookie in the browser
//    Without this, the browser may reuse the old session ID
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

header("Location: /clinic_system/login.php");
exit();
?>