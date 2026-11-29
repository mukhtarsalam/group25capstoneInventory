<?php
// Shared helpers for the maintenance fixes. These do not certify the rest of the app.

function inventory_csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function inventory_csrf_valid($token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function inventory_positive_id($value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

function inventory_hash_password(string $password): string
{
    // Argon2id preserves long passwords without bcrypt's 72-byte truncation.
    if (!defined('PASSWORD_ARGON2ID')) {
        throw new RuntimeException('This maintenance version requires PHP Argon2id support.');
    }
    return password_hash($password, PASSWORD_ARGON2ID);
}

function inventory_password_matches(string $password, string $stored, ?string $legacyEscaped = null): bool
{
    if (preg_match('/\A[0-9a-f]{32}\z/i', $stored)) {
        // The old application hashed the database-escaped input, not the raw input.
        return hash_equals(strtolower($stored), md5($legacyEscaped ?? $password));
    }
    return password_verify($password, $stored);
}

function inventory_authenticate(mysqli $db, string $username, string $password): ?array
{
    $query = $db->prepare('SELECT * FROM users WHERE username = ? LIMIT 2');
    $query->bind_param('s', $username);
    $query->execute();
    $result = $query->get_result();
    if ($result->num_rows !== 1) {
        return null;
    }
    $user = $result->fetch_assoc();
    $stored = $user['password'];
    if (!inventory_password_matches($password, $stored, $db->real_escape_string($password))) {
        return null;
    }
    if (password_needs_rehash($stored, PASSWORD_ARGON2ID)) {
        $replacement = inventory_hash_password($password);
        $update = $db->prepare('UPDATE users SET password = ? WHERE id = ? AND password = ?');
        $update->bind_param('sis', $replacement, $user['id'], $stored);
        $update->execute();
        if ($update->affected_rows !== 1) {
            return null;
        }
    }
    unset($user['password']);
    return $user;
}

