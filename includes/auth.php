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
        case 'root_admin':
            return '/admin/dashboard.php';
            
        case 'department_incharge':
            return '/department/dashboard.php';

        case 'student':
            return '/student/dashboard.php';

        case 'alumni':
            return '/alumni/dashboard.php';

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

function requireDepartmentIncharge(): array
{
    requireRole(['department_incharge', 'root_admin']);
    $user = currentUser();

    if ($user['role'] === 'department_incharge' && empty($user['department_id'])) {
        http_response_code(403);
        die('Account configuration error: No department assigned to this incharge.');
    }

    return $user;
}

function currentDepartmentId(): ?int
{
    $user = currentUser();
    return isset($user['department_id']) ? (int) $user['department_id'] : null;
}