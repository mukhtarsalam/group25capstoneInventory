<?php
require_once __DIR__ . '/security.php';

function logged_in(): bool
{
    return inventory_positive_id($_SESSION['user_id'] ?? null) !== null
        && is_string($_SESSION['username'] ?? null);
}

function redirect_to(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function inventory_html($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function inventory_require_user(mysqli $db): void
{
    $valid = false;
    if (logged_in()) {
        $query = $db->prepare('SELECT id FROM users WHERE id = ?');
        $query->bind_param('i', $_SESSION['user_id']);
        $query->execute();
        $valid = $query->get_result()->num_rows === 1;
    }
    if (!$valid) {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            http_response_code(401);
            exit('Sign in before changing records.');
        }
        redirect_to('index.php');
    }
}

function inventory_mutation_form(string $action, int $id, string $label): string
{
    return '<form method="post" action="' . inventory_html($action) . '" class="record-action">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="csrf_token" value="' . inventory_html(inventory_csrf_token()) . '">'
        . '<button type="submit">' . inventory_html($label) . '</button></form>';
}
