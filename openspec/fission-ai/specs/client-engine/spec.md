# Spec: Client Engine — the next slices

> The verified core is landed and committed: `constraint.js`, `gates.js`,
> `prompt.js` (27 node:test cases green) + the thin LLM proxy
> `POST /api/llm-complete`. This spec covers what remains to make Fission a
> full client-side engine. Each bullet is one commit; order respects
> dependency.

## Slice A — Ed25519 provenance (client-side)

`public/js/fission/crypto.js`. tweetnacl-js over CDN (global `nacl`).

- `generateKey()` → base64 secret (32 bytes), paste into `localStorage`.
- `sign(message, secretB64)` → base64 detached signature.
- `verify(message, sigB64, pubB64)` → boolean.
- `createSignedDocument(ir, html)` → `{ ir, html, signature, irSignature, publicKey, generatedAt }` (port `valoric_sign`/`create_signed_document` from `lib/crypto.php`).
- Key from `localStorage['fission.key']`; if absent, generate + persist + log a warning (signatures won't verify across browsers — fine for a personal tool).
- **Note stated in code + README:** client-side signing proves "this browser produced this HTML now," not server-certified. Forgery-by-author is possible; that's the chosen tradeoff.
- Tests: round-trip, tamper detection (flip a byte), wrong-key rejection, `generateKey` length. node:test can stub the `nacl` global.

## Slice B — Microinteraction event emitter

`public/js/fission/events.js`. Port the `FissionEvent` union from the
microinteractions spec. Pure logic, no DOM.

- `createEventLog()` → `{ emit(name, payload), log[], now() }`.
- `now()` wraps `performance.now()` (monotonic); injectable for tests.
- Events: `fission:start`, `direction:generating`, `direction:revealed`,
  `gate:pass`, `gate:fail`, `sign:complete`, `fission:complete`.
- Each entry: `{ t, name, ...payload }`.
- Tests: emission order for a mocked 2-direction run, monotonic `t`,
  payload shape per event, failure legibility (`gate:fail` carries `rule`+`msg`).

## Slice C — `fission()` orchestrator

`public/js/fission/index.js`. The primitive.

```js
async function fission(brief, options = {}) → FissionResult
// options: { directions=6, constraint=valoricConstraint, temperature=0.8,
//            maxTokens=8000, sign=true, llmUrl='/api/llm-complete' }
```

- Build N prompts via `buildPrompt(brief, i, N, constraint)`.
- `Promise.all` of N `fetch(llmUrl, ...)` → strip markdown fences from each.
- Per direction: `runAllGates` → if `allPassed`, `createSignedDocument`;
  else collect `failures`. Emit events through Slice B's log.
- `FissionResult`: `{ brief, publicKey, directions[], summary{total,passed,failed}, events[] }`.
- No API key in the client — the proxy 401s/200s; surface `error` as a
  `generation_error` failure on that direction (partial success is a feature).
- Tests: mock `fetch`; assert 2-direction run, single-direction failure
  doesn't reject the others, event log shape, `summary` math.

## Slice D — Valoric UI wiring (the first consumer)

`templates/tool.php` + `layouts`, Alpine.js + htmx + UnoCSS/Tachyons over CDN.
Render the detents from `FissionResult.events`:

- Six empty slots → skeletons → staggered reveal by completion.
- Lock bar showing the active ConstraintSystem (colors/spacing/breakpoints).
- Gate pass/fail chips with `msg`; failed slot dims, reason readable.
- Signature seal on passing directions.
- "Tweak the brief" primary CTA; iterate-the-brief is the loop.
- Wire `fission()` to an htmx POST that returns the result; Alpine renders.

## Done when

`fission('brief')` runs entirely in the browser: 6 parallel LLM calls through
the PHP proxy → gates → signing → events → a rendered instrument the user can
read and iterate. A stranger can drop the `public/js/fission/` modules into
their own tool with their own constraint and get signed directions.

## Reference — line counts of the PHP being ported

- `lib/gates.php` → `gates.js` (DONE)
- `lib/golem-prompt.php` → `prompt.js` (DONE)
- `lib/types.php` → `constraint.js` (DONE)
- `lib/crypto.php` → `crypto.js` (Slice A)
- `lib/llm.php` `llm_complete_parallel` → client `Promise.all` + proxy (proxy DONE, orchestrator Slice C)
