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

            // Find the user by email including department_id
            $stmt = $pdo->prepare(
                'SELECT user_id, email, password_hash, role, department_id, status
                 FROM USERS
                 WHERE email = ?
                 LIMIT 1'
            );

            $stmt->execute([$email]);

            $user = $stmt->fetch();

            // Check account status and password.
            if (
                $user &&
                $user['status'] === 'active' &&
                password_verify($password, $user['password_hash'])
            ) {

                // Generate a new session ID after successful login.
                session_regenerate_id(true);

                // Store required user information including department_id
                $_SESSION['user'] = [
                    'user_id'       => (int) $user['user_id'],
                    'email'         => $user['email'],
                    'role'          => $user['role'],
                    'department_id' => !empty($user['department_id']) ? (int) $user['department_id'] : null
                ];

                // Record the latest successful login time.
                $updateLogin = $pdo->prepare(
                    'UPDATE USERS
                     SET last_login_at = NOW()
                     WHERE user_id = ?'
                );

                $updateLogin->execute([$user['user_id']]);

                // Redirect to the dashboard belonging to the user's role.
                redirect(
                    BASE_URL . dashboardUrlForRole($user['role'])
                );
            }

            // Generic error message.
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

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>CampusFeed Login</title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Global CampusFeed CSS -->
    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css"
    >

    <!-- Global CampusFeed JavaScript -->
    <script
        src="<?= e(BASE_URL) ?>/assets/js/campusfeed.js"
        defer
    ></script>

</head>

<body class="login-page">

    <div class="login-container">

        <div class="login-card">

            <div class="login-card-body">

                <!-- GPA LOGO -->
                <img
                    src="<?= e(BASE_URL) ?>/assets/gpa-logo.png"
                    alt="GPA Logo"
                    class="login-logo"
                >

                <!-- CAMPUSFEED BADGE -->
                <div class="login-badge">
                    CAMPUSFEED
                </div>

                <!-- LOGIN TITLE -->
                <h1 class="login-title">
                    CampusFeed Login
                </h1>

                <!-- SUBTITLE -->
                <p class="login-subtitle">
                    Login to manage CampusFeed Feedback System[cite: 27]
                </p>

                <?php if ($error !== ''): ?>

                    <!-- LOGIN ERROR -->
                    <div
                        class="login-error"
                        role="alert"
                    >
                        <?= e($error) ?>
                    </div>

                <?php endif; ?>

                <!-- LOGIN FORM -->
                <form
                    method="POST"
                    action=""
                    autocomplete="off"
                >

                    <!-- CSRF TOKEN -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrfToken) ?>"
                    >

                    <!-- EMAIL -->
                    <div class="login-form-group">

                        <label
                            for="email"
                            class="login-label"
                        >
                            Email
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="login-input"
                            placeholder="Enter your email"
                            value="<?= e($_POST['email'] ?? '') ?>"
                            required
                            autocomplete="off"
                        >

                    </div>

                    <!-- PASSWORD -->
                    <div class="login-form-group">

                        <label
                            for="password"
                            class="login-label"
                        >
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="login-input"
                            placeholder="Enter your password"
                            required
                            autocomplete="new-password"
                        >

                    </div>

                    <!-- LOGIN BUTTON -->
                    <button
                        type="submit"
                        class="login-button"
                    >
                        Login
                    </button>

                </form>

                <!-- BACK TO HOME -->
                <a
                    href="<?= e(BASE_URL) ?>/index.php"
                    class="back-home"
                >
                    ← Back to Home
                </a>

            </div>

        </div>

    </div>

</body>

</html>