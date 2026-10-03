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

    $roles = array_map('strtolower', (array) $roles);
    $userRole = strtolower(currentUser()['role'] ?? '');

    if (!in_array($userRole, $roles, true)) {
        http_response_code(403);
        die('Access denied.');
    }
}

function dashboardUrlForRole($role)
{
    switch (strtolower(trim((string)$role))) {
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
            return '/logout.php'; // Never redirect back to /login.php if unknown!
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
