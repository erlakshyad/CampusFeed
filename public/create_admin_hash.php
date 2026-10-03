<?php

/*
|--------------------------------------------------------------------------
| CampusFeed - Admin Password Hash Generator
|--------------------------------------------------------------------------
|
| Development/setup utility.
|
| This script generates a password_hash() value that can be stored in
| the USERS.password_hash column.
|
| IMPORTANT:
| - Do not store plain-text passwords in the database.
| - Do not commit real passwords or generated hashes to source control.
| - Remove or protect this utility before production deployment.
|--------------------------------------------------------------------------
*/

$password = $argv[1] ?? '';

if ($password === '') {
    fwrite(
        STDERR,
        "Usage: /opt/lampp/bin/php public/create_admin_hash.php \"YourPassword\"\n"
    );
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

if ($hash === false) {
    fwrite(STDERR, "Failed to generate password hash.\n");
    exit(1);
}

echo "Password hash:\n";
echo $hash . PHP_EOL;