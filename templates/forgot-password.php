<?php
$pageTitle = 'Forgot password';
$bodyClasses = 'studio-shell';
?>
<main class="studio-shell">
    <nav class="studio-nav">
        <a href="/" class="studio-brand"><span>V</span> valoric</a>
        <a href="/" class="studio-exit">← Back to home</a>
    </nav>

    <section class="auth-shell">
        <div class="auth-card" x-data="{
            email: '', error: '', success: false, loading: false,
            async submit() {
                this.error = ''; this.loading = true;
                try {
                    const res = await fetch('/api/forgot-password', {
                        method: 'POST',
                        headers: {'Content-Type':'application/json'},
                        body: JSON.stringify({email: this.email})
                    });
                    const data = await res.json();
                    if (!res.ok) { this.error = data.error || 'Request failed.'; return; }
                    this.success = true;
                } catch { this.error = 'Request failed. Try again.'; }
                finally { this.loading = false; }
            }
        }">
            <p class="studio-eyebrow">Forgot password</p>
            <h1>Reset your<br><em>password.</em></h1>

            <form class="auth-form" @submit.prevent="submit()" x-show="!success">
                <label for="email">Email</label>
                <input id="email" type="email" required x-model="email" placeholder="you@company.com" autocomplete="email" />

                <template x-if="error"><p class="studio-error" x-text="error"></p></template>

                <button type="submit" class="generate-button" :disabled="loading">
                    <span x-text="loading ? 'Sending…' : 'Send reset link →'"></span>
                </button>
            </form>

            <div class="auth-success" x-show="success" x-cloak>
                If an account exists for that email, a reset link has been sent.
            </div>

            <div class="auth-links">
                <a href="/login">← Back to sign in</a>
            </div>
        </div>
    </section>
</main>
