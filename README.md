# Valoric (one-page love, levels.io)

PHP studio that generates six landing pages from one brief, gates them, signs them and deploys them.

**Reviewed 2026-11-27** · 2026-08-20 → 2026-11-16 · 6 commits

- **What it is** — Front-controller PHP app with Alpine.js interactivity and htmx partials for landing-page generation.
- **Focus** — Same product and design tokens as the Next.js spec at `../valoric-one-page-love/`, on vanilla PHP.
- **Learning outcome** — Run the five gates, sign accepted output with Ed25519 and publish to a custom slug.
- **Innovation** — `curl_multi` fans out the six LLM calls in parallel while SQLite, PHP sessions and `ext-sodium` replace Drizzle, NextAuth and tweetnacl.
- **Build** — 88 days, 6 commits

## Screenshots / evidence

No captured visual surface — PHP app with no committed screenshots.

## Run

```bash
cp .env.local .env.local 2>/dev/null; cp .env.example .env.local
php -S localhost:8000 index.php
php -r "require 'bootstrap.php'; echo valoric_generate_key() . PHP_EOL;"
```

## Details

Guest sign-in is `guest@valoric.app` / `valoric123`, auto-provisioned at Pro tier. Without `VALORIC_SIGNING_KEY` an ephemeral key is minted per boot, so signatures do not survive a restart.
