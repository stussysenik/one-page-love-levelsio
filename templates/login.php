<?php
$pageTitle = 'Sign in';
$bodyClasses = 'studio-shell';
$callbackUrl = $_GET['callbackUrl'] ?? '/tool';
?>
<main class="studio-shell">
    <nav class="studio-nav">
        <a href="/" class="studio-brand"><span>V</span> valoric</a>
        <a href="/" class="studio-exit">← Back to home</a>
    </nav>

    <section class="auth-shell">
        <div class="auth-card" x-data="{
            email: '',
            password: '',
            error: '',
            loading: false,
            async submit() {
                this.error = ''; this.loading = true;
                try {
                    const res = await fetch('/api/login', {
                        method: 'POST',
                        headers: {'Content-Type':'application/json'},
                        body: JSON.stringify({email: this.email, password: this.password, callbackUrl: '<?= e($callbackUrl) ?>'})
                    });
                    const data = await res.json();
                    if (!res.ok) { this.error = data.error || 'Sign in failed.'; return; }
                    window.location.href = data.redirect || '/tool';
                } catch { this.error = 'Sign in failed. Try again.'; }
                finally { this.loading = false; }
            }
        }">
            <p class="studio-eyebrow">Sign in</p>
            <h1>Welcome<br><em>back.</em></h1>

            <form class="auth-form" @submit.prevent="submit()">
                <label for="email">Email</label>
                <input id="email" type="email" required x-model="email" placeholder="you@company.com" autocomplete="email" />

                <label for="password">Password</label>
                <input id="password" type="password" required x-model="password" placeholder="••••••••" autocomplete="current-password" />

                <template x-if="error"><p class="studio-error" x-text="error"></p></template>

                <button type="submit" class="generate-button" :disabled="loading">
                    <span x-text="loading ? 'Signing in…' : 'Sign in →'"></span>
                </button>
            </form>

            <!-- Guest entry -->
            <div class="guest-entry">
                <p class="studio-eyebrow">No account needed</p>
                <button type="button" class="guest-button" :disabled="loading" @click="email='guest@valoric.app'; password='valoric123'; submit()">
                    Enter as guest →
                </button>
                <p class="guest-note">Full access · no sign-up · test credentials auto-provisioned</p>
            </div>

            <div class="auth-links">
                <a href="/forgot-password">Forgot password?</a>
                <span>·</span>
                <a href="/register">Create account</a>
            </div>
        </div>
    </section>
</main>
