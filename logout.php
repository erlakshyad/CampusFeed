<?php

// Load the application configuration.
require_once __DIR__ . '/config/app.php';

// Load helper functions such as redirect().
require_once __DIR__ . '/includes/functions.php';

// Load the session and authentication functions.
require_once __DIR__ . '/includes/auth.php';

// Remove all information stored in the current session.
$_SESSION = [];

// If the session uses a cookie, remove that cookie from the browser.
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'] ?? '',
        $params['secure'] ?? false,
        $params['httponly'] ?? true
    );
}

// Completely destroy the server-side session.
session_destroy();

// Send the user back to the login page.
redirect(BASE_URL . '/login.php');
