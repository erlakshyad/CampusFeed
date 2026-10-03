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

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CampusFeed - Government Polytechnic Amravati</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css"
    >
</head>

<body class="campusfeed-home">

    <!-- Top Navigation -->
    <nav class="home-navbar">
        <div class="container">
            <div class="home-brand">

                <img
                    src="<?= e(BASE_URL) ?>/assets/gpa-logo.png"
                    alt="GPA Logo"
                    class="home-logo"
                >

                <div class="college-name">
                    GOVERNMENT POLYTECHNIC AMRAVATI
                </div>

            </div>
        </div>
    </nav>


    <!-- Main Landing Section -->
    <main class="home-main">

        <div class="home-card">

            <img
                src="<?= e(BASE_URL) ?>/assets/gpa-logo.png"
                alt="Government Polytechnic Amravati"
                class="home-main-logo"
            >

            <div class="campusfeed-badge">
                CAMPUSFEED
            </div>

            <h1>CampusFeed</h1>

            <p class="home-subtitle">
                Student, Alumni & Institute Feedback Platform
            </p>

            <p class="home-description">
                A secure platform for collecting feedback from students and alumni
                to improve academic services, facilities and the overall institute experience.
            </p>

            <a
                href="<?= e(BASE_URL) ?>/login.php"
                class="btn home-login-btn"
            >
                Login
            </a>

        </div>

    </main>


    <!-- Footer -->
    <footer class="home-footer">
        Government Polytechnic Amravati
    </footer>

</body>
</html>