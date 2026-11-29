<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db_cons.php';
if ($database !== 'inventory_test') throw new RuntimeException('Use the disposable inventory_test database only.');
$db = new mysqli($servername, $db_user, $db_password);
$db->query('CREATE DATABASE IF NOT EXISTS inventory_test');
$db->select_db('inventory_test');
foreach (['ingredient_stock', 'menu', 'menu_cat', 'orders', 'recipe', 'users'] as $table) {
    $db->query("DROP TABLE IF EXISTS $table");
}
$db->multi_query(file_get_contents(__DIR__ . '/../schema.sql'));
do {
    $result = $db->store_result();
    if ($result) $result->free();
} while ($db->more_results() && $db->next_result());
$password = "legacy'password\\value";
$hash = md5($db->real_escape_string($password));
$query = $db->prepare('INSERT INTO users (id, fullname, username, password) VALUES (1, ?, ?, ?)');
$fullname = 'Test Staff'; $username = 'staff';
$query->bind_param('sss', $fullname, $username, $hash); $query->execute();
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
check(inventory_authenticate($db, 'staff', 'wrong') === null, 'Wrong password rejected');
check(strlen($db->query('SELECT password FROM users WHERE id = 1')->fetch_assoc()['password']) === 32, 'Failed login did not upgrade the hash');
check(inventory_authenticate($db, 'staff', $password)['id'] === 1, 'Legacy escaped password works');
$modern = $db->query('SELECT password FROM users WHERE id = 1')->fetch_assoc()['password'];
check(password_verify($password, $modern), 'Successful legacy login upgrades storage');
check(inventory_authenticate($db, 'staff', $password)['id'] === 1, 'Upgraded login works');
check(inventory_authenticate($db, "staff' OR 1=1 --", $password) === null, 'Username injection rejected');
$db->query("INSERT INTO menu_cat (category_name) VALUES ('Test category')");
$db->query("INSERT INTO menu (id, menu_name, menu_category, food_price) VALUES (1, 'Test menu', 'Test category', 100), (2, '<script>alert(1)</script>', 'Test category', 200)");
$db->query("INSERT INTO ingredient_stock (id, ingredient_name, ing_quantity) VALUES (1, 'First ingredient', 3), (2, 'Second ingredient', 5)");
$db->query("INSERT INTO recipe (id, recipe_name, recipe_desc) VALUES (1, 'First recipe', 'Fixture'), (2, 'Second recipe', 'Fixture')");
$db->query("INSERT INTO orders (id, customer_id, customer_name, customer_email, customer_address, customer_number, order_date, order_time, order_status, customer_order) VALUES
    (1, 1, 'Test Customer', 'one@example.invalid', 'Fixture', '000', '2026-11-29', '12:00:00', 'pending', 'Test order'),
    (2, 2, 'Test Customer', 'two@example.invalid', 'Fixture', '000', '2026-11-29', '12:00:00', 'approved', 'Test order'),
    (3, 3, 'Test Customer', 'three@example.invalid', 'Fixture', '000', '2026-11-29', '12:00:00', 'pending', 'Test order')");
echo "Database schema, authentication and legacy migration tests passed.\n";
