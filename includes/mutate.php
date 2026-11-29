<?php
// Called only by the fixed endpoint wrappers below, never with a table from input.
if (!isset($inventoryAction) || !in_array($inventoryAction, ['menu', 'order', 'recipe', 'stock', 'approve'], true)) {
    http_response_code(404);
    exit;
}
session_start();
require_once __DIR__ . '/functions.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the form to change a record.');
}
if (!logged_in()) {
    http_response_code(401);
    exit('Sign in before changing records.');
}
if (!inventory_csrf_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('The form has expired. Reload the page and try again.');
}
$id = inventory_positive_id($_POST['id'] ?? null);
if ($id === null) {
    http_response_code(400);
    exit('A valid record ID is required.');
}
require_once __DIR__ . '/db_cons.php';
try {
    $db = new mysqli($servername, $db_user, $db_password, $database);
    inventory_require_user($db);
    $actions = [
        'menu' => ['DELETE FROM menu WHERE id = ?', 'menu.php'],
        'order' => ['DELETE FROM orders WHERE id = ?', 'purchase_orders.php'],
        'recipe' => ['DELETE FROM recipe WHERE id = ?', 'all_recipe.php'],
        'stock' => ['DELETE FROM ingredient_stock WHERE id = ?', 'ingredient_stock.php'],
        'approve' => ["UPDATE orders SET order_status = 'approved' WHERE id = ? AND order_status = 'pending'", 'purchase_orders.php'],
    ];
    if (!isset($actions[$inventoryAction ?? ''])) {
        throw new RuntimeException('Unknown internal action.');
    }
    [$sql, $destination] = $actions[$inventoryAction];
    $query = $db->prepare($sql);
    $query->bind_param('i', $id);
    $query->execute();
    if ($query->affected_rows !== 1) {
        http_response_code(404);
        exit('The record was not found or cannot be changed.');
    }
    redirect_to($destination);
} catch (mysqli_sql_exception $error) {
    http_response_code(500);
    exit('The record could not be changed.');
}
