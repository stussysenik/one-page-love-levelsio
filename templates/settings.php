<?php
$pageTitle = 'Settings';
$bodyClasses = 'studio-shell';

$user = require_user();
$usage = can_generate($user['id']);
?>
<header class="studio-nav">
    <a href="/" class="studio-brand"><span>V</span> valoric</a>
    <div class="studio-nav-actions">
        <a href="/dashboard" class="studio-nav-meta">Dashboard</a>
        <a href="/tool" class="studio-nav-meta">Studio ↗</a>
        <a href="/logout" class="studio-nav-meta">Sign out</a>
    </div>
</header>

<section class="settings-content">
    <div class="settings-header">
        <p class="studio-eyebrow">Settings</p>
        <h1>Account<br><em>details.</em></h1>
    </div>

    <div class="settings-section">
        <h2>Profile</h2>
        <p>The basics — used across your workspace.</p>
        <div class="settings-row">
            <div>
                <div class="settings-label">Name</div>
                <div class="settings-value"><?= e($user['name'] ?: '—') ?></div>
            </div>
        </div>
        <div class="settings-row" style="margin-top:18px">
            <div>
                <div class="settings-label">Email</div>
                <div class="settings-value"><?= e($user['email']) ?></div>
            </div>
        </div>
    </div>

    <div class="settings-section">
        <h2>Plan &amp; usage</h2>
        <p>Your current tier and this month's generation count.</p>
        <div class="settings-row">
            <div>
                <div class="settings-label">Plan</div>
                <div class="settings-value"><?= e(ucfirst($usage['plan'])) ?></div>
            </div>
            <?php if ($usage['plan'] === 'free'): ?>
                <a href="/" class="button button-secondary">Upgrade to Pro →</a>
            <?php endif; ?>
        </div>
        <div class="settings-row" style="margin-top:18px">
            <div>
                <div class="settings-label">Generations this month</div>
                <div class="settings-value"><?= (int)$usage['used'] ?> / <?= (int)$usage['limit'] ?></div>
            </div>
        </div>
    </div>
</section>
