<?php

// Load the application settings such as APP_NAME and BASE_URL.
require_once __DIR__ . '/config/app.php';

// Load the database connection.
require_once __DIR__ . '/config/database.php';

// Load helper functions such as e(), redirect(), and CSRF functions.
require_once __DIR__ . '/includes/functions.php';

// Start the session and load authentication functions.
require_once __DIR__ . '/includes/auth.php';

// If the user is already logged in, send them directly to their dashboard.
redirectIfLoggedIn();

$error = '';

// Process the login form only when the form is submitted using POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check the CSRF token to prevent unauthorized form submissions.
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {

        // Get and clean the email entered by the user.
        $email = trim($_POST['email'] ?? '');

        // Get the password exactly as entered.
        $password = $_POST['password'] ?? '';

        // Basic validation before querying the database.
        if ($email === '' || $password === '') {
            $error = 'Please enter both email and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {

            // Find the user by email.
            // A prepared statement protects the query from SQL injection.
            $stmt = $pdo->prepare(
                'SELECT user_id, email, password_hash, role, status
                 FROM USERS
                 WHERE email = ?
                 LIMIT 1'
            );

            $stmt->execute([$email]);

            $user = $stmt->fetch();

            // Check that:
            // 1. The account exists.
            // 2. The account is active.
            // 3. The entered password matches the stored password hash.
            if (
                $user &&
                $user['status'] === 'active' &&
                password_verify($password, $user['password_hash'])
            ) {

                // Generate a new session ID after successful login.
                // This helps protect against session fixation attacks.
                session_regenerate_id(true);

                // Store only the information needed by the application.
                $_SESSION['user'] = [
                    'user_id' => (int) $user['user_id'],
                    'email'   => $user['email'],
                    'role'    => $user['role']
                ];

                // Record the latest successful login time.
                $updateLogin = $pdo->prepare(
                    'UPDATE USERS
                     SET last_login_at = NOW()
                     WHERE user_id = ?'
                );

                $updateLogin->execute([$user['user_id']]);

                // Send the user to the dashboard belonging to their role.
                redirect(
                    BASE_URL . dashboardUrlForRole($user['role'])
                );
            }

            // Use the same message for invalid email/password/account status.
            // This avoids revealing whether a particular email exists.
            $error = 'Invalid email or password.';
        }
    }
}

// Create the CSRF token used by the login form.
$csrfToken = csrfToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <!-- Makes the page responsive on phones, tablets and desktops. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - <?= e(APP_NAME) ?></title>

    <!-- Bootstrap provides the basic responsive UI components. -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Our own CampusFeed styling. -->
    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css"
    >
</head>

<body>

<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">

        <div class="col-12 col-sm-10 col-md-6 col-lg-4">

            <div class="card shadow-sm">

                <div class="card-body p-4">

                    <h2 class="text-center mb-2">
                        <?= e(APP_NAME) ?>
                    </h2>

                    <p class="text-center text-muted mb-4">
                        Feedback Management System
                    </p>

                    <?php if ($error !== ''): ?>
                        <!-- Display login/validation errors to the user. -->
                        <div class="alert alert-danger" role="alert">
                            <?= e($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">

                        <!-- CSRF token protects the login form from forged requests. -->
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($csrfToken) ?>"
                        >

                        <div class="mb-3">
                            <label
                                for="email"
                                class="form-label"
                            >
                                Email
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control"
                                value="<?= e($_POST['email'] ?? '') ?>"
                                required
                                autocomplete="email"
                            >
                        </div>

                        <div class="mb-3">
                            <label
                                for="password"
                                class="form-label"
                            >
                                Password
                            </label>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                required
                                autocomplete="current-password"
                            >
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Login
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>
</div>

</body>
</html>
