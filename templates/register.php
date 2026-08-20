<?php
$pageTitle = 'Create account';
$bodyClasses = 'studio-shell';
?>
<main class="studio-shell">
    <nav class="studio-nav">
        <a href="/" class="studio-brand"><span>V</span> valoric</a>
        <a href="/" class="studio-exit">← Back to home</a>
    </nav>

    <section class="auth-shell">
        <div class="auth-card" x-data="{
            name: '', email: '', password: '',
            error: '', success: false, loading: false,
            async submit() {
                this.error = ''; this.loading = true;
                try {
                    const res = await fetch('/api/register', {
                        method: 'POST',
                        headers: {'Content-Type':'application/json'},
                        body: JSON.stringify({name: this.name, email: this.email, password: this.password})
                    });
                    const data = await res.json();
                    if (!res.ok) { this.error = data.error || 'Registration failed.'; return; }
                    this.success = true;
                    setTimeout(() => window.location.href = '/login', 1200);
                } catch { this.error = 'Registration failed. Try again.'; }
                finally { this.loading = false; }
            }
        }">
            <p class="studio-eyebrow">Create account</p>
            <h1>Start<br><em>generating.</em></h1>

            <form class="auth-form" @submit.prevent="submit()" x-show="!success">
                <label for="name">Name</label>
                <input id="name" type="text" x-model="name" placeholder="Your name" autocomplete="name" />

                <label for="email">Email</label>
                <input id="email" type="email" required x-model="email" placeholder="you@company.com" autocomplete="email" />

                <label for="password">Password</label>
                <input id="password" type="password" required minlength="8" x-model="password" placeholder="At least 8 characters" autocomplete="new-password" />

                <template x-if="error"><p class="studio-error" x-text="error"></p></template>

                <button type="submit" class="generate-button" :disabled="loading">
                    <span x-text="loading ? 'Creating…' : 'Create account →'"></span>
                </button>
            </form>

            <div class="auth-success" x-show="success" x-cloak>
                Account created. Redirecting to sign in…
            </div>

            <div class="auth-links">
                <a href="/login">Already have an account? Sign in</a>
            </div>
        </div>
    </section>
</main>
