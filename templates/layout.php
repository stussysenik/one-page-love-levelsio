<?php
/**
 * Valoric — Base layout shell (yield pattern).
 * Expects $content (string) and optional $pageTitle / $bodyClasses.
 */
$pageTitle = $pageTitle ?? null;
$bodyClasses = $bodyClasses ?? '';
$user = null;
$uid = current_user_id();
if ($uid) {
    $reg = new Registry();
    $u = $reg->get_user($uid);
    $user = $u ? ['email' => $u['email'], 'name' => $u['name'], 'plan' => $u['plan'] ?? 'free'] : null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= $pageTitle ? e($pageTitle) . ' · ' : '' ?>Valoric — Landing pages in seconds</title>
    <meta name="description" content="Describe what you're building. Get six production-quality landing pages back. Each one meets the quality bar." />
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>V</text></svg>" />
    <link rel="stylesheet" href="/css/globals.css" />
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/htmx.org@2.0.4"></script>
</head>
<body class="<?= e($bodyClasses) ?>">
    <?= $content ?>
</body>
</html>
