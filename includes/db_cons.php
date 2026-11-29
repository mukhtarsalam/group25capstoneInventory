<?php
// Configure the local or deployed environment; do not commit credentials.
$servername = getenv('INVENTORY_DB_HOST') ?: '127.0.0.1';
$db_user = getenv('INVENTORY_DB_USER');
$db_password = getenv('INVENTORY_DB_PASSWORD');
$database = getenv('INVENTORY_DB_NAME');
if ($db_user === false || $db_password === false || !$database) {
    throw new RuntimeException('Set INVENTORY_DB_USER, INVENTORY_DB_PASSWORD and INVENTORY_DB_NAME.');
}
ini_set('mysqli.default_port', getenv('INVENTORY_DB_PORT') ?: '3306');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
