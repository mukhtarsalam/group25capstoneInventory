<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db_cons.php';
$username = $argv[1] ?? '';
$fullname = $argv[2] ?? '';
$password = getenv('INVENTORY_NEW_PASSWORD');
if ($username === '' || $fullname === '' || $password === false || $password === '') {
    fwrite(STDERR, "Set INVENTORY_NEW_PASSWORD, then run: php scripts/create_user.php username 'Full Name'\n");
    exit(1);
}
try {
    $db = new mysqli($servername, $db_user, $db_password, $database);
    $hash = inventory_hash_password($password);
    $query = $db->prepare('INSERT INTO users (username, fullname, password) VALUES (?, ?, ?)');
    $query->bind_param('sss', $username, $fullname, $hash);
    $query->execute();
    echo "Local account created.\n";
} catch (mysqli_sql_exception $error) {
    fwrite(STDERR, "Could not create account. Check the local configuration and whether the username already exists.\n");
    exit(1);
}
