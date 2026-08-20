<?php
$pageTitle = 'Dashboard';
$bodyClasses = 'studio-shell';

$user = require_user();
$registry = new Registry();
$apps = $registry->listByUser($user['id'], 100);
$usage = can_generate($user['id']);

function status_label(string $s): string {
    return match($s) {
        'deployed' => 'Deployed',
        'archived' => 'Archived',
        default => 'Draft',
    };
}
function status_class(string $s): string {
    return 'app-status--' . $s;
}
?>
<header class="studio-nav">
    <a href="/" class="studio-brand"><span>V</span> valoric</a>
    <div class="studio-nav-actions">
        <span class="dashboard-plan-badge" x-text="'<?= e($user['plan']) ?> plan'"><?= e(ucfirst($user['plan'])) ?> plan</span>
        <a href="/tool" class="studio-nav-meta">Studio ↗</a>
        <a href="/settings" class="studio-nav-meta">Settings</a>
        <a href="/logout" class="studio-nav-meta">Sign out</a>
    </div>
</header>

<section class="dashboard-content">
    <div class="dashboard-header">
        <div>
            <p class="studio-eyebrow">Your pages</p>
            <h1>Generated<br><em>landing pages.</em></h1>
        </div>
        <div class="dashboard-usage">
            <span class="usage-count"><?= (int)$usage['used'] ?> / <?= (int)$usage['limit'] ?></span>
            <span class="usage-label">Generations this month</span>
            <?php if ($usage['plan'] === 'free'): ?>
                <a href="/settings" class="usage-upgrade">Upgrade →</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($apps)): ?>
        <div class="dashboard-empty">
            <p class="empty-index">00</p>
            <h2>No pages yet.<br><em>Generate your first.</em></h2>
            <p class="dashboard-empty-desc">Write a brief in the studio and six production-ready landing pages appear instantly.</p>
            <a href="/tool" class="button button-primary">Open the studio →</a>
        </div>
    <?php else: ?>
        <div class="app-grid">
            <?php foreach ($apps as $app): ?>
                <article class="app-card">
                    <div class="app-card-header">
                        <span class="app-status <?= status_class($app['status']) ?>"><?= status_label($app['status']) ?></span>
                        <span class="app-date"><?= e(date('M j, Y', (int)$app['created_at'] / 1000)) ?></span>
                    </div>
                    <p class="app-brief"><?= e($app['brief']) ?></p>
                    <div class="app-card-actions">
                        <?php if ($app['status'] === 'deployed' && $app['slug']): ?>
                            <a class="app-action" href="/show/<?= e($app['slug']) ?>" target="_blank">View live ↗</a>
                        <?php else: ?>
                            <a class="app-action" href="/tool">Deploy →</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
