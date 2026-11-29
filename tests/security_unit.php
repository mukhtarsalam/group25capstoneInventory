<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/security.php';
function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$password = "a long password with ' quotes and \\ slashes";
$hash = inventory_hash_password($password);
check(password_get_info($hash)['algoName'] === 'argon2id', 'New passwords use Argon2id');
check(inventory_password_matches($password, $hash), 'Modern password verifies');
check(!inventory_password_matches($password . 'x', $hash), 'Wrong password fails');
$long = str_repeat('a', 80);
check(!inventory_password_matches($long . 'b', inventory_hash_password($long)), 'Long passwords are not truncated');
check(inventory_password_matches('legacy', md5('legacy')), 'Legacy hash still verifies');
check(!inventory_password_matches('wrong', md5('legacy')), 'Wrong legacy password fails');
check(!inventory_password_matches('plain', 'plain'), 'Plaintext storage is not accepted');
$_SESSION = [];
check(!inventory_csrf_valid(''), 'Missing session token fails');
$token = inventory_csrf_token();
check(preg_match('/\A[0-9a-f]{64}\z/', $token) === 1, 'Token has random bytes');
check(inventory_csrf_token() === $token, 'Forms in the same session stay valid');
check(inventory_csrf_valid($token), 'Matching token passes');
foreach ([null, [], '', str_repeat('0', 64)] as $bad) check(!inventory_csrf_valid($bad), 'Invalid token fails');
foreach ([null, [], '1 OR 1=1', '-1', '0', '1.5', '99999999999999999999999'] as $bad) check(inventory_positive_id($bad) === null, 'Invalid ID fails');
check(inventory_positive_id('12') === 12, 'Positive ID accepted');
echo "Password, CSRF and input regression tests passed.\n";
