<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId || $userId < 1) {
    setFlash('danger', 'Invalid user ID.');
    redirect(BASE_URL . '/admin/users.php');
}

$stmt = $pdo->prepare("
    SELECT user_id, email, role, status
    FROM users
    WHERE user_id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('danger', 'User account not found.');
    redirect(BASE_URL . '/admin/users.php');
}

$errors = [];
$password = '';
$confirmPassword = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (!is_string($password) || !is_string($confirmPassword)) {
            $errors[] = 'Invalid password input.';
        } elseif (strlen($password) < 12) {
            $errors[] = 'The new password must contain at least 12 characters.';
        } elseif (strlen($password) > 4096) {
            $errors[] = 'The password is too long.';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'The password confirmation does not match.';
        }

        if (!$errors) {
            try {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $updateStmt = $pdo->prepare("
                    UPDATE users
                    SET password_hash = ?
                    WHERE user_id = ?
                    LIMIT 1
                ");

                $updateStmt->execute([$passwordHash, $userId]);

                if ($updateStmt->rowCount() !== 1) {
                    // A zero row count can also mean the stored value was unchanged.
                    $checkStmt = $pdo->prepare("
                        SELECT user_id
                        FROM users
                        WHERE user_id = ?
                        LIMIT 1
                    ");
                    $checkStmt->execute([$userId]);

                    if (!$checkStmt->fetchColumn()) {
                        throw new RuntimeException('User account no longer exists.');
                    }
                }

                setFlash(
                    'success',
                    'Password reset successfully for ' . $user['email'] . '.'
                );

                redirect(BASE_URL . '/admin/users.php');
            } catch (Throwable $e) {
                error_log('CampusFeed password reset failed: ' . $e->getMessage());
                $errors[] = 'The password could not be reset. Please try again.';
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?= e(APP_NAME) ?></title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>/assets/css/campusfeed.css"
    >
</head>
<body>

<nav class="navbar navbar-dark bg-dark border-bottom">
    <div class="container">
        <a
            class="navbar-brand fw-bold"
            href="<?= BASE_URL ?>/admin/dashboard.php"
        >
            <?= e(APP_NAME) ?>
        </a>

        <div class="d-flex align-items-center gap-3">
            <span class="text-light small">
                <?= e(currentUser()['email']) ?>
            </span>
            <a
                href="<?= BASE_URL ?>/logout.php"
                class="btn btn-outline-light btn-sm"
            >
                Logout
            </a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-xl-6">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-1">Reset Password</h1>
                    <p class="text-secondary mb-0">
                        Set a new password for this account.
                    </p>
                </div>

                <a
                    href="<?= BASE_URL ?>/admin/users.php"
                    class="btn btn-outline-secondary btn-sm"
                >
                    Back to Users
                </a>
            </div>

            <div class="card">
                <div class="card-body p-4">

                    <p>
                        <strong>Account:</strong>
                        <?= e($user['email']) ?>
                    </p>

                    <p>
                        <strong>Role:</strong>
                        <?= e(ucfirst(str_replace('_', ' ', $user['role']))) ?>
                    </p>

                    <?php if ($errors): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrfToken()) ?>"
                        >

                        <div class="mb-3">
                            <label for="password" class="form-label">
                                New Password
                            </label>
                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                minlength="12"
                                maxlength="4096"
                                autocomplete="new-password"
                                required
                            >
                            <div class="form-text">
                                Use at least 12 characters.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">
                                Confirm New Password
                            </label>
                            <input
                                type="password"
                                class="form-control"
                                id="confirm_password"
                                name="confirm_password"
                                minlength="12"
                                maxlength="4096"
                                autocomplete="new-password"
                                required
                            >
                        </div>

                        <div class="d-flex gap-2">
                            <button
                                type="submit"
                                class="btn btn-primary"
                            >
                                Reset Password
                            </button>

                            <a
                                href="<?= BASE_URL ?>/admin/users.php"
                                class="btn btn-outline-secondary"
                            >
                                Cancel
                            </a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</main>

</body>
</html>
