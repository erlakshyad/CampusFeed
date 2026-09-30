<?php

// Load the application configuration.
require_once __DIR__ . '/config/app.php';

// Load helper functions.
require_once __DIR__ . '/includes/functions.php';

// Load session and authentication functions.
require_once __DIR__ . '/includes/auth.php';

// If the user is already logged in, send them to their dashboard.
if (isLoggedIn()) {
    redirect(
        BASE_URL . dashboardUrlForRole(currentUser()['role'])
    );
}

// Otherwise, send the user to the login page.
redirect(BASE_URL . '/login.php');
