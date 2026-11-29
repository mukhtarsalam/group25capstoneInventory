<?php
session_start();
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_cons.php';
$errors = [];
$successes = [];
$username = '';
$db = new mysqli($servername, $db_user, $db_password, $database);
$createActions = [
    'create_cat' => ['INSERT INTO menu_cat (category_name) VALUES (?)', ['category_name' => 's'], 'Category created.'],
    'menu' => ['INSERT INTO menu (menu_name, menu_category, food_price) VALUES (?, ?, ?)', ['menu_name' => 's', 'menu_category' => 's', 'food_price' => 'i'], 'Menu created.'],
    'recipe' => ['INSERT INTO recipe (recipe_name, recipe_desc) VALUES (?, ?)', ['recipe_name' => 's', 'recipe_desc' => 's'], 'Recipe created.'],
    'ing_stock' => ['INSERT INTO ingredient_stock (ingredient_name, ing_quantity) VALUES (?, ?)', ['ingredient_name' => 's', 'ing_quantity' => 'i'], 'Ingredient created.'],
];
$isCreate = (bool) array_intersect(array_keys($createActions), array_keys($_POST));
if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'index.php' || $isCreate) {
    inventory_require_user($db);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !inventory_csrf_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('The form has expired. Reload the page and try again.');
}
if (isset($_POST['login_user'])) {
    $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($username === '' || $password === '') {
        $errors[] = 'Username and password are required.';
    } else {
        try {
            $user = inventory_authenticate($db, $username, $password);
            if ($user === null) {
                $errors[] = 'Wrong username/password combination.';
            } else {
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['fullname'] = $user['fullname'];
                redirect_to('dashboard.php');
            }
        } catch (mysqli_sql_exception $error) {
            $errors[] = 'Sign-in is temporarily unavailable.';
        }
    }
}
foreach ($createActions as $action => [$sql, $fields, $message]) {
    if (!isset($_POST[$action])) continue;
    $values = [];
    foreach ($fields as $field => $type) {
        $value = $_POST[$field] ?? null;
        if (!is_string($value) || trim($value) === '') {
            $errors[] = 'Complete all fields.';
            break;
        }
        if ($type === 'i') {
            $value = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
            if ($value === false) {
                $errors[] = 'Price and quantity must be non-negative whole numbers.';
                break;
            }
        }
        $values[] = $value;
    }
    if ($errors) {
        http_response_code(400);
        continue;
    }
    try {
        $query = $db->prepare($sql);
        $query->bind_param(implode('', $fields), ...$values);
        $query->execute();
        $successes[] = $message;
    } catch (mysqli_sql_exception $error) {
        http_response_code(500);
        $errors[] = 'The record could not be saved.';
    }
}
