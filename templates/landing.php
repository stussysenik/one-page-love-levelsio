<?php
$pageTitle = 'Valoric';
$bodyClasses = 'site-shell';

// Showcase items. In production these pull from the registry; here we seed
// the three directions the golem prompt defines, with a placeholder iframe.
$showcase = [
    ['slug' => 'classic-saas', 'name' => 'Classic SaaS', 'note' => 'One clear idea. Zero noise.', 'color' => 'coral'],
    ['slug' => 'problem-solution', 'name' => 'Problem/Solution', 'note' => 'Make the cost of inaction obvious.', 'color' => 'blue'],
    ['slug' => 'story-driven', 'name' => 'Story-driven', 'note' => 'Turn the product into a point of view.', 'color' => 'purple'],
];
$steps = [
    ['01', 'Describe', 'What are you building? Who is it for? What should visitors do?'],
    ['02', 'Generate', 'Six distinct landing pages appear simultaneously — each a different angle on your brief.'],
    ['03', 'Choose', 'Compare, pick a direction, deploy to a custom URL. Own the HTML.'],
];
?>
<main class="site-shell">
    <nav class="nav container" aria-label="Primary">
        <a href="/" class="wordmark"><span class="wordmark-mark">V</span> valoric</a>
        <div class="nav-links">
            <a href="#how">How it works</a>
            <a href="#work">Examples</a>
            <a href="#pricing">Pricing</a>
            <?php if ($user): ?>
                <a href="/tool" class="nav-secondary">Studio</a>
                <a href="/dashboard" class="nav-secondary">Dashboard</a>
                <a href="/logout" class="nav-secondary">Sign out</a>
            <?php else: ?>
                <a href="/login" class="nav-secondary">Sign in</a>
                <a href="/tool" class="nav-cta">Start generating <span>↗</span></a>
            <?php endif; ?>
        </div>
    </nav>

    <section class="hero container">
        <div class="hero-copy">
            <p class="eyebrow"><span class="status-dot"></span> Landing pages in seconds, not weeks</p>
            <h1>Describe what you're building.<br><em>Get six landing pages back.</em></h1>
            <p class="hero-lede">
                Valoric generates six distinct, production-ready landing pages from your brief.
                Each one meets quality standards. All of them yours to deploy.
            </p>
            <div class="hero-actions">
                <a href="/tool" class="button button-primary">Generate your first page <span>→</span></a>
                <a href="#work" class="text-link">See examples <span>↓</span></a>
            </div>
            <div class="hero-meta">
                <span>✦ No credit card to try</span>
                <span>⌁ 3 free generations</span>
                <span>↗ Deploy to your domain</span>
            </div>
        </div>
        <div class="hero-art" aria-label="Valoric studio preview">
            <div class="art-topline"><span>VALORIC / STUDIO</span><span>● LIVE</span></div>
            <div class="art-grid-lines"></div>
            <div class="art-copy">
                <span class="art-kicker">Brief</span>
                <strong>An AI writing coach<br><i>for technical teams.</i></strong>
                <span class="art-arrow">↗</span>
            </div>
            <div class="art-note">OUTPUT / 001<br><b>Six directions.<br>One deployable page.</b></div>
            <div class="art-footer"><span>01 — 06</span><span>GENERATED IN 12s</span></div>
        </div>
    </section>

    <section class="how-section" id="how">
        <div class="container">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">How it works</p>
                    <h2>Three steps.<br><em>No design skills required.</em></h2>
                </div>
                <p>The entire loop — brief to deployed page — takes less than a minute.</p>
            </div>
            <div class="steps-grid">
                <?php foreach ($steps as [$number, $title, $copy]): ?>
                    <div class="step">
                        <span class="step-number"><?= e($number) ?></span>
                        <h3><?= e($title) ?></h3>
                        <p><?= e($copy) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="proof-section" id="work" x-data="{ active: 0, items: <?= e(json_encode($showcase)) ?> }">
        <div class="container">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Generated work</p>
                    <h2>Six directions.<br><em>One brief.</em></h2>
                </div>
                <p>Each variation explores a different information architecture. Same product, six distinct angles.</p>
            </div>
            <div class="proof-layout">
                <div class="template-list" role="tablist" aria-label="Generated directions">
                    <?php foreach ($showcase as $index => $item): ?>
                        <button
                            class="template-tab <?= $index === 0 ? 'is-active' : '' ?>"
                            :class="{ 'is-active': active === <?= $index ?> }"
                            @click="active = <?= $index ?>"
                            role="tab"
                            :aria-selected="active === <?= $index ?>"
                        >
                            <span>0<?= $index + 1 ?></span>
                            <b><?= e($item['name']) ?></b>
                            <small><?= e($item['note']) ?></small>
                            <i>↗</i>
                        </button>
                    <?php endforeach; ?>
                    <a href="/tool" class="template-more">Generate your own <span>→</span></a>
                </div>
                <div class="preview-frame <?= e($showcase[0]['color']) ?>" :class="items[active]?.color">
                    <div class="preview-toolbar">
                        <span><i></i><i></i><i></i></span>
                        <b x-text="(items[active]?.slug || '') + '.html'"><?= e($showcase[0]['slug']) ?>.html</b>
                        <span class="passed">✓ Quality gates passed</span>
                    </div>
                    <div class="preview-window">
                        <iframe
                            title="Generated landing page"
                            src="/tool#preview"
                            loading="lazy"
                        ></iframe>
                    </div>
                    <div class="preview-caption">
                        <span><b x-text="items[active]?.name"><?= e($showcase[0]['name']) ?></b><br><span x-text="items[active]?.note"><?= e($showcase[0]['note']) ?></span></span>
                        <a href="/tool">Open full page ↗</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="pricing-section" id="pricing">
        <div class="container">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Pricing</p>
                    <h2>Start free.<br><em>Scale with usage.</em></h2>
                </div>
                <p>Free to try. Paid plans for teams who need volume and collaboration.</p>
            </div>
            <div class="pricing-grid">
                <article class="pricing-card">
                    <span class="pricing-tier">Free</span>
                    <h3>$0 <small>/ month</small></h3>
                    <p class="pricing-desc">For trying Valoric and small projects.</p>
                    <ul class="pricing-features">
                        <li>3 generations per month</li>
                        <li>1 deployment</li>
                        <li>All 6 variations</li>
                        <li>Quality-gated output</li>
                    </ul>
                    <a href="/tool" class="button button-secondary">Start free →</a>
                </article>
                <article class="pricing-card pricing-featured">
                    <span class="pricing-tier">Pro</span>
                    <h3>$29 <small>/ month</small></h3>
                    <p class="pricing-desc">For founders and marketers shipping regularly.</p>
                    <ul class="pricing-features">
                        <li>50 generations per month</li>
                        <li>Unlimited deployments</li>
                        <li>Custom domains</li>
                        <li>Download HTML</li>
                        <li>Email support</li>
                    </ul>
                    <a href="/tool" class="button button-primary">Start Pro trial →</a>
                </article>
                <article class="pricing-card">
                    <span class="pricing-tier">Team</span>
                    <h3>$149 <small>/ month</small></h3>
                    <p class="pricing-desc">For agencies and growth teams.</p>
                    <ul class="pricing-features">
                        <li>200 generations per month</li>
                        <li>Up to 10 seats</li>
                        <li>Shared workspace</li>
                        <li>Brand templates</li>
                        <li>Priority support</li>
                    </ul>
                    <a href="/tool" class="button button-secondary">Start Team trial →</a>
                </article>
            </div>
        </div>
    </section>

    <section class="final-cta">
        <div class="container">
            <p class="eyebrow">Ready when you are</p>
            <h2>Bring the brief.<br><em>Leave with six pages.</em></h2>
            <a href="/tool" class="button button-light">Open Valoric Studio <span>↗</span></a>
        </div>
    </section>

    <footer class="footer container">
        <a href="/" class="wordmark"><span class="wordmark-mark">V</span> valoric</a>
        <span>Landing pages in seconds, not weeks.</span>
        <span>© <?= date('Y') ?></span>
    </footer>
</main>
