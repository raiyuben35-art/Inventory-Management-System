
<?php

// 1. Start Authentication and Session
require_once __DIR__ . '/includes/auth.php';

// 2. Clear All Session Variables
$_SESSION = [];

// 3. Remove Session Cookie
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 4. Destroy the Session
session_destroy();

// 5. Redirect to Login Page
header('Location: login.php');
exit;

?>
