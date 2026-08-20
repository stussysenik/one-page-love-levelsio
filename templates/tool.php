<?php
$pageTitle = 'Generation studio';
$bodyClasses = 'studio-shell';

$starterBriefs = [
    'An AI writing coach for technical writers',
    'A weekly planning tool for remote teams',
    'A quieter way to ship product updates',
];
$directionNames = ['Classic SaaS', 'Problem/Solution', 'Minimal', 'Feature-rich', 'Conversion-focused', 'Story-driven'];
?>
<main class="studio-shell">
    <header class="studio-nav">
        <a href="/" class="studio-brand"><span>V</span> valoric</a>
        <div class="studio-nav-meta"><span class="live-mark"></span> STUDIO</div>
        <a href="/" class="studio-exit">Exit studio ↗</a>
    </header>

    <section class="studio-intro">
        <div>
            <p class="studio-eyebrow">Generation studio</p>
            <h1>Describe what<br><em>you're building.</em></h1>
        </div>
        <p class="studio-description">
            Write a brief. Get six distinct landing pages back — each a different angle on your product, all meeting quality standards.
        </p>
    </section>

    <section class="studio-workspace"
             x-data="studio()"
             x-init="init()"
             hx-on::after-request="if (event.detail.failed) error = 'Generation failed. Try again.'">

        <!-- Brief panel -->
        <aside class="brief-panel">
            <div class="panel-label">
                <span>01</span>
                <b>Write your brief</b>
            </div>

            <label for="brief">What are you building?</label>
            <textarea id="brief" x-model="brief" rows="5"
                      @keydown.meta.enter="generate()"
                      @keydown.ctrl.enter="generate()"
                      placeholder="A tool that helps [audience] accomplish [goal] differently because [insight]."></textarea>

            <div class="starter-list">
                <span>Try an example</span>
                <?php foreach ($starterBriefs as $s): ?>
                    <button type="button" @click="brief = '<?= e(addslashes($s)) ?>'"><?= e($s) ?> ↗</button>
                <?php endforeach; ?>
            </div>

            <button class="generate-button" @click="generate()" :disabled="loading || !brief.trim()">
                <span x-text="loading ? 'Generating six directions…' : 'Generate →'"></span>
            </button>

            <template x-if="needsAuth">
                <a href="/login?callbackUrl=/tool" class="upgrade-link">Sign in to generate →</a>
            </template>
            <template x-if="usageLimited">
                <a href="/settings" class="upgrade-link">You've reached your monthly limit. Upgrade →</a>
            </template>
            <template x-if="error">
                <p class="studio-error" x-text="error"></p>
            </template>

            <div class="constraint-note">
                <span>⌗</span>
                <p>
                    <b>Quality enforcement</b><br>
                    Every output is checked for responsive design, real content, and visual hierarchy before it reaches you.
                </p>
            </div>
        </aside>

        <!-- Output panel -->
        <div class="output-panel">
            <div class="panel-label">
                <span>02</span>
                <b>Choose a direction</b>
                <span class="panel-status" x-text="result ? (result.summary.passed + '/' + result.summary.total + ' passed') : 'AWAITING BRIEF'"></span>
            </div>

            <!-- Loading -->
            <div class="loading-state" x-show="loading" x-cloak>
                <span class="loading-orbit"></span>
                <b>Generating six directions</b>
                <p>Each variation explores a different information architecture.</p>
            </div>

            <!-- Empty -->
            <div class="empty-state" x-show="!loading && !result" x-cloak>
                <span class="empty-index">01 — 06</span>
                <h2>Six landing pages<br><em>appear here.</em></h2>
                <p>Write a brief and hit generate. All six directions render simultaneously.</p>
            </div>

            <!-- Results -->
            <template x-if="result && !loading">
                <div>
                    <div class="direction-tabs">
                        <template x-for="(v, i) in result.versions" :key="i">
                            <button :class="{'active': selected === i}" @click="selected = i">
                                <span x-text="String(i+1).padStart(2,'0')"></span>
                                <b x-text="directionNames[i] || ('Direction '+(i+1))"></b>
                                <small x-text="v.passed ? 'PASSED' : 'ISSUES'"></small>
                            </button>
                        </template>
                    </div>

                    <template x-if="current">
                        <div class="result-frame">
                            <div class="result-toolbar">
                                <span x-text="'direction-' + String(selected+1).padStart(2,'0') + '.html'"></span>
                                <div style="display:flex;gap:12px">
                                    <template x-if="current.document">
                                        <button @click="deploy(current.document)">Deploy ↗</button>
                                    </template>
                                    <button @click="downloadHtml(current.html, selected)">Download HTML ↗</button>
                                </div>
                            </div>
                            <iframe :title="'Generated direction ' + (selected+1)"
                                    :srcdoc="current.html"
                                    sandbox="allow-scripts"></iframe>
                            <div class="result-footer">
                                <span>
                                    <i></i>
                                    <span x-text="current.passed ? 'All quality gates passed' : 'Needs refinement'"></span>
                                </span>
                                <span x-text="directionNames[selected] || ''"></span>
                            </div>

                            <!-- Gate failures -->
                            <template x-if="!current.passed && current.failures && current.failures.length">
                                <div class="gate-failures">
                                    <strong>Quality gates:</strong>
                                    <ul>
                                        <template x-for="f in current.failures" :key="f.rule">
                                            <li><code x-text="f.rule"></code> — <span x-text="f.msg"></span></li>
                                        </template>
                                    </ul>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </section>

    <section class="studio-kernel">
        <div>
            <p class="studio-eyebrow">How the pipeline works</p>
            <h2>Six directions.<br><em>One quality bar.</em></h2>
            <p>
                Each brief spawns six parallel generations, each exploring a different information architecture.
                Outputs pass through quality gates before they reach you.
            </p>
        </div>
        <div class="kernel-steps">
            <div>
                <span>01</span>
                <b>Parallel generation</b>
                <small>Six LLM calls run simultaneously.</small>
            </div>
            <div>
                <span>02</span>
                <b>Quality gates</b>
                <small>Token purity, responsiveness, depth, no placeholders.</small>
            </div>
            <div>
                <span>03</span>
                <b>Sign &amp; store</b>
                <small>Cryptographic signature proves integrity.</small>
            </div>
        </div>
    </section>

    <footer class="studio-footer">
        <a href="/">← Back to Valoric</a>
        <span>Free tier: 3 generations/month</span>
        <span>No credit card required</span>
    </footer>
</main>

<script>
function studio() {
    return {
        brief: '',
        result: null,
        selected: 0,
        loading: false,
        error: null,
        needsAuth: false,
        usageLimited: false,
        directionNames: <?= json_encode($directionNames) ?>,
        get current() {
            return this.result ? this.result.versions[this.selected] : null;
        },
        init() {},
        async generate() {
            if (!this.brief.trim() || this.loading) return;
            this.loading = true;
            this.error = null;
            this.result = null;
            this.selected = 0;
            this.needsAuth = false;
            this.usageLimited = false;
            try {
                const res = await fetch('/api/generate', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({brief: this.brief})
                });
                if (res.status === 401) { this.needsAuth = true; return; }
                if (res.status === 429) { this.usageLimited = true; return; }
                const data = await res.json();
                if (!res.ok) { this.error = data.error || 'Generation failed.'; return; }
                this.result = data;
            } catch (e) {
                this.error = 'Generation failed. Try again.';
            } finally {
                this.loading = false;
            }
        },
        downloadHtml(html, index) {
            const blob = new Blob([html], {type: 'text/html'});
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `valoric-${index + 1}.html`;
            a.click();
            URL.revokeObjectURL(url);
        },
        async deploy(doc) {
            try {
                const res = await fetch('/api/deploy', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({appId: doc.appId})
                });
                const data = await res.json();
                if (data.url) window.open(data.url, '_blank');
                else if (data.error) this.error = data.error;
            } catch { this.error = 'Deploy failed. Try again.'; }
        }
    };
}
</script>
