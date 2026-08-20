<?php
/** GET /api/usage → {used, limit, plan, deployments}. */
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';

$uid = current_user_id();
if (!$uid) json_response(['error' => 'Not authenticated.'], 401);

$check = can_generate($uid);
$reg = new Registry();

// Real deployment count for this month.
$db = ValoricDb::connection();
$stmt = $db->prepare('SELECT deployments FROM usage WHERE user_id = :uid AND month = :month LIMIT 1');
$stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
$stmt->bindValue(':month', current_month(), SQLITE3_TEXT);
$res = $stmt->execute();
$usageRow = $res->fetchArray(SQLITE3_ASSOC);

json_response([
    'used' => $check['used'],
    'limit' => $check['limit'],
    'plan' => $check['plan'],
    'deployments' => (int) ($usageRow['deployments'] ?? 0),
    'totalApps' => count($reg->listByUser($uid, 1000)),
]);
