<?php

/*
|--------------------------------------------------------------------------
| CampusFeed - CRUD Helper Functions
|--------------------------------------------------------------------------
|
| Shared database helper functions for simple Create, Read, Update and
| Delete operations.
|
| IMPORTANT:
| - These functions use PDO prepared statements.
| - The $pdo connection must already be available.
| - Table and column names cannot be bound as PDO parameters, so they are
|   validated before being placed into SQL.
| - Business rules and authorization must remain in the calling page.
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| Validate SQL Identifier
|--------------------------------------------------------------------------
|
| Used for table names and column names.
|
| Example of valid identifiers:
|   STUDENTS
|   student_id
|   feedback_form_id
|
| This prevents arbitrary SQL from being injected through identifiers.
|--------------------------------------------------------------------------
*/

function crudValidateIdentifier($identifier)
{
    if (!is_string($identifier) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
        throw new InvalidArgumentException('Invalid database identifier.');
    }

    return $identifier;
}


/*
|--------------------------------------------------------------------------
| Find One Record
|--------------------------------------------------------------------------
|
| Returns one matching row as an associative array.
|
| Example:
|
| $student = crudFind(
|     $pdo,
|     'STUDENTS',
|     ['student_id' => 1]
| );
|--------------------------------------------------------------------------
*/

function crudFind(PDO $pdo, $table, array $where)
{
    $table = crudValidateIdentifier($table);

    if (empty($where)) {
        throw new InvalidArgumentException('crudFind() requires at least one condition.');
    }

    $conditions = [];
    $params = [];

    foreach ($where as $column => $value) {
        $column = crudValidateIdentifier($column);

        $placeholder = ':where_' . count($params);

        if ($value === null) {
            $conditions[] = "`{$column}` IS NULL";
        } else {
            $conditions[] = "`{$column}` = {$placeholder}";
            $params[$placeholder] = $value;
        }
    }

    $sql = "
        SELECT *
        FROM `{$table}`
        WHERE " . implode(' AND ', $conditions) . "
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}


/*
|--------------------------------------------------------------------------
| Find All Records
|--------------------------------------------------------------------------
|
| Returns multiple rows.
|
| Optional:
| - where conditions
| - order by
| - limit
| - offset
|
| Example:
|
| $students = crudFindAll(
|     $pdo,
|     'STUDENTS',
|     ['status' => 'active'],
|     'full_name ASC'
| );
|--------------------------------------------------------------------------
*/

function crudFindAll(
    PDO $pdo,
    $table,
    array $where = [],
    $orderBy = '',
    $limit = null,
    $offset = null
) {
    $table = crudValidateIdentifier($table);

    $conditions = [];
    $params = [];

    foreach ($where as $column => $value) {
        $column = crudValidateIdentifier($column);

        $placeholder = ':where_' . count($params);

        if ($value === null) {
            $conditions[] = "`{$column}` IS NULL";
        } else {
            $conditions[] = "`{$column}` = {$placeholder}";
            $params[$placeholder] = $value;
        }
    }

    $sql = "SELECT * FROM `{$table}`";

    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    /*
    |--------------------------------------------------------------------------
    | ORDER BY
    |--------------------------------------------------------------------------
    |
    | ORDER BY cannot safely use normal PDO placeholders.
    |
    | Therefore only a validated identifier plus optional ASC/DESC is allowed.
    |
    | Examples:
    |   full_name ASC
    |   created_at DESC
    |--------------------------------------------------------------------------
    */

    if ($orderBy !== '') {
        if (
            !preg_match(
                '/^([A-Za-z_][A-Za-z0-9_]*)(?:\s+(ASC|DESC))?$/i',
                $orderBy,
                $matches
            )
        ) {
            throw new InvalidArgumentException('Invalid ORDER BY value.');
        }

        $orderColumn = crudValidateIdentifier($matches[1]);
        $direction = isset($matches[2])
            ? strtoupper($matches[2])
            : 'ASC';

        $sql .= " ORDER BY `{$orderColumn}` {$direction}";
    }

    if ($limit !== null) {
        if (!is_int($limit) || $limit < 1) {
            throw new InvalidArgumentException('Invalid LIMIT value.');
        }

        $sql .= " LIMIT {$limit}";

        if ($offset !== null) {
            if (!is_int($offset) || $offset < 0) {
                throw new InvalidArgumentException('Invalid OFFSET value.');
            }

            $sql .= " OFFSET {$offset}";
        }
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| Count Records
|--------------------------------------------------------------------------
|
| Returns the number of matching rows.
|
| Example:
|
| $activeStudents = crudCount(
|     $pdo,
|     'STUDENTS',
|     ['status' => 'active']
| );
|--------------------------------------------------------------------------
*/

function crudCount(PDO $pdo, $table, array $where = [])
{
    $table = crudValidateIdentifier($table);

    $conditions = [];
    $params = [];

    foreach ($where as $column => $value) {
        $column = crudValidateIdentifier($column);

        $placeholder = ':where_' . count($params);

        if ($value === null) {
            $conditions[] = "`{$column}` IS NULL";
        } else {
            $conditions[] = "`{$column}` = {$placeholder}";
            $params[$placeholder] = $value;
        }
    }

    $sql = "SELECT COUNT(*) FROM `{$table}`";

    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}


/*
|--------------------------------------------------------------------------
| Check Whether Record Exists
|--------------------------------------------------------------------------
|
| Returns true when at least one matching record exists.
|
| Example:
|
| if (crudExists($pdo, 'USERS', ['email' => $email])) {
|     // Email already exists.
| }
|--------------------------------------------------------------------------
*/

function crudExists(PDO $pdo, $table, array $where)
{
    return crudCount($pdo, $table, $where) > 0;
}


/*
|--------------------------------------------------------------------------
| Insert Record
|--------------------------------------------------------------------------
|
| Inserts one row and returns the new AUTO_INCREMENT ID.
|
| Example:
|
| $studentId = crudInsert(
|     $pdo,
|     'STUDENTS',
|     [
|         'enrollment_no' => '24CM012',
|         'full_name' => 'Lakshya'
|     ]
| );
|--------------------------------------------------------------------------
*/

function crudInsert(PDO $pdo, $table, array $data)
{
    $table = crudValidateIdentifier($table);

    if (empty($data)) {
        throw new InvalidArgumentException('crudInsert() requires data.');
    }

    $columns = [];
    $placeholders = [];
    $params = [];

    foreach ($data as $column => $value) {
        $column = crudValidateIdentifier($column);

        $placeholder = ':insert_' . count($params);

        $columns[] = "`{$column}`";
        $placeholders[] = $placeholder;
        $params[$placeholder] = $value;
    }

    $sql = "
        INSERT INTO `{$table}`
        (" . implode(', ', $columns) . ")
        VALUES
        (" . implode(', ', $placeholders) . ")
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $pdo->lastInsertId();
}


/*
|--------------------------------------------------------------------------
| Update Records
|--------------------------------------------------------------------------
|
| Updates rows matching the supplied WHERE conditions.
|
| Returns the number of affected rows.
|
| Example:
|
| $affected = crudUpdate(
|     $pdo,
|     'STUDENTS',
|     ['status' => 'inactive'],
|     ['student_id' => 5]
| );
|--------------------------------------------------------------------------
*/

function crudUpdate(PDO $pdo, $table, array $data, array $where)
{
    $table = crudValidateIdentifier($table);

    if (empty($data)) {
        throw new InvalidArgumentException('crudUpdate() requires data.');
    }

    if (empty($where)) {
        throw new InvalidArgumentException(
            'crudUpdate() requires at least one WHERE condition.'
        );
    }

    $setParts = [];
    $whereParts = [];
    $params = [];

    foreach ($data as $column => $value) {
        $column = crudValidateIdentifier($column);

        $placeholder = ':set_' . count($params);

        if ($value === null) {
            $setParts[] = "`{$column}` = NULL";
        } else {
            $setParts[] = "`{$column}` = {$placeholder}";
            $params[$placeholder] = $value;
        }
    }

    foreach ($where as $column => $value) {
        $column = crudValidateIdentifier($column);

        $placeholder = ':where_' . count($params);

        if ($value === null) {
            $whereParts[] = "`{$column}` IS NULL";
        } else {
            $whereParts[] = "`{$column}` = {$placeholder}";
            $params[$placeholder] = $value;
        }
    }

    $sql = "
        UPDATE `{$table}`
        SET " . implode(', ', $setParts) . "
        WHERE " . implode(' AND ', $whereParts);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->rowCount();
}


/*
|--------------------------------------------------------------------------
| Delete Records
|--------------------------------------------------------------------------
|
| Deletes rows matching the supplied WHERE conditions.
|
| A WHERE condition is mandatory so that accidental "DELETE everything"
| operations are prevented.
|
| Returns the number of deleted rows.
|--------------------------------------------------------------------------
*/

function crudDelete(PDO $pdo, $table, array $where)
{
    $table = crudValidateIdentifier($table);

    if (empty($where)) {
        throw new InvalidArgumentException(
            'crudDelete() requires at least one WHERE condition.'
        );
    }

    $whereParts = [];
    $params = [];

    foreach ($where as $column => $value) {
        $column = crudValidateIdentifier($column);

        $placeholder = ':where_' . count($params);

        if ($value === null) {
            $whereParts[] = "`{$column}` IS NULL";
        } else {
            $whereParts[] = "`{$column}` = {$placeholder}";
            $params[$placeholder] = $value;
        }
    }

    $sql = "
        DELETE FROM `{$table}`
        WHERE " . implode(' AND ', $whereParts);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->rowCount();
}
