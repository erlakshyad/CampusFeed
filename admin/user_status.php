<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

/*
|--------------------------------------------------------------------------
| Validate user ID
|--------------------------------------------------------------------------
*/

$userId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$userId || $userId < 1) {
    setFlash('error', 'Invalid user ID.');
    redirect(BASE_URL . '/admin/users.php');
}

/*
|--------------------------------------------------------------------------
| Load user
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        u.user_id,
        u.email,
        u.role,
        u.status
    FROM users u
    WHERE u.user_id = ?
    LIMIT 1
");

$stmt->execute([$userId]);

$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'User not found.');
    redirect(BASE_URL . '/admin/users.php');
}

/*
|--------------------------------------------------------------------------
| Prevent Root Admin from deactivating their own account
|--------------------------------------------------------------------------
*/

$currentUserId = (int) currentUser()['user_id'];

if ($userId === $currentUserId) {
    setFlash('error', 'You cannot change the status of your own account.');
    redirect(BASE_URL . '/admin/users.php');
}

/*
|--------------------------------------------------------------------------
| Determine new status
|--------------------------------------------------------------------------
*/

$newStatus = $user['status'] === 'active'
    ? 'inactive'
    : 'active';

/*
|--------------------------------------------------------------------------
| Update status
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    UPDATE users
    SET status = ?
    WHERE user_id = ?
");

$stmt->execute([
    $newStatus,
    $userId
]);

/*
|--------------------------------------------------------------------------
| Success message
|--------------------------------------------------------------------------
*/

$statusLabel = ucfirst($newStatus);

setFlash(
    'success',
    'User "' . $user['email'] . '" has been set to ' . $statusLabel . '.'
);

redirect(BASE_URL . '/admin/users.php');
