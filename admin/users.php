<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/

$q = trim($_GET['q'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$departmentFilter = filter_input(
    INPUT_GET,
    'department_id',
    FILTER_VALIDATE_INT
);


/*
|--------------------------------------------------------------------------
| Available roles
|--------------------------------------------------------------------------
*/

$roles = [
    'root_admin'          => 'Root Admin',
    'department_incharge' => 'Department Incharge',
    'student'             => 'Student',
    'alumni'              => 'Alumni'
];


/*
|--------------------------------------------------------------------------
| Available statuses
|--------------------------------------------------------------------------
*/

$statuses = [
    'active'   => 'Active',
    'inactive' => 'Inactive'
];


/*
|--------------------------------------------------------------------------
| Load departments
|--------------------------------------------------------------------------
*/

$departmentsStmt = $pdo->query("
    SELECT
        department_id,
        department_code,
        department_name
    FROM DEPARTMENTS
    ORDER BY department_name ASC
");

$departments = $departmentsStmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Build user query
|--------------------------------------------------------------------------
*/

$where = [];
$params = [];


/*
|--------------------------------------------------------------------------
| Search
|--------------------------------------------------------------------------
*/

if ($q !== '') {

    $where[] = "(
        u.email LIKE ?
        OR s.full_name LIKE ?
        OR s.enrollment_no LIKE ?
        OR a.full_name LIKE ?
        OR a.alumni_code LIKE ?
        OR d.department_name LIKE ?
    )";

    $search = '%' . $q . '%';

    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}


/*
|--------------------------------------------------------------------------
| Role filter
|--------------------------------------------------------------------------
*/

if (isset($roles[$roleFilter])) {

    $where[] = "u.role = ?";
    $params[] = $roleFilter;
}


/*
|--------------------------------------------------------------------------
| Status filter
|--------------------------------------------------------------------------
*/

if (isset($statuses[$statusFilter])) {

    $where[] = "u.status = ?";
    $params[] = $statusFilter;
}


/*
|--------------------------------------------------------------------------
| Department filter
|--------------------------------------------------------------------------
*/

if ($departmentFilter !== false && $departmentFilter !== null) {

    $where[] = "u.department_id = ?";
    $params[] = $departmentFilter;
}


/*
|--------------------------------------------------------------------------
| Fetch users
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        u.user_id,
        u.email,
        u.role,
        u.department_id,
        d.department_name,
        u.status,
        u.created_at,

        CASE
            WHEN u.role = 'student' THEN s.full_name
            WHEN u.role = 'alumni' THEN a.full_name
            ELSE NULL
        END AS full_name

    FROM USERS u

    LEFT JOIN DEPARTMENTS d
        ON d.department_id = u.department_id

    LEFT JOIN STUDENTS s
        ON s.user_id = u.user_id

    LEFT JOIN ALUMNI a
        ON a.user_id = u.user_id
";

if ($where) {

    $sql .= "
        WHERE " . implode(" AND ", $where);
}

$sql .= "
    ORDER BY
        u.created_at DESC,
        u.user_id DESC
";


$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll();

$flash = getFlash();


/*
|--------------------------------------------------------------------------
| Success message
|--------------------------------------------------------------------------
*/

$created = isset($_GET['created']) && $_GET['created'] === '1';


/*
|--------------------------------------------------------------------------
| Helper functions
|--------------------------------------------------------------------------
*/

function userRoleLabel(string $role): string
{
    return match ($role) {

        'root_admin'          => 'Root Admin',
        'department_incharge' => 'Department Incharge',
        'student'             => 'Student',
        'alumni'              => 'Alumni',

        default => ucfirst(
            str_replace('_', ' ', $role)
        )
    };
}


function userStatusBadgeClass(string $status): string
{
    return $status === 'active'
        ? 'bg-success'
        : 'bg-secondary';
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
        User Management - <?= e(APP_NAME) ?>
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>/assets/css/campusfeed.css"
    >

    <style>
        html, body {
            min-height: 100%;
        }

        body {
            background: linear-gradient(rgba(0, 0, 0, 0.48), rgba(0, 0, 0, 0.58)),
                        url("../assets/campus-background.jpg") center center / cover fixed no-repeat !important;
            color: #ffffff !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .admin-navbar {
            background: rgba(15, 23, 42, 0.75) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
        }

        .card {
            background: rgba(30, 41, 59, 0.75) !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            border-radius: 18px !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.30) !important;
            color: #ffffff !important;
        }

        .card-header, .card-body h2 {
            color: #ffffff !important;
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.12) !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            border-radius: 10px !important;
            height: 38px;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.5) !important;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.20) !important;
            color: #ffffff !important;
            border-color: #ffc107 !important;
            box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.20) !important;
        }

        .form-select option {
            background: #1e293b;
            color: #ffffff;
        }

        .table.table-hover {
            --bs-table-bg: transparent !important;
            --bs-table-hover-bg: rgba(255, 193, 7, 0.08) !important;
            --bs-table-color: #ffffff !important;
            color: #ffffff !important;
        }

        .table.table-hover th {
            color: #ffc107 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.20);
            background: transparent !important;
        }

        .table.table-hover td {
            border-color: rgba(255, 255, 255, 0.10);
            background: transparent !important;
            color: #ffffff !important;
        }

        .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .form-label {
            color: #ffffff !important;
            font-weight: 500;
        }

        /* Solid Yellow Action Buttons */
        .btn-action-solid {
            background: #ffc107 !important;
            border: 1px solid #ffc107 !important;
            color: #000000 !important;
            font-weight: 600;
            transition: 0.2s ease;
        }

        .btn-action-solid:hover {
            background: #e0a800 !important;
            border-color: #d39e00 !important;
            color: #000000 !important;
        }
    </style>

</head>


<body>


<nav class="navbar navbar-expand-lg admin-navbar">

    <div class="container py-2">

        <a
            class="navbar-brand fw-bold text-white"
            href="<?= BASE_URL ?>/admin/dashboard.php"
        >
            <?= e(APP_NAME) ?> <span class="text-white-50">| Admin</span>
        </a>


        <div class="d-flex align-items-center gap-3">

            <span class="text-white-50 small">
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


    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> bg-dark text-white border-secondary" role="alert">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>
    <!--
    |--------------------------------------------------------------------------
    | Page heading
    |--------------------------------------------------------------------------
    -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h1 class="h3 mb-1 text-white fw-bold">
                User Management
            </h1>

            <p class="text-white-50 mb-0">
                Manage CampusFeed user accounts across the college.
            </p>

        </div>


        <a
            href="<?= BASE_URL ?>/admin/user_create.php"
            class="btn btn-warning fw-bold text-dark px-4"
        >
            Create User
        </a>

    </div>


    <!--
    |--------------------------------------------------------------------------
    | Success message
    |--------------------------------------------------------------------------
    -->

    <?php if ($created): ?>

        <div
            class="alert alert-success bg-success text-white border-0"
            role="alert"
        >
            User account created successfully.
        </div>

    <?php endif; ?>


    <!--
    |--------------------------------------------------------------------------
    | Search and filters
    |--------------------------------------------------------------------------
    -->

    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h2 class="h5 mb-3 text-white fw-bold">
                Search and Filter Users
            </h2>


            <form
                method="GET"
                action="<?= BASE_URL ?>/admin/users.php"
            >

                <div class="row g-3 align-items-end">


                    <!-- Search -->

                    <div class="col-md-3">

                        <label
                            for="q"
                            class="form-label"
                        >
                            Search
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="q"
                            name="q"
                            value="<?= e($q) ?>"
                            placeholder="Email, name, enrollment..."
                        >

                    </div>


                    <!-- Role -->

                    <div class="col-md-2">

                        <label
                            for="role"
                            class="form-label"
                        >
                            Role
                        </label>

                        <select
                            class="form-select"
                            id="role"
                            name="role"
                        >

                            <option value="">
                                All Roles
                            </option>

                            <?php foreach ($roles as $value => $label): ?>

                                <option
                                    value="<?= e($value) ?>"
                                    <?= $roleFilter === $value ? 'selected' : '' ?>
                                >
                                    <?= e($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Status -->

                    <div class="col-md-2">

                        <label
                            for="status"
                            class="form-label"
                        >
                            Status
                        </label>

                        <select
                            class="form-select"
                            id="status"
                            name="status"
                        >

                            <option value="">
                                All Statuses
                            </option>

                            <?php foreach ($statuses as $value => $label): ?>

                                <option
                                    value="<?= e($value) ?>"
                                    <?= $statusFilter === $value ? 'selected' : '' ?>
                                >
                                    <?= e($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Department -->

                    <div class="col-md-3">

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
                        >

                            <option value="">
                                All Departments
                            </option>

                            <?php foreach ($departments as $department): ?>

                                <option
                                    value="<?= (int) $department['department_id'] ?>"
                                    <?= $departmentFilter === (int) $department['department_id']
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


                    <!-- Search button -->

                    <div class="col-md-2">

                        <button
                            type="submit"
                            class="btn btn-warning w-100 fw-bold text-dark"
                            style="height: 38px;"
                        >
                            Search
                        </button>

                    </div>

                </div>


                <div class="mt-3">

                    <a
                        href="<?= BASE_URL ?>/admin/users.php"
                        class="btn btn-sm btn-outline-light"
                    >
                        Clear Filters
                    </a>

                </div>

            </form>

        </div>

    </div>


    <!--
    |--------------------------------------------------------------------------
    | User list
    |--------------------------------------------------------------------------
    -->

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h2 class="h5 mb-0 text-white fw-bold">
                    Users
                </h2>

                <span class="badge bg-secondary text-white">

                    <?= count($users) ?>

                    account<?= count($users) === 1 ? '' : 's' ?>

                </span>

            </div>


            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>

                            <th>
                                ID
                            </th>

                            <th>
                                User
                            </th>

                            <th>
                                Email
                            </th>

                            <th>
                                Role
                            </th>

                            <th>
                                Department
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Created
                            </th>

                            <th class="text-end">
                                Actions
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php if (!$users): ?>

                        <tr>

                            <td
                                colspan="8"
                                class="text-center text-white-50 py-4"
                            >
                                No users found.
                            </td>

                        </tr>


                    <?php else: ?>


                        <?php foreach ($users as $user): ?>

                            <tr>


                                <!-- ID -->

                                <td>
                                    <?= (int) $user['user_id'] ?>
                                </td>


                                <!-- User -->

                                <td>

                                    <?php if ($user['full_name']): ?>

                                        <div class="fw-semibold text-white">
                                            <?= e($user['full_name']) ?>
                                        </div>

                                    <?php else: ?>

                                        <span class="text-white-50">
                                            —
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- Email -->

                                <td>
                                    <?= e($user['email']) ?>
                                </td>


                                <!-- Role -->

                                <td>

                                    <span class="badge bg-warning text-dark fw-bold">

                                        <?= e(
                                            userRoleLabel(
                                                $user['role']
                                            )
                                        ) ?>

                                    </span>

                                </td>


                                <!-- Department -->

                                <td>

                                    <?php if ($user['department_name']): ?>

                                        <?= e(
                                            $user['department_name']
                                        ) ?>

                                    <?php else: ?>

                                        <span class="text-white-50">
                                            College-wide
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- Status -->

                                <td>

                                    <span
                                        class="badge <?= e(
                                            userStatusBadgeClass(
                                                $user['status']
                                            )
                                        ) ?> text-white"
                                    >
                                        <?= e(
                                            ucfirst(
                                                $user['status']
                                            )
                                        ) ?>
                                    </span>

                                </td>


                                <!-- Created -->

                                <td>

                                    <?= e(
                                        $user['created_at']
                                    ) ?>

                                </td>


                                <!-- Actions -->

                                <td class="text-end">

                                    <a
                                        href="<?= BASE_URL ?>/admin/user_edit.php?id=<?= (int) $user['user_id'] ?>"
                                        class="btn btn-sm btn-action-solid mb-1"
                                    >
                                        Edit
                                    </a>


                                    <a
                                        href="<?= BASE_URL ?>/admin/user_reset_password.php?id=<?= (int) $user['user_id'] ?>"
                                        class="btn btn-sm btn-action-solid mb-1"
                                    >
                                        Reset Password
                                    </a>

                                    <a
                                        href="<?= BASE_URL ?>/admin/user_status.php?id=<?= (int)
                                    $user['user_id'] ?>"
                                        class="btn btn-sm btn-action-solid mb-1"
                                    >
                                        <?= $user['status'] === 'active'
                                            ? 'Deactivate'
                                            : 'Activate' ?>
                                    </a>

                                </td>


                            </tr>

                        <?php endforeach; ?>


                    <?php endif; ?>


                    </tbody>

                </table>

            </div>

        </div>

    </div>


</main>


</body>

</html>