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


    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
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

            <h1 class="h3 mb-1">
                User Management
            </h1>

            <p class="text-muted mb-0">
                Manage CampusFeed user accounts across the college.
            </p>

        </div>


        <a
            href="<?= BASE_URL ?>/admin/user_create.php"
            class="btn btn-primary"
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
            class="alert alert-success"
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

            <h2 class="h5 mb-3">
                Search and Filter Users
            </h2>


            <form
                method="GET"
                action="<?= BASE_URL ?>/admin/users.php"
            >

                <div class="row g-3">


                    <!-- Search -->

                    <div class="col-md-4">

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
                            placeholder="Email, name, enrollment, alumni code..."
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

                    <div class="col-md-1 d-flex align-items-end">

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Search
                        </button>

                    </div>

                </div>


                <div class="mt-3">

                    <a
                        href="<?= BASE_URL ?>/admin/users.php"
                        class="btn btn-sm btn-outline-secondary"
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

                <h2 class="h5 mb-0">
                    Users
                </h2>

                <span class="badge bg-secondary">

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
                                class="text-center text-muted py-4"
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

                                        <div class="fw-semibold">
                                            <?= e($user['full_name']) ?>
                                        </div>

                                    <?php else: ?>

                                        <span class="text-muted">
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

                                    <span class="badge bg-primary">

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

                                        <span class="text-muted">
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
                                        ) ?>"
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
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Edit
                                    </a>


                                                                       <a
                                        href="<?= BASE_URL ?>/admin/user_reset_password.php?id=<?= (int) $user['user_id'] ?>"
                                        class="btn btn-sm btn-outline-warning"
                                    >
                                        Reset Password
                                    </a>
<a
                                        href="<?= BASE_URL ?>/admin/user_status.php?id=<?= (int)
                                    $user['user_id'] ?>"
                                        class="btn btn-sm <?= $user['status'] === 'active'
                                            ? 'btn-outline-danger'
                                            : 'btn-outline-success' ?>"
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



