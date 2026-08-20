# Valoric — PHP + Alpine.js + htmx

The landing-page generation product, rebuilt in vanilla PHP with Alpine.js for
interactivity and htmx for server partials. The Next.js spec lives at
`../valoric-one-page-love/`; this is the same product, same design system, same
quality gates — different stack.

## What it does

Write a brief → six AI-generated landing pages in parallel → five quality gates
(token purity, responsiveness, depth, no placeholders, CTA presence) → Ed25519
sign → register → deploy to a custom URL. Own the HTML.

## Stack

| Concern | Choice | Replaces (Next.js spec) |
|---|---|---|
| Server | Vanilla PHP front-controller (`index.js` → `index.php`) | Next.js App Router |
| Interactivity | Alpine.js | React `useState` |
| Server partials | htmx | client `fetch` + state |
| Database | SQLite3 (`ext-sqlite3`) | Drizzle + better-sqlite3 |
| Signing | `ext-sodium` Ed25519 | tweetnacl |
| Parallel LLM | `curl_multi` | `Promise.all` |
| Auth | PHP sessions + `password_hash` | NextAuth |
| Design | ported `globals.css` (oklch + Manrope + DM Mono) | identical |

## Run

```bash
# PHP 8.1+ with sqlite3 + sodium extensions (both bundled with PHP).
cp .env.local .env.local 2>/dev/null; cp .env.example .env.local
# then edit .env.local and set an OPENAI_API_KEY (or CEREBRAS_API_KEY)

php -S localhost:8000 index.php
```

Open http://localhost:8000. Sign in as **guest** — `guest@valoric.app` /
`valoric123` (auto-provisioned, Pro-tier) — or register.

## Generate a signing key

```bash
php -r "require 'bootstrap.php'; echo valoric_generate_key() . PHP_EOL;"
```

Paste the output into `.env.local` as `VALORIC_SIGNING_KEY`. Without it, an
ephemeral key is generated per boot (signatures won't verify across restarts).

## Routes

| Path | Purpose |
|---|---|
| `/` | Landing page |
| `/tool` | Generation studio (the core) |
| `/dashboard` | Your generated pages |
| `/settings` | Account & plan |
| `/login`, `/register`, `/forgot-password` | Auth |
| `/show/<slug>` | Deployed app (public) |
| `/privacy`, `/terms` | Legal |
| `POST /api/generate` | Generate six directions |
| `POST /api/deploy` | Deploy to a slug |

## Project layout

```
index.php            front-controller router
bootstrap.php        session, DB install, autoloader, helpers
config.php           env loading + constants
lib/                 db, crypto (Ed25519), gates, registry, golem-prompt,
                     usage, llm (curl_multi), auth, types
templates/           layout + page templates (PHP, renders into $content)
api/                 generate, deploy, showcase, login, register, me, usage
public/css/globals.css   the design system
data/valoric.db      SQLite database (created on first run)
```

## Quality gates (the moat)

`lib/gates.php` is ported verbatim from the spec. Every generated page must pass:

- **G1 token purity** — no hex colors outside the Valoric token set
- **G2 responsive** — must include `@media` breakpoints
- **G3 depth** — minimum 3 structural sections
- **G4 content** — no placeholder text
- **G5 CTA** — at least one call-to-action

Outputs that pass are signed and registered; failures name their rule.
