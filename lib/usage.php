<?php
/**
 * Valoric — Usage Metering
 * Per-user monthly generation/deployment counters, plan limits.
 * Mirrors lib/usage.ts.
 */

declare(strict_types=1);

const LIMITS = [
    'free' => ['generations' => 3, 'deployments' => 1],
    'pro'  => ['generations' => 50, 'deployments' => 100],
];

function get_usage_row(SQLite3 $db, string $userId, string $month): ?array {
    $stmt = $db->prepare('SELECT * FROM usage WHERE user_id = :uid AND month = :month LIMIT 1');
    $stmt->bindValue(':uid', $userId, SQLITE3_TEXT);
    $stmt->bindValue(':month', $month, SQLITE3_TEXT);
    $res = $stmt->execute();
    return $res->fetchArray(SQLITE3_ASSOC) ?: null;
}

function get_generations_this_month(string $userId): int {
    $db = ValoricDb::connection();
    $row = get_usage_row($db, $userId, current_month());
    return (int) ($row['generations'] ?? 0);
}

function get_user_plan(string $userId): string {
    $db = ValoricDb::connection();
    $stmt = $db->prepare('SELECT plan FROM teams WHERE owner_id = :uid LIMIT 1');
    $stmt->bindValue(':uid', $userId, SQLITE3_TEXT);
    $res = $stmt->execute();
    $team = $res->fetchArray(SQLITE3_ASSOC);
    return ($team && ($team['plan'] ?? '') === 'pro') ? 'pro' : 'free';
}

function get_limits(string $userId): array {
    $plan = get_user_plan($userId);
    return ['plan' => $plan] + LIMITS[$plan];
}

function can_generate(string $userId): array {
    $plan = get_user_plan($userId);
    $limit = LIMITS[$plan]['generations'];
    $used = get_generations_this_month($userId);
    return [
        'allowed' => $used < $limit,
        'used' => $used,
        'limit' => $limit,
        'plan' => $plan,
    ];
}

function record_generation(string $userId): void {
    $db = ValoricDb::connection();
    $month = current_month();
    $existing = get_usage_row($db, $userId, $month);
    if ($existing) {
        $stmt = $db->prepare('UPDATE usage SET generations = generations + 1 WHERE id = :id');
        $stmt->bindValue(':id', $existing['id'], SQLITE3_TEXT);
        $stmt->execute();
    } else {
        $stmt = $db->prepare('INSERT INTO usage (id, user_id, month, generations, deployments) VALUES (:id, :uid, :month, 1, 0)');
        $stmt->bindValue(':id', valoric_id(), SQLITE3_TEXT);
        $stmt->bindValue(':uid', $userId, SQLITE3_TEXT);
        $stmt->bindValue(':month', $month, SQLITE3_TEXT);
        $stmt->execute();
    }
}

function record_deployment(string $userId): void {
    $db = ValoricDb::connection();
    $month = current_month();
    $existing = get_usage_row($db, $userId, $month);
    if ($existing) {
        $stmt = $db->prepare('UPDATE usage SET deployments = deployments + 1 WHERE id = :id');
        $stmt->bindValue(':id', $existing['id'], SQLITE3_TEXT);
        $stmt->execute();
    } else {
        $stmt = $db->prepare('INSERT INTO usage (id, user_id, month, generations, deployments) VALUES (:id, :uid, :month, 0, 1)');
        $stmt->bindValue(':id', valoric_id(), SQLITE3_TEXT);
        $stmt->bindValue(':uid', $userId, SQLITE3_TEXT);
        $stmt->bindValue(':month', $month, SQLITE3_TEXT);
        $stmt->execute();
    }
}
