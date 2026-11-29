<?php
session_start();
require_once __DIR__ . '/includes/functions.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (!inventory_csrf_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('The form has expired.');
}
$_SESSION = [];
session_destroy();
redirect_to('index.php');
