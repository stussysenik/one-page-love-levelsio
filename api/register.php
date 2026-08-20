<?php
/**
 * Valoric — Registration endpoint. POST /api/register → {ok} | {error}
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

$body = json_decode(file_get_contents('php://input') ?? '{}', true);
$email = trim($body['email'] ?? '');
$password = $body['password'] ?? '';
$name = trim($body['name'] ?? '');

$result = register_user($email, $password, $name ?: null);
if ($result['ok']) {
    json_response(['ok' => true]);
}
json_response(['error' => $result['error']], 400);
