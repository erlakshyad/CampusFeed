<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$error = '';
$success = '';

$roles = [
    'root_admin'          => 'Root Admin',
    'department_incharge' => 'Department Incharge',
    'student'             => 'Student',
    'alumni'              => 'Alumni'
];

/*
 * Load active departments.
 */
$departmentStmt = $pdo->query(
    'SELECT department_id, department_code, department_name
     FROM DEPARTMENTS
     WHERE is_active = 1
     ORDER BY department_name'
);

$departments = $departmentStmt->fetchAll();

/*
 * Load active sections with department information.
 */
$sectionStmt = $pdo->query(
    'SELECT
        s.section_id,
        s.section_code,
        s.department_id,
        d.department_name
     FROM SECTIONS s
     INNER JOIN DEPARTMENTS d
        ON d.department_id = s.department_id
     WHERE s.is_active = 1
       AND d.is_active = 1
     ORDER BY d.department_name, s.section_code'
);

$sections = $sectionStmt->fetchAll();

/*
 * Load academic years.
 */
$academicYearStmt = $pdo->query(
    'SELECT academic_year_id, label
     FROM ACADEMIC_YEARS
     ORDER BY start_date DESC, label DESC'
);

$academicYears = $academicYearStmt->fetchAll();

/*
 * Process account creation.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please refresh the page and try again.';

    } else {

        $role = trim($_POST['role'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        /*
         * Department is role-specific.
         */
        $departmentId = null;

        if ($role === 'department_incharge') {

            $departmentId = filter_input(
                INPUT_POST,
                'incharge_department_id',
                FILTER_VALIDATE_INT
            );

        } elseif ($role === 'student') {

            $departmentId = filter_input(
                INPUT_POST,
                'student_department_id',
                FILTER_VALIDATE_INT
            );

        } elseif ($role === 'alumni') {

            $departmentId = filter_input(
                INPUT_POST,
                'alumni_department_id',
                FILTER_VALIDATE_INT
            );
        }

        $sectionId = filter_input(
            INPUT_POST,
            'section_id',
            FILTER_VALIDATE_INT
        );

        $academicYearId = filter_input(
            INPUT_POST,
            'academic_year_id',
            FILTER_VALIDATE_INT
        );

        $fullName = trim($_POST['full_name'] ?? '');
        $enrollmentNo = trim($_POST['enrollment_no'] ?? '');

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

        /*
         * Basic validation.
         */
        if (!isset($roles[$role])) {

            $error = 'Please select a valid role.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = 'Please enter a valid email address.';

        } elseif ($password === '' || strlen($password) < 8) {

            $error = 'Password must be at least 8 characters long.';

        } elseif (
            in_array($role, ['student', 'alumni'], true)
            && $fullName === ''
        ) {

            $error = 'Full name is required.';
        }

        /*
         * Department Incharge validation.
         */
        if (
            $error === ''
            && $role === 'department_incharge'
        ) {

            if (!$departmentId) {
                $error = 'Please select a department.';
            }
        }

        /*
         * Student validation.
         */
        if (
            $error === ''
            && $role === 'student'
        ) {

            if ($enrollmentNo === '') {

                $error = 'Enrollment number is required.';

            } elseif ($fullName === '') {

                $error = 'Full name is required.';

            } elseif (!$departmentId) {

                $error = 'Please select a department.';

            } elseif (!$sectionId) {

                $error = 'Please select a section.';

            } elseif (!$academicYearId) {

                $error = 'Please select an admission academic year.';
            }
        }

        /*
         * Alumni validation.
         */
        if (
            $error === ''
            && $role === 'alumni'
        ) {

            if ($alumniCode === '') {

                $error = 'Alumni code is required.';

            } elseif ($fullName === '') {

                $error = 'Full name is required.';

            } elseif (!$departmentId) {

                $error = 'Please select a department.';

            } elseif (!$passingYear) {

                $error = 'Passing year is required.';

            } elseif (
                $contactEmail !== ''
                && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)
            ) {

                $error = 'Please enter a valid contact email.';
            }
        }

        /*
         * Validate department.
         */
        if (
            $error === ''
            && $departmentId
        ) {

            $deptCheck = $pdo->prepare(
                'SELECT department_id
                 FROM DEPARTMENTS
                 WHERE department_id = ?
                   AND is_active = 1
                 LIMIT 1'
            );

            $deptCheck->execute([
                $departmentId
            ]);

            if (!$deptCheck->fetchColumn()) {

                $error = 'Selected department is invalid or inactive.';
            }
        }

        /*
         * Validate Student section and academic year.
         */
        if (
            $error === ''
            && $role === 'student'
        ) {

            $sectionCheck = $pdo->prepare(
                'SELECT section_id
                 FROM SECTIONS
                 WHERE section_id = ?
                   AND department_id = ?
                   AND is_active = 1
                 LIMIT 1'
            );

            $sectionCheck->execute([
                $sectionId,
                $departmentId
            ]);

            if (!$sectionCheck->fetchColumn()) {

                $error = 'Selected section does not belong to the selected department.';
            }

            if ($error === '') {

                $yearCheck = $pdo->prepare(
                    'SELECT academic_year_id
                     FROM ACADEMIC_YEARS
                     WHERE academic_year_id = ?
                     LIMIT 1'
                );

                $yearCheck->execute([
                    $academicYearId
                ]);

                if (!$yearCheck->fetchColumn()) {

                    $error = 'Selected academic year is invalid.';
                }
            }
        }

        /*
         * Check duplicate login email.
         */
        if ($error === '') {

            $emailCheck = $pdo->prepare(
                'SELECT user_id
                 FROM USERS
                 WHERE email = ?
                 LIMIT 1'
            );

            $emailCheck->execute([
                $email
            ]);

            if ($emailCheck->fetchColumn()) {

                $error = 'An account with this email already exists.';
            }
        }

        /*
         * Create account and profile atomically.
         */
        if ($error === '') {

            try {

                $pdo->beginTransaction();

                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                /*
                 * Root Admin has no department.
                 *
                 * Department Incharge and Alumni have
                 * department information in USERS.
                 *
                 * Student department is derived from
                 * the selected section and therefore is
                 * also stored in USERS.
                 */
                $userDepartmentId = null;

                if (
                    in_array(
                        $role,
                        [
                            'department_incharge',
                            'student',
                            'alumni'
                        ],
                        true
                    )
                ) {

                    $userDepartmentId = $departmentId;
                }

                $userStmt = $pdo->prepare(
                    'INSERT INTO USERS
                        (
                            email,
                            password_hash,
                            role,
                            department_id,
                            status
                        )
                     VALUES
                        (?, ?, ?, ?, ?)'
                );

                $userStmt->execute([
                    $email,
                    $passwordHash,
                    $role,
                    $userDepartmentId,
                    'active'
                ]);

                $userId = (int) $pdo->lastInsertId();

                /*
                 * Create Student profile.
                 */
                if ($role === 'student') {

                    $studentStmt = $pdo->prepare(
                        'INSERT INTO STUDENTS
                            (
                                user_id,
                                enrollment_no,
                                full_name,
                                section_id,
                                admission_academic_year_id,
                                status
                            )
                         VALUES
                            (?, ?, ?, ?, ?, ?)'
                    );

                    $studentStmt->execute([
                        $userId,
                        $enrollmentNo,
                        $fullName,
                        $sectionId,
                        $academicYearId,
                        'active'
                    ]);
                }

                /*
                 * Create Alumni profile.
                 */
                if ($role === 'alumni') {

                    $alumniStmt = $pdo->prepare(
                        'INSERT INTO ALUMNI
                            (
                                user_id,
                                alumni_code,
                                department_id,
                                full_name,
                                passing_year,
                                present_qualification,
                                present_position,
                                area_of_expertise,
                                address,
                                contact_email,
                                contact_number,
                                status
                            )
                         VALUES
                            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );

                    $alumniStmt->execute([
                        $userId,
                        $alumniCode,
                        $departmentId,
                        $fullName,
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
                        'active'
                    ]);
                }

                $pdo->commit();

                $success = 'User account created successfully.';

                $_POST = [];

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error =
                    'Unable to create the user account. '
                    . 'Please check that the supplied values are unique and valid.';
            }
        }
    }
}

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

    <title>User Management - CampusFeed</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css"
    >

    <script
        src="<?= e(BASE_URL) ?>/assets/js/campusfeed.js"
        defer
    ></script>

    <style>

        .admin-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
        }

        .admin-card-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .admin-card-body {
            padding: 1.5rem;
        }

        .form-label {
            color: rgba(255, 255, 255, 0.85);
        }

        .form-control,
        .form-select {
            background-color: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.12);
            color: #fff;
        }

        .form-control:focus,
        .form-select:focus {
            background-color: rgba(255, 255, 255, 0.08);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: none;
        }

        .form-select option {
            color: #000;
        }

        .role-section {
            display: none;
        }

        .role-section.active {
            display: block;
        }

    </style>

</head>

<body>

<div class="container py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>

            <h1 class="mb-1">
                User Management
            </h1>

            <p class="text-secondary mb-0">
                Create CampusFeed user accounts and their associated profiles.
            </p>

        </div>

        <a
            href="<?= e(BASE_URL) ?>/admin/dashboard.php"
            class="btn btn-outline-light"
        >
            Back to Dashboard
        </a>

    </div>

    <?php if ($error !== ''): ?>

        <div
            class="alert alert-danger"
            role="alert"
        >
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success !== ''): ?>

        <div
            class="alert alert-success"
            role="alert"
        >
            <?= e($success) ?>
        </div>

    <?php endif; ?>

    <div class="admin-card">

        <div class="admin-card-header">

            <h5 class="mb-0">
                Create User Account
            </h5>

        </div>

        <div class="admin-card-body">

            <form
                method="POST"
                action=""
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <div class="row g-3">

                    <div class="col-md-6">

                        <label
                            for="role"
                            class="form-label"
                        >
                            Role
                        </label>

                        <select
                            id="role"
                            name="role"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select role
                            </option>

                            <?php foreach ($roles as $value => $label): ?>

                                <option
                                    value="<?= e($value) ?>"
                                    <?= (($_POST['role'] ?? '') === $value)
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-6">

                        <label
                            for="email"
                            class="form-label"
                        >
                            Login Email
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            value="<?= e($_POST['email'] ?? '') ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label
                            for="password"
                            class="form-label"
                        >
                            Initial Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            minlength="8"
                            required
                        >

                        <div class="form-text">
                            Minimum 8 characters.
                        </div>

                    </div>

                </div>

                <!-- Department Incharge -->

                <div
                    id="departmentInchargeFields"
                    class="role-section mt-4"
                >

                    <hr>

                    <h6>
                        Department Incharge Details
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label
                                for="incharge_department_id"
                                class="form-label"
                            >
                                Assigned Department
                            </label>

                            <select
                                id="incharge_department_id"
                                name="incharge_department_id"
                                class="form-select"
                            >

                                <option value="">
                                    Select department
                                </option>

                                <?php foreach ($departments as $department): ?>

                                    <option
                                        value="<?= (int) $department['department_id'] ?>"
                                        <?= (
                                            (string) (
                                                $_POST['incharge_department_id'] ?? ''
                                            )
                                            ===
                                            (string) $department['department_id']
                                        )
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= e(
                                            $department['department_code']
                                            . ' - '
                                            . $department['department_name']
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                </div>

                <!-- Student -->

                <div
                    id="studentFields"
                    class="role-section mt-4"
                >

                    <hr>

                    <h6>
                        Student Profile
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label
                                for="student_full_name"
                                class="form-label"
                            >
                                Full Name
                            </label>

                            <input
                                type="text"
                                id="student_full_name"
                                name="full_name"
                                class="form-control"
                                value="<?= e($_POST['full_name'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-md-6">

                            <label
                                for="enrollment_no"
                                class="form-label"
                            >
                                Enrollment Number
                            </label>

                            <input
                                type="text"
                                id="enrollment_no"
                                name="enrollment_no"
                                class="form-control"
                                value="<?= e($_POST['enrollment_no'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-md-4">

                            <label
                                for="student_department_id"
                                class="form-label"
                            >
                                Department
                            </label>

                            <select
                                id="student_department_id"
                                name="student_department_id"
                                class="form-select"
                            >

                                <option value="">
                                    Select department
                                </option>

                                <?php foreach ($departments as $department): ?>

                                    <option
                                        value="<?= (int) $department['department_id'] ?>"
                                        <?= (
                                            (string) (
                                                $_POST['student_department_id'] ?? ''
                                            )
                                            ===
                                            (string) $department['department_id']
                                        )
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= e(
                                            $department['department_code']
                                            . ' - '
                                            . $department['department_name']
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-4">

                            <label
                                for="student_section_id"
                                class="form-label"
                            >
                                Section
                            </label>

                            <select
                                id="student_section_id"
                                name="section_id"
                                class="form-select"
                            >

                                <option value="">
                                    Select section
                                </option>

                                <?php foreach ($sections as $section): ?>

                                    <option
                                        value="<?= (int) $section['section_id'] ?>"
                                        data-department="<?= (int) $section['department_id'] ?>"
                                        <?= (
                                            (string) (
                                                $_POST['section_id'] ?? ''
                                            )
                                            ===
                                            (string) $section['section_id']
                                        )
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= e(
                                            $section['department_name']
                                            . ' - '
                                            . $section['section_code']
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-4">

                            <label
                                for="academic_year_id"
                                class="form-label"
                            >
                                Admission Academic Year
                            </label>

                            <select
                                id="academic_year_id"
                                name="academic_year_id"
                                class="form-select"
                            >

                                <option value="">
                                    Select academic year
                                </option>

                                <?php foreach ($academicYears as $year): ?>

                                    <option
                                        value="<?= (int) $year['academic_year_id'] ?>"
                                        <?= (
                                            (string) (
                                                $_POST['academic_year_id'] ?? ''
                                            )
                                            ===
                                            (string) $year['academic_year_id']
                                        )
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= e($year['label']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                </div>

                <!-- Alumni -->

                <div
                    id="alumniFields"
                    class="role-section mt-4"
                >

                    <hr>

                    <h6>
                        Alumni Profile
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label
                                for="alumni_full_name"
                                class="form-label"
                            >
                                Full Name
                            </label>

                            <input
                                type="text"
                                id="alumni_full_name"
                                name="full_name"
                                class="form-control"
                                value="<?= e($_POST['full_name'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-md-6">

                            <label
                                for="alumni_code"
                                class="form-label"
                            >
                                Alumni Code
                            </label>

                            <input
                                type="text"
                                id="alumni_code"
                                name="alumni_code"
                                class="form-control"
                                value="<?= e($_POST['alumni_code'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-md-6">

                            <label
                                for="alumni_department_id"
                                class="form-label"
                            >
                                Department
                            </label>

                            <select
                                id="alumni_department_id"
                                name="alumni_department_id"
                                class="form-select"
                            >

                                <option value="">
                                    Select department
                                </option>

                                <?php foreach ($departments as $department): ?>

                                    <option
                                        value="<?= (int) $department['department_id'] ?>"
                                        <?= (
                                            (string) (
                                                $_POST['alumni_department_id'] ?? ''
                                            )
                                            ===
                                            (string) $department['department_id']
                                        )
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= e(
                                            $department['department_code']
                                            . ' - '
                                            . $department['department_name']
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label
                                for="passing_year"
                                class="form-label"
                            >
                                Passing Year
                            </label>

                            <input
                                type="number"
                                id="passing_year"
                                name="passing_year"
                                class="form-control"
                                value="<?= e($_POST['passing_year'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-md-6">

                            <label
                                for="present_qualification"
                                class="form-label"
                            >
                                Present Qualification
                            </label>

                            <input
                                type="text"
                                id="present_qualification"
                                name="present_qualification"
                                class="form-control"
                                value="<?= e($_POST['present_qualification'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-md-6">

                            <label
                                for="present_position"
                                class="form-label"
                            >
                                Present Position
                            </label>

                            <input
                                type="text"
                                id="present_position"
                                name="present_position"
                                class="form-control"
                                value="<?= e($_POST['present_position'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-md-6">

                            <label
                                for="area_of_expertise"
                                class="form-label"
                            >
                                Area of Expertise
                            </label>

                            <input
                                type="text"
                                id="area_of_expertise"
                                name="area_of_expertise"
                                class="form-control"
                                value="<?= e($_POST['area_of_expertise'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-md-6">

                            <label
                                for="contact_email"
                                class="form-label"
                            >
                                Contact Email
                            </label>

                            <input
                                type="email"
                                id="contact_email"
                                name="contact_email"
                                class="form-control"
                                value="<?= e($_POST['contact_email'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-md-6">

                            <label
                                for="contact_number"
                                class="form-label"
                            >
                                Contact Number
                            </label>

                            <input
                                type="text"
                                id="contact_number"
                                name="contact_number"
                                class="form-control"
                                value="<?= e($_POST['contact_number'] ?? '') ?>"
                            >

                        </div>

                        <div class="col-12">

                            <label
                                for="address"
                                class="form-label"
                            >
                                Address
                            </label>

                            <textarea
                                id="address"
                                name="address"
                                class="form-control"
                                rows="3"
                            ><?= e($_POST['address'] ?? '') ?></textarea>

                        </div>

                    </div>

                </div>

                <div class="mt-4">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Create User
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const roleSelect =
        document.getElementById('role');

    const inchargeFields =
        document.getElementById('departmentInchargeFields');

    const studentFields =
        document.getElementById('studentFields');

    const alumniFields =
        document.getElementById('alumniFields');

    const studentDepartment =
        document.getElementById('student_department_id');

    const studentSection =
        document.getElementById('student_section_id');

    function updateRoleFields() {

        inchargeFields.classList.remove('active');
        studentFields.classList.remove('active');
        alumniFields.classList.remove('active');

        if (roleSelect.value === 'department_incharge') {
            inchargeFields.classList.add('active');
        }

        if (roleSelect.value === 'student') {
            studentFields.classList.add('active');
        }

        if (roleSelect.value === 'alumni') {
            alumniFields.classList.add('active');
        }

        filterSections();
    }

    function filterSections() {

        const selectedDepartment =
            studentDepartment.value;

        Array.from(studentSection.options).forEach(function (option) {

            if (!option.value) {
                option.hidden = false;
                return;
            }

            option.hidden =
                selectedDepartment !== ''
                && option.dataset.department !== selectedDepartment;
        });

        if (
            studentSection.value !== ''
            && studentSection.selectedOptions[0]
            && studentSection.selectedOptions[0].hidden
        ) {
            studentSection.value = '';
        }
    }

    roleSelect.addEventListener(
        'change',
        updateRoleFields
    );

    studentDepartment.addEventListener(
        'change',
        filterSections
    );

    updateRoleFields();

});
</script>

</body>
</html>
