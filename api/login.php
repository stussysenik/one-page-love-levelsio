<?php
/**
 * Valoric — Login endpoint. POST /api/login → {ok, redirect} | {error}
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

$body = json_decode(file_get_contents('php://input') ?? '{}', true);
$email = trim($body['email'] ?? '');
$password = $body['password'] ?? '';

$result = login_user($email, $password);
if ($result['ok']) {
    $redirect = $body['callbackUrl'] ?? '/tool';
    json_response(['ok' => true, 'redirect' => $redirect]);
}
json_response(['error' => $result['error']], 401);
