<?php
// Simulated login for a school/demo project. NOT safe for a real website.
const ADMIN_USERNAME = 'admin';
const ADMIN_PASSWORD = 'demo1234';

session_start();
require __DIR__ . '/../../includes/db.php';
require __DIR__ . '/../../includes/functions.php';

// A secret value in every admin form, so other websites cannot submit them.
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function require_login(): void
{
    if (empty($_SESSION['is_admin'])) {
        header('Location: login.php');
        exit;
    }
}

// Stops a POST request that does not have the right secret value.
function check_csrf(): void
{
    if (($_POST['csrf'] ?? '') !== $_SESSION['csrf']) {
        http_response_code(403);
        exit('This form expired. Go back, refresh the page and try again.');
    }
}

function post_text(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Saves a message, then reloads the page (so refresh does not repeat the action).
function redirect_with(string $page, string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [$type, $message];
    header('Location: ' . $page);
    exit;
}
