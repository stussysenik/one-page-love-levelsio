<?php
/** GET /api/me → current user or 401. */
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';

$uid = current_user_id();
if (!$uid) json_response(['error' => 'Not authenticated.'], 401);
$reg = new Registry();
$user = $reg->get_user($uid);
if (!$user) json_response(['error' => 'Not authenticated.'], 401);

json_response([
    'id' => $user['id'],
    'email' => $user['email'],
    'name' => $user['name'],
    'plan' => $user['plan'] ?? 'free',
    'teamId' => $user['team_id'] ?? null,
]);
