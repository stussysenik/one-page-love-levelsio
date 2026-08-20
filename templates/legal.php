<?php
$pageTitle = $page === 'privacy' ? 'Privacy policy' : 'Terms of service';
$bodyClasses = 'studio-shell';

$privacy = [
    ['Purpose', 'Valoric ("we", "us") operates the landing-page generation service at valoric.app. This policy explains how we handle your information.'],
    ['Information we collect', 'Account details (email, name), the briefs you write, and the pages we generate on your behalf. Payment handling is processed by Stripe — we never see your full card number.'],
    ['How we use it', 'To operate and improve the service, enforce usage limits, authenticate you, and send transactional emails. We do not sell your data or train models on your briefs.'],
    ['Data storage', 'Your data is stored in secure databases. Generated pages you deploy are public at the URL you choose.'],
    ['Your rights', 'You can export or delete your pages at any time from your dashboard. Contact support to delete your account.'],
    ['Contact', 'Questions? Reach us at hello@valoric.app.'],
];

$terms = [
    ['Agreement', 'By accessing Valoric you agree to these terms. If you disagree, please do not use the service.'],
    ['Service', 'Valoric generates landing-page drafts via AI based on briefs you provide. You retain ownership of the output you create.'],
    ['Acceptable use', 'Don\'t use the service to generate deceptive, illegal, or infringing content. We may suspend accounts that violate this.'],
    ['Accounts & limits', 'Free accounts are limited to 3 generations/month. Paid plans unlock higher limits. You\'re responsible for safeguarding your credentials.'],
    ['Payment', 'Paid plans are billed via Stripe on a subscription basis. You can cancel any time; access continues through the paid period.'],
    ['Liability', 'The service is provided "as is" to the extent permitted by law. We aggregate the generation pipeline but make no guarantee about any specific output.'],
];

$sections = $page === 'privacy' ? $privacy : $terms;
?>
<header class="studio-nav">
    <a href="/" class="studio-brand"><span>V</span> valoric</a>
    <a href="/" class="studio-exit">← Back to home</a>
</header>

<section class="legal-content">
    <p class="studio-eyebrow"><?= e($page === 'privacy' ? 'Privacy' : 'Legal') ?></p>
    <h1><?= e($page === 'privacy' ? 'Privacy<br><em>policy.</em>' : 'Terms of<br><em>service.</em>') ?></h1>
    <p class="studio-nav-meta" style="text-transform:none;letter-spacing:0">Last updated <?= date('F j, Y') ?></p>

    <div class="legal-body">
        <?php foreach ($sections as [$title, $body]): ?>
            <h2><?= e($title) ?></h2>
            <p><?= e($body) ?></p>
        <?php endforeach; ?>
    </div>
</section>
