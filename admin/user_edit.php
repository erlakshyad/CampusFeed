<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');


/*
|--------------------------------------------------------------------------
| Get user ID
|--------------------------------------------------------------------------
*/

$userId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$userId) {

    setFlash(
        'danger',
        'Invalid user ID.'
    );

    redirect(BASE_URL . '/admin/users.php');
}


/*
|--------------------------------------------------------------------------
| Load user and profile data
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        u.user_id,
        u.email,
        u.role,
        u.department_id,
        u.status,

        d.department_name,

        s.student_id,
        s.enrollment_no,
        s.full_name AS student_name,
        s.section_id,
        s.admission_academic_year_id,

        a.alumni_id,
        a.alumni_code,
        a.full_name AS alumni_name,
        a.passing_year,
        a.present_qualification,
        a.present_position,
        a.area_of_expertise,
        a.address,
        a.contact_email,
        a.contact_number

    FROM USERS u

    LEFT JOIN DEPARTMENTS d
        ON d.department_id = u.department_id

    LEFT JOIN STUDENTS s
        ON s.user_id = u.user_id

    LEFT JOIN ALUMNI a
        ON a.user_id = u.user_id

    WHERE u.user_id = ?

    LIMIT 1
");

$stmt->execute([$userId]);

$user = $stmt->fetch();

if (!$user) {

    setFlash(
        'danger',
        'User account not found.'
    );

    redirect(BASE_URL . '/admin/users.php');
}


/*
|--------------------------------------------------------------------------
| Load departments
|--------------------------------------------------------------------------
*/

$departmentStmt = $pdo->query("
    SELECT
        department_id,
        department_code,
        department_name,
        is_active
    FROM DEPARTMENTS
    WHERE is_active = 1
    ORDER BY department_name ASC
");

$departments = $departmentStmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Load academic years
|--------------------------------------------------------------------------
*/

$academicYearStmt = $pdo->query("
    SELECT
        academic_year_id,
        label,
        start_date,
        end_date
    FROM ACADEMIC_YEARS
    ORDER BY start_date DESC
");

$academicYears = $academicYearStmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Load sections
|--------------------------------------------------------------------------
*/

$sectionStmt = $pdo->query("
    SELECT
        s.section_id,
        s.department_id,
        s.section_code,
        s.is_active,
        d.department_name
    FROM SECTIONS s
    INNER JOIN DEPARTMENTS d
        ON d.department_id = s.department_id
    ORDER BY
        d.department_name ASC,
        s.section_code ASC
");

$sections = $sectionStmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Handle update
|--------------------------------------------------------------------------
*/

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    |--------------------------------------------------------------------------
    | CSRF
    |--------------------------------------------------------------------------
    */

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $errors[] = 'Invalid security token. Please try again.';

    } else {

        $email = trim($_POST['email'] ?? '');

        $role = $user['role'];

        $departmentId = null;

        if ($role === 'department_incharge') {

            $departmentId = filter_input(
                INPUT_POST,
                'department_id',
                FILTER_VALIDATE_INT
            );

        } elseif ($role === 'student') {

            $departmentId = filter_input(
                INPUT_POST,
                'department_id',
                FILTER_VALIDATE_INT
            );

        } elseif ($role === 'alumni') {

            $departmentId = filter_input(
                INPUT_POST,
                'department_id',
                FILTER_VALIDATE_INT
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Common validation
        |--------------------------------------------------------------------------
        */

        if ($email === '') {

            $errors[] = 'Email is required.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $errors[] = 'Please enter a valid email address.';
        }


        /*
        |--------------------------------------------------------------------------
        | Check duplicate email
        |--------------------------------------------------------------------------
        */

        if (!$errors) {

            $emailCheck = $pdo->prepare("
                SELECT user_id
                FROM USERS
                WHERE email = ?
                  AND user_id <> ?
                LIMIT 1
            ");

            $emailCheck->execute([
                $email,
                $userId
            ]);

            if ($emailCheck->fetch()) {

                $errors[] = 'Another user already uses this email address.';
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Department validation
        |--------------------------------------------------------------------------
        */

        if (
            !$errors &&
            in_array(
                $role,
                ['department_incharge', 'student', 'alumni'],
                true
            )
        ) {

            if (!$departmentId) {

                $errors[] = 'Please select a department.';

            } else {

                $departmentCheck = $pdo->prepare("
                    SELECT department_id
                    FROM DEPARTMENTS
                    WHERE department_id = ?
                      AND is_active = 1
                    LIMIT 1
                ");

                $departmentCheck->execute([
                    $departmentId
                ]);

                if (!$departmentCheck->fetch()) {

                    $errors[] = 'Selected department is invalid or inactive.';
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Role-specific validation
        |--------------------------------------------------------------------------
        */

        $studentName = trim($_POST['student_name'] ?? '');
        $enrollmentNo = trim($_POST['enrollment_no'] ?? '');
        $sectionId = filter_input(
            INPUT_POST,
            'section_id',
            FILTER_VALIDATE_INT
        );

        $admissionAcademicYearId = filter_input(
            INPUT_POST,
            'admission_academic_year_id',
            FILTER_VALIDATE_INT
        );


        $alumniName = trim($_POST['alumni_name'] ?? '');
        $alumniCode = trim($_POST['alumni_code'] ?? '');
        $passingYear = filter_input(
            INPUT_POST,
            'passing_year',
            FILTER_VALIDATE_INT
        );

        $presentQualification = trim(
            $_POST['present_qualification'] ?? ''
        );

        $presentPosition = trim(
            $_POST['present_position'] ?? ''
        );

        $areaOfExpertise = trim(
            $_POST['area_of_expertise'] ?? ''
        );

        $address = trim(
            $_POST['address'] ?? ''
        );

        $contactEmail = trim(
            $_POST['contact_email'] ?? ''
        );

        $contactNumber = trim(
            $_POST['contact_number'] ?? ''
        );


        if (!$errors && $role === 'student') {

            if ($studentName === '') {
                $errors[] = 'Student name is required.';
            }

            if ($enrollmentNo === '') {
                $errors[] = 'Enrollment number is required.';
            }

            if (!$sectionId) {
                $errors[] = 'Please select a section.';
            }

            if (!$admissionAcademicYearId) {
                $errors[] = 'Please select an admission academic year.';
            }


            /*
            |--------------------------------------------------------------------------
            | Validate section belongs to department
            |--------------------------------------------------------------------------
            */

            if (!$errors) {

                $sectionCheck = $pdo->prepare("
                    SELECT
                        section_id
                    FROM SECTIONS
                    WHERE section_id = ?
                      AND department_id = ?
                    LIMIT 1
                ");

                $sectionCheck->execute([
                    $sectionId,
                    $departmentId
                ]);

                if (!$sectionCheck->fetch()) {

                    $errors[] =
                        'Selected section does not belong to the selected department.';
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Validate academic year
            |--------------------------------------------------------------------------
            */

            if (!$errors) {

                $yearCheck = $pdo->prepare("
                    SELECT
                        academic_year_id
                    FROM ACADEMIC_YEARS
                    WHERE academic_year_id = ?
                    LIMIT 1
                ");

                $yearCheck->execute([
                    $admissionAcademicYearId
                ]);

                if (!$yearCheck->fetch()) {

                    $errors[] =
                        'Selected admission academic year is invalid.';
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Check duplicate enrollment number
            |--------------------------------------------------------------------------
            */

            if (!$errors) {

                $enrollmentCheck = $pdo->prepare("
                    SELECT
                        student_id
                    FROM STUDENTS
                    WHERE enrollment_no = ?
                      AND student_id <> ?
                    LIMIT 1
                ");

                $enrollmentCheck->execute([
                    $enrollmentNo,
                    (int) $user['student_id']
                ]);

                if ($enrollmentCheck->fetch()) {

                    $errors[] =
                        'Another student already uses this enrollment number.';
                }
            }
        }


        if (!$errors && $role === 'alumni') {

            if ($alumniName === '') {
                $errors[] = 'Alumni name is required.';
            }

            if ($alumniCode === '') {
                $errors[] = 'Alumni code is required.';
            }

            if (!$passingYear) {
                $errors[] = 'Passing year is required.';
            }


            /*
            |--------------------------------------------------------------------------
            | Validate contact email if supplied
            |--------------------------------------------------------------------------
            */

            if (
                $contactEmail !== '' &&
                !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)
            ) {

                $errors[] =
                    'Please enter a valid alumni contact email address.';
            }


            /*
            |--------------------------------------------------------------------------
            | Check duplicate alumni code
            |--------------------------------------------------------------------------
            */

            if (!$errors) {

                $alumniCodeCheck = $pdo->prepare("
                    SELECT
                        alumni_id
                    FROM ALUMNI
                    WHERE alumni_code = ?
                      AND alumni_id <> ?
                    LIMIT 1
                ");

                $alumniCodeCheck->execute([
                    $alumniCode,
                    (int) $user['alumni_id']
                ]);

                if ($alumniCodeCheck->fetch()) {

                    $errors[] =
                        'Another alumni record already uses this alumni code.';
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Update records
        |--------------------------------------------------------------------------
        */

        if (!$errors) {

            try {

                $pdo->beginTransaction();


                /*
                |--------------------------------------------------------------------------
                | Update USERS
                |--------------------------------------------------------------------------
                */

                $userUpdate = $pdo->prepare("
                    UPDATE USERS
                    SET
                        email = ?,
                        department_id = ?
                    WHERE user_id = ?
                ");

                $userUpdate->execute([
                    $email,
                    $departmentId,
                    $userId
                ]);


                /*
                |--------------------------------------------------------------------------
                | Update Student profile
                |--------------------------------------------------------------------------
                */

                if ($role === 'student') {

                    $studentUpdate = $pdo->prepare("
                        UPDATE STUDENTS
                        SET
                            enrollment_no = ?,
                            full_name = ?,
                            section_id = ?,
                            admission_academic_year_id = ?
                        WHERE user_id = ?
                    ");

                    $studentUpdate->execute([
                        $enrollmentNo,
                        $studentName,
                        $sectionId,
                        $admissionAcademicYearId,
                        $userId
                    ]);
                }


                /*
                |--------------------------------------------------------------------------
                | Update Alumni profile
                |--------------------------------------------------------------------------
                */

                if ($role === 'alumni') {

                    $alumniUpdate = $pdo->prepare("
                        UPDATE ALUMNI
                        SET
                            alumni_code = ?,
                            department_id = ?,
                            full_name = ?,
                            passing_year = ?,
                            present_qualification = ?,
                            present_position = ?,
                            area_of_expertise = ?,
                            address = ?,
                            contact_email = ?,
                            contact_number = ?
                        WHERE user_id = ?
                    ");

                    $alumniUpdate->execute([
                        $alumniCode,
                        $departmentId,
                        $alumniName,
                        $passingYear,
                        $presentQualification !== ''
                            ? $presentQualification
                            : null,
                        $presentPosition !== ''
                            ? $presentPosition
                            : null,
                        $areaOfExpertise !== ''
                            ? $areaOfExpertise
                            : null,
                        $address !== ''
                            ? $address
                            : null,
                        $contactEmail !== ''
                            ? $contactEmail
                            : null,
                        $contactNumber !== ''
                            ? $contactNumber
                            : null,
                        $userId
                    ]);
                }


                /*
                |--------------------------------------------------------------------------
                | Keep alumni department synchronized
                |--------------------------------------------------------------------------
                */

                if ($role === 'alumni') {

                    $alumniDepartmentUpdate = $pdo->prepare("
                        UPDATE ALUMNI
                        SET department_id = ?
                        WHERE user_id = ?
                    ");

                    $alumniDepartmentUpdate->execute([
                        $departmentId,
                        $userId
                    ]);
                }


                $pdo->commit();


                setFlash(
                    'success',
                    'User account updated successfully.'
                );

                redirect(
                    BASE_URL . '/admin/users.php'
                );


            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $errors[] =
                    'Unable to update the user account. Please try again.';
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| Re-load current values after validation failure
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors) {

    $user['email'] = $_POST['email'] ?? $user['email'];

    if ($user['role'] === 'department_incharge') {

        $user['department_id'] =
            filter_input(
                INPUT_POST,
                'department_id',
                FILTER_VALIDATE_INT
            ) ?: null;
    }

    if ($user['role'] === 'student') {

        $user['department_id'] =
            filter_input(
                INPUT_POST,
                'department_id',
                FILTER_VALIDATE_INT
            ) ?: null;

        $user['student_name'] =
            $_POST['student_name'] ?? $user['student_name'];

        $user['enrollment_no'] =
            $_POST['enrollment_no'] ?? $user['enrollment_no'];

        $user['section_id'] =
            filter_input(
                INPUT_POST,
                'section_id',
                FILTER_VALIDATE_INT
            ) ?: null;

        $user['admission_academic_year_id'] =
            filter_input(
                INPUT_POST,
                'admission_academic_year_id',
                FILTER_VALIDATE_INT
            ) ?: null;
    }

    if ($user['role'] === 'alumni') {

        $user['department_id'] =
            filter_input(
                INPUT_POST,
                'department_id',
                FILTER_VALIDATE_INT
            ) ?: null;

        $user['alumni_name'] =
            $_POST['alumni_name'] ?? $user['alumni_name'];

        $user['alumni_code'] =
            $_POST['alumni_code'] ?? $user['alumni_code'];

        $user['passing_year'] =
            filter_input(
                INPUT_POST,
                'passing_year',
                FILTER_VALIDATE_INT
            ) ?: null;

        $user['present_qualification'] =
            $_POST['present_qualification']
            ?? $user['present_qualification'];

        $user['present_position'] =
            $_POST['present_position']
            ?? $user['present_position'];

        $user['area_of_expertise'] =
            $_POST['area_of_expertise']
            ?? $user['area_of_expertise'];

        $user['address'] =
            $_POST['address']
            ?? $user['address'];

        $user['contact_email'] =
            $_POST['contact_email']
            ?? $user['contact_email'];

        $user['contact_number'] =
            $_POST['contact_number']
            ?? $user['contact_number'];
    }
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

    <title>
        Edit User - <?= e(APP_NAME) ?>
    </title>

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


    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h1 class="h3 mb-1">
                Edit User
            </h1>

            <p class="text-muted mb-0">
                Update account and profile information.
            </p>

        </div>


        <a
            href="<?= BASE_URL ?>/admin/users.php"
            class="btn btn-outline-secondary"
        >
            Back to Users
        </a>

    </div>


    <?php if ($errors): ?>

        <div
            class="alert alert-danger"
            role="alert"
        >

            <ul class="mb-0">

                <?php foreach ($errors as $error): ?>

                    <li>
                        <?= e($error) ?>
                    </li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>


    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <div class="mb-3">

                <span class="badge bg-primary">

                    <?= e(
                        ucfirst(str_replace('_', ' ', $user['role']))
                    ) ?>

                </span>

                <span class="badge <?= e(
                    ($user['status'] === 'active' ? 'bg-success' : 'bg-secondary')
                ) ?>">

                    <?= e(
                        ucfirst($user['status'])
                    ) ?>

                </span>

            </div>


            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >


                <div class="row g-3">


                    <!-- Email -->

                    <div class="col-md-6">

                        <label
                            for="email"
                            class="form-label"
                        >
                            Email
                        </label>

                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="<?= e($user['email']) ?>"
                            required
                        >

                    </div>


                    <!-- Role -->

                    <div class="col-md-6">

                        <label
                            class="form-label"
                        >
                            Role
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            value="<?= e(
                                ucfirst(str_replace('_', ' ', $user['role']))
                            ) ?>"
                            readonly
                        >

                        <div class="form-text">
                            User role cannot be changed from this page.
                        </div>

                    </div>


                    <?php if (
                        in_array(
                            $user['role'],
                            [
                                'department_incharge',
                                'student',
                                'alumni'
                            ],
                            true
                        )
                    ): ?>

                        <!-- Department -->

                        <div class="col-md-6">

                            <label
                                for="department_id"
                                class="form-label"
                            >
                                Department
                            </label>

                            <select
                                class="form-select"
                                id="department_id"
                                name="department_id"
                                required
                            >

                                <option value="">
                                    Select Department
                                </option>

                                <?php foreach ($departments as $department): ?>

                                    <option
                                        value="<?= (int) $department['department_id'] ?>"
                                        <?= (int) $user['department_id']
                                            === (int) $department['department_id']
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >
                                        <?= e($department['department_code']) ?>
                                        -
                                        <?= e($department['department_name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    <?php endif; ?>


                    <?php if ($user['role'] === 'student'): ?>


                        <!-- Student Name -->

                        <div class="col-md-6">

                            <label
                                for="student_name"
                                class="form-label"
                            >
                                Student Name
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="student_name"
                                name="student_name"
                                value="<?= e($user['student_name']) ?>"
                                required
                            >

                        </div>


                        <!-- Enrollment -->

                        <div class="col-md-6">

                            <label
                                for="enrollment_no"
                                class="form-label"
                            >
                                Enrollment Number
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="enrollment_no"
                                name="enrollment_no"
                                value="<?= e($user['enrollment_no']) ?>"
                                required
                            >

                        </div>


                        <!-- Section -->

                        <div class="col-md-6">

                            <label
                                for="section_id"
                                class="form-label"
                            >
                                Section
                            </label>

                            <select
                                class="form-select"
                                id="section_id"
                                name="section_id"
                                required
                            >

                                <option value="">
                                    Select Section
                                </option>

                                <?php foreach ($sections as $section): ?>

                                    <option
                                        value="<?= (int) $section['section_id'] ?>"
                                        data-department="<?= (int) $section['department_id'] ?>"
                                        <?= (int) $user['section_id']
                                            === (int) $section['section_id']
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >
                                        <?= e($section['department_name']) ?>
                                        -
                                        <?= e($section['section_code']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- Admission Academic Year -->

                        <div class="col-md-6">

                            <label
                                for="admission_academic_year_id"
                                class="form-label"
                            >
                                Admission Academic Year
                            </label>

                            <select
                                class="form-select"
                                id="admission_academic_year_id"
                                name="admission_academic_year_id"
                                required
                            >

                                <option value="">
                                    Select Academic Year
                                </option>

                                <?php foreach ($academicYears as $year): ?>

                                    <option
                                        value="<?= (int) $year['academic_year_id'] ?>"
                                        <?= (int) $user['admission_academic_year_id']
                                            === (int) $year['academic_year_id']
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >
                                        <?= e($year['label']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                    <?php elseif ($user['role'] === 'alumni'): ?>


                        <!-- Alumni Name -->

                        <div class="col-md-6">

                            <label
                                for="alumni_name"
                                class="form-label"
                            >
                                Alumni Name
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="alumni_name"
                                name="alumni_name"
                                value="<?= e($user['alumni_name']) ?>"
                                required
                            >

                        </div>


                        <!-- Alumni Code -->

                        <div class="col-md-6">

                            <label
                                for="alumni_code"
                                class="form-label"
                            >
                                Alumni Code
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="alumni_code"
                                name="alumni_code"
                                value="<?= e($user['alumni_code']) ?>"
                                required
                            >

                        </div>


                        <!-- Passing Year -->

                        <div class="col-md-6">

                            <label
                                for="passing_year"
                                class="form-label"
                            >
                                Passing Year
                            </label>

                            <input
                                type="number"
                                class="form-control"
                                id="passing_year"
                                name="passing_year"
                                value="<?= e(
                                    $user['passing_year']
                                ) ?>"
                                required
                            >

                        </div>


                        <!-- Present Qualification -->

                        <div class="col-md-6">

                            <label
                                for="present_qualification"
                                class="form-label"
                            >
                                Present Qualification
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="present_qualification"
                                name="present_qualification"
                                value="<?= e(
                                    $user['present_qualification']
                                ) ?>"
                            >

                        </div>


                        <!-- Present Position -->

                        <div class="col-md-6">

                            <label
                                for="present_position"
                                class="form-label"
                            >
                                Present Position
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="present_position"
                                name="present_position"
                                value="<?= e(
                                    $user['present_position']
                                ) ?>"
                            >

                        </div>


                        <!-- Area of Expertise -->

                        <div class="col-md-6">

                            <label
                                for="area_of_expertise"
                                class="form-label"
                            >
                                Area of Expertise
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="area_of_expertise"
                                name="area_of_expertise"
                                value="<?= e(
                                    $user['area_of_expertise']
                                ) ?>"
                            >

                        </div>


                        <!-- Address -->

                        <div class="col-12">

                            <label
                                for="address"
                                class="form-label"
                            >
                                Address
                            </label>

                            <textarea
                                class="form-control"
                                id="address"
                                name="address"
                                rows="3"
                            ><?= e($user['address']) ?></textarea>

                        </div>


                        <!-- Contact Email -->

                        <div class="col-md-6">

                            <label
                                for="contact_email"
                                class="form-label"
                            >
                                Contact Email
                            </label>

                            <input
                                type="email"
                                class="form-control"
                                id="contact_email"
                                name="contact_email"
                                value="<?= e(
                                    $user['contact_email']
                                ) ?>"
                            >

                        </div>


                        <!-- Contact Number -->

                        <div class="col-md-6">

                            <label
                                for="contact_number"
                                class="form-label"
                            >
                                Contact Number
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="contact_number"
                                name="contact_number"
                                value="<?= e(
                                    $user['contact_number']
                                ) ?>"
                            >

                        </div>


                    <?php endif; ?>


                </div>


                <div class="mt-4 d-flex gap-2">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Save Changes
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


</main>


<script>

document.addEventListener('DOMContentLoaded', function () {

    const departmentSelect =
        document.getElementById('department_id');

    const sectionSelect =
        document.getElementById('section_id');


    if (!departmentSelect || !sectionSelect) {
        return;
    }


    function filterSections() {

        const departmentId =
            departmentSelect.value;


        const options =
            sectionSelect.querySelectorAll('option');


        options.forEach(function (option) {

            if (!option.value) {
                option.hidden = false;
                return;
            }


            const optionDepartment =
                option.dataset.department;


            option.hidden =
                optionDepartment !== departmentId;

        });


        const selectedOption =
            sectionSelect.options[
                sectionSelect.selectedIndex
            ];


        if (
            selectedOption &&
            selectedOption.value &&
            selectedOption.hidden
        ) {

            sectionSelect.value = '';
        }
    }


    filterSections();


    departmentSelect.addEventListener(
        'change',
        filterSections
    );

});

</script>


</body>

</html>
