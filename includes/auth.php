<?php

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function currentUser()
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn()
{
    return currentUser() !== null;
}

function requireLogin()
{
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/login.php');
    }
}

function requireRole($roles)
{
    requireLogin();

    $roles = (array) $roles;

    if (!in_array(currentUser()['role'], $roles, true)) {
        http_response_code(403);
        die('Access denied.');
    }
}

function dashboardUrlForRole($role)
{
    switch ($role) {
        case 'admin':
            return '/admin/dashboard.php';

        case 'student':
            return '/student/dashboard.php';

        case 'alumni':
            return '/alumni/dashboard.php';

        case 'faculty':
            return '/faculty/dashboard.php';

        case 'non_teaching_staff':
            return '/staff/dashboard.php';

        case 'iqac':
            return '/iqac/dashboard.php';

        default:
            return '/login.php';
    }
}

function redirectIfLoggedIn()
{
    if (isLoggedIn()) {
        redirect(
            BASE_URL . dashboardUrlForRole(currentUser()['role'])
        );
    }
}
