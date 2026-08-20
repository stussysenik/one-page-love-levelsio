<?php
/**
 * Valoric — Deploy endpoint.
 * POST /api/deploy {appId, slug?} → {url, slug}
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

$uid = current_user_id();
if (!$uid) {
    json_response(['error' => 'Sign in to deploy.'], 401);
}

$body = json_decode(file_get_contents('php://input') ?? '{}', true);
$appId = $body['appId'] ?? '';
$requestedSlug = trim($body['slug'] ?? '');

if (!$appId) {
    json_response(['error' => 'appId is required.'], 400);
}

$registry = new Registry();
$app = $registry->get($appId);
if (!$app) {
    json_response(['error' => 'App not found.'], 404);
}
if ($app['user_id'] !== $uid) {
    json_response(['error' => 'Not authorized.'], 403);
}

// Determine slug.
if ($requestedSlug !== '') {
    if (!preg_match('/^[a-z0-9-]{3,64}$/', $requestedSlug)) {
        json_response(['error' => 'Slug must be 3-64 characters: lowercase letters, numbers, and hyphens only.'], 400);
    }
    $slug = $requestedSlug;
} else {
    $slug = generate_slug($app['brief']);
}

// Ensure uniqueness.
$existing = $registry->findBySlug($slug);
if ($existing && $existing['id'] !== $appId) {
    $slug = $slug . '-' . substr(valoric_id(), 0, 4);
}

$baseUrl = DEPLOY_BASE_URL;
$deployedUrl = $baseUrl . '/show/' . $slug;

$db = ValoricDb::connection();
$stmt = $db->prepare('UPDATE apps SET slug = :slug, status = :status, deployed_url = :url, updated_at = :ua WHERE id = :id');
$stmt->bindValue(':slug', $slug, SQLITE3_TEXT);
$stmt->bindValue(':status', 'deployed', SQLITE3_TEXT);
$stmt->bindValue(':url', $deployedUrl, SQLITE3_TEXT);
$stmt->bindValue(':ua', (int)(microtime(true) * 1000), SQLITE3_INTEGER);
$stmt->bindValue(':id', $appId, SQLITE3_TEXT);
$stmt->execute();

record_deployment($uid);

json_response(['url' => $deployedUrl, 'slug' => $slug]);

function generate_slug(string $brief): string {
    $base = strtolower($brief);
    $base = preg_replace('/[^a-z0-9\s-]/', '', $base);
    $base = preg_replace('/\s+/', '-', $base) ?? '';
    $base = preg_replace('/-+/', '-', $base) ?? '';
    $base = trim($base, '-');
    $base = substr($base, 0, 40);
    return $base ?: ('page-' . substr(valoric_id(), 0, 6));
}
