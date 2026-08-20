<?php
/**
 * Valoric — Showcase endpoint.
 * GET /api/showcase?slug=...  (or /show/<slug> via router)
 * Serves a deployed app's HTML, or 404.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

$slug = $_GET['slug'] ?? '';
if ($slug === '') {
    http_response_code(404);
    exit('Not found');
}

$registry = new Registry();
$app = $registry->findBySlug($slug);
if (!$app || ($app['status'] ?? '') !== 'deployed') {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo $app['html'];
