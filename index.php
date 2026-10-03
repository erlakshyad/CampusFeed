<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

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

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>CampusFeed | Government Polytechnic Amravati</title>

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


    <!-- =====================================================
         NAVBAR
         ===================================================== -->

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



    <!-- =====================================================
         HERO
         ===================================================== -->

    <main>

        <section class="home-hero">

            <div class="container">

                <div class="home-hero-grid">


                    <!-- LEFT CONTENT -->

                    <div class="home-hero-content">

                        <div class="hero-quote hero-quote-left">
                            “
                        </div>

                        <div class="hero-label">
                            FEEDBACK PLATFORM
                        </div>

                        <h1>

                            CAMPUSFEED

                            <span>
                                FEEDBACK
                            </span>

                            <span>
                                THAT CREATES
                            </span>

                            <strong>
                                CHANGE.
                            </strong>

                        </h1>

                        <div class="hero-quote hero-quote-right">
                            ”
                        </div>


                        <p class="home-description">

                            A centralized platform connecting
                            students, alumni and the institute
                            through meaningful feedback.

                        </p>


                        <a
                            href="<?= e(BASE_URL) ?>/login.php"
                            class="home-login-btn"
                        >
                            LOGIN TO CAMPUSFEED
                            <span>→</span>
                        </a>

                    </div>



                    <!-- RIGHT CAMPUS PHOTO -->

                    <div class="home-hero-image">

                        <div class="hero-image-card">

                            <img
                                src="<?= e(BASE_URL) ?>/assets/campus-background.jpg"
                                alt="Government Polytechnic Amravati Campus"
                            >

                            <div class="hero-image-overlay">

                                <span>
                                    GOVERNMENT POLYTECHNIC AMRAVATI
                                </span>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </section>



        <!-- =================================================
             HOW CAMPUSFEED WORKS
             ================================================= -->

        <section
            class="home-process"
            id="how-it-works"
        >

            <div class="container">

                <div class="home-section-heading">

                    <div class="section-quote">
                        “
                    </div>

                    <span>
                        THE PROCESS
                    </span>

                    <h2>
                        HOW CAMPUSFEED WORKS
                    </h2>

                </div>


                <div class="home-process-grid">


                    <!-- STEP 01 -->

                    <div class="home-process-card">

                        <div class="process-number">
                            01
                        </div>

                        <div class="process-line"></div>

                        <h3>
                            SUBMIT FEEDBACK
                        </h3>

                        <p>
                            Students and alumni share their
                            academic and campus experience.
                        </p>

                    </div>



                    <!-- STEP 02 -->

                    <div class="home-process-card">

                        <div class="process-number">
                            02
                        </div>

                        <div class="process-line"></div>

                        <h3>
                            ANALYZE FEEDBACK
                        </h3>

                        <p>
                            Feedback is organized and analyzed
                            to identify areas for improvement.
                        </p>

                    </div>



                    <!-- STEP 03 -->

                    <div class="home-process-card">

                        <div class="process-number">
                            03
                        </div>

                        <div class="process-line"></div>

                        <h3>
                            IMPROVE CAMPUS
                        </h3>

                        <p>
                            Meaningful insights help create a
                            better academic and campus experience.
                        </p>

                    </div>

                </div>

            </div>

        </section>



        <!-- =================================================
             MADE FOR THE CAMPUS
             ================================================= -->

        <section class="home-community">

            <div class="container">

                <div class="home-section-heading">

                    <span>
                        CAMPUSFEED COMMUNITY
                    </span>

                    <h2>
                        MADE FOR THE CAMPUS
                    </h2>

                </div>


                <div class="home-community-grid">


                    <!-- STUDENTS -->

                    <div class="home-community-card">

                        <div class="community-quote">
                            “
                        </div>

                        <h3>
                            STUDENTS
                        </h3>

                        <p>
                            Share feedback about teachers,
                            academics and campus facilities.
                        </p>

                    </div>



                    <!-- ALUMNI -->

                    <div class="home-community-card">

                        <div class="community-quote">
                            “
                        </div>

                        <h3>
                            ALUMNI
                        </h3>

                        <p>
                            Share your experience and ideas
                            to help improve the institute.
                        </p>

                    </div>



                    <!-- INSTITUTE -->

                    <div class="home-community-card">

                        <div class="community-quote">
                            “
                        </div>

                        <h3>
                            INSTITUTE
                        </h3>

                        <p>
                            Understand feedback and identify
                            opportunities for improvement.
                        </p>

                    </div>

                </div>

            </div>

        </section>

    </main>



    <!-- =====================================================
         FOOTER
         ===================================================== -->

    <footer class="home-footer">

        <div class="container">

            <div class="footer-inner">

                <div>
                    <strong>
                        GOVERNMENT POLYTECHNIC AMRAVATI
                    </strong>

                    <p>
                        CampusFeed — Feedback That Creates Change.
                    </p>
                </div>

                <div>
                    CAMPUSFEED © 2026
                </div>

            </div>

        </div>

    </footer>


</body>

</html>