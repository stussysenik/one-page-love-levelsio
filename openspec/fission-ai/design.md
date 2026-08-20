# Design — Fission AI

## Context

Fission AI is the constraint-exploration engine extracted from Valoric as an npm
package. Valoric proved the pipeline (brief → 6 parallel LLM → gates → sign →
deploy) in PHP; this design re-expresses the engine in TypeScript for reuse,
with one shift in emphasis: **the industrial-designer viewpoint.** The feel of
the instrument — microinteractions, legible state, the constraint as a creative
act — is a first-class design concern, not a UI afterthought.

The generation pipeline is the moat. It stays unchanged in spirit. We wrap it
with a clean contract, a pluggable constraint system, and a microinteraction
event layer.

## Viewpoint — what "industrial designer for the web format" Optimizes for

A mechanical engineer designing a dial thinks in *detents* — the little catches
that tell the user "you are at a setting." An industrial designer for the web
format thinks the same way about generation:

- **Detents are named, legible state transitions.** Generating → a direction
  reveals. Gate fires → it names the rule and the reason. Sign completes → a
  signature appears. Each is a discrete, timed, *named* event. The user reads
  the system's state the way a hand reads a detent.
- **Constraint is the creative act.** The design system (tokens, type, spacing,
  components) is not a filter applied after generation — it is the space the AI
  explores *inside*. The frontend-lock is the product.
- **Feedback is the feature.** A gate that silently rejects is a broken dial. A
  gate that says `responsive_missing: no @media for 320px` is an instrument.

The design decisions below are filtered through this lens.

## Goals / Non-Goals

**Goals:**
- `fission(brief, options) → directions[]` — framework-agnostic primitive.
- Pluggable **Constraint System**: tokens, type scale, spacing scale, component
  patterns. Bring your own; engine explores inside it.
- Five **Gates** as named, legible measurements (never boolean secrets).
- **Ed25519 provenance** on every passing direction.
- **Microinteraction event layer**: every state transition emits a named, timed
  event a UI renders.
- Parallel LLM via `Promise.all` (N directions at once).

**Non-goals:**
- Page-builder UI (Valoric owns that).
- Generic LLM wrapper (fission + gate + sign is the product).
- Hosting / deploy (emit signed HTML; something else serves it).
- Design-system editor (constraint is input, not output).

## Decisions

### 1. Constraint System as a typed input, not a config file

**Choice:** The design system is a typed `ConstraintSystem` object the caller
passes into `fission()`: `{ colors: TokenSet, type: TypeScale, spacing:
SpacingScale, components: ComponentPatterns }`. The gates read from it; the
prompt builder injects it.

**Why:** Makes the constraint *explicit and testable*. A constraint you can hold
in a type is a constraint you can validate, version, and swap. It also makes
the "frontend-lock" real — G1 token purity checks against the passed token set,
not a hardcoded list. Bring your own system; the engine locks to it.

**Alternatives considered:** Hardcoded token set (what the PHP port does today —
locks Valoric to one system, not reusable); CSS-in-JS runtime parse (fragile,
slow); user-supplied free-form (un-gateable).

### 2. Five gates as named measurements, each returning `{rule, path, msg}`

**Choice:** Every gate returns a structured result, not a boolean.
`{pass: bool, rule?: string, path?: string, msg?: string}`. Failures *name
the rule and the reason* — the detent.

**Why:** This is the industrial-designer's core requirement. A boolean reject is
a broken dial. A named, reasoned failure is legible: the user (and the UI) knows
*what* to fix. It also makes gates independently testable and the failure
surface renderable as microinteractions (toast, inline callout, shake).

**The five gates (ported from `lib/gates.ts`, constraint-aware):**
- **G1 Token purity** — no color literals outside the passed `TokenSet`.
- **G2 Responsive** — must include `@media` breakpoints for the constraint's
  breakpoints (default 320 / 768 / 1440).
- **G3 Depth** — minimum structural sections (default 3).
- **G4 Content** — no placeholder text.
- **G5 CTA** — at least one call-to-action using a constraint button pattern.

**Alternatives considered:** Score 0–100 (too fuzzy — what do you *do* with 73?);
pass/fail only (not legible); model-judged quality (slow, expensive, inconsistent).

### 3. Ed25519 provenance as the trust primitive

**Choice:** Every passing direction is signed: `sign(html + ir) → {signature,
publicKey, generatedAt}`. The signed document is the output — indisputable proof
of what the system produced and when.

**Why:** In a world of AI slop, provenance is the differentiator. The signature
is not crypto-ceremony; it is the *detent* that tells the user "this passed the
bars and here is the proof." It is also the trust signal that makes the format
feel *finished* — the dial clicks into place.

**Alternatives considered:** SHA-256 hash only (verifies integrity, not origin —
anyone can re-hash); no signing (no trust signal, no moat).

### 4. Microinteraction event layer (named, timed, renderable)

**Choice:** The engine emits a stream of named events as fission proceeds:
`direction:generating`, `direction:revealed`, `gate:pass`, `gate:fail`,
`sign:complete`, `deploy:ready`. Each carries a timestamp and a payload. The
caller (Valoric's UI, or any UI) renders them.

**Why:** This is how the industrial designer's "detents" reach the screen. The
event layer decouples the engine's feel from any specific UI — Valoric renders
skeletons and toasts; another tool renders its own. The events are the
microinteraction contract.

**Alternatives considered:** Return a final array only (no feel — the dial has
no detents); callbacks (less composable than an event stream); polling (wasteful,
slow feel).

### 5. Inference — Gemma4 31B via OpenAI-compatible endpoint

**Choice:** Default to Gemma4 31B through an OpenAI-compatible `/chat/completions`
endpoint. Chosen because exploration needs **diverse, low-cost iterations**, not
one expensive perfect generation. Some directions are *allowed* to fail the
gates — that's the point. Cheap inference makes "six real attempts" sane.

**Why:** Exploring within constraints rewards *diversity over perfection*. A
smaller, cheaper, fast model lets you fire six directions, learn from the ones
that fail, and iterate the brief — without the cost anxiety of GPT-4o. Gemma4
31B hits the sweet spot.

**Alternatives considered:** GPT-4o (best quality, worst cost — kills the
explore loop with cost anxiety); Claude Sonnet (good, mid-cost, slower);
self-hosted (max control, ops burden — later).

### 6. Parallel via `Promise.all`, N = 6 default

**Choice:** Six directions in parallel via `Promise.all`, configurable. Each
direction is an independent "what if the designer leaned this way?" hypothesis.

**Why:** Six is enough to feel like a real exploration (variety without
overwhelm) and few enough that the user can scan and pick. Parallel because the
directions are independent — no reason to wait. The reveal is staggered by
completion time, which *itself* becomes a microinteraction (directions pop in as
they finish).

**Alternatives considered:** Sequential (kills the feel — the dial sticks);
adaptive N (over-engineered for v1); one direction (a commodity, not an instrument).

## Risks / Trade-offs

| Risk | Mitigation |
|------|-----------|
| Gemma4 31B quality below GPT-4o for layout | Gates catch failures; user iterates brief; diversity compensates for individual misses |
| Constraint system too rigid → boring output | Constraint is a *discipline*, not a prison; six directions give variety *within* it |
| Microinteraction event layer over-engineered for an engine | Events are the contract that decouples feel from UI — Valoric needs them, and they cost little |
| Ed25519 key management for signers | Documented key-gen helper; ephemeral key in dev with a clear warning; stable key in prod |
| "Six attempts" reads as "six times the cost" | Gemma4 cheap + the value is *the one you pick*, not the sum |

## Open Questions

- Should the Constraint System be JSON-serializable (for storage / transport) or
  an in-memory type only? → Lean JSON-serializable; Valoric persists it.
- Should gates be pluggable (bring your own) or fixed five? → Fixed five for v1;
  the five *are* the instrument. Pluggable later if a consumer needs it.
- Should `fission()` return a sync array or an async iterable (streamed)? → Async
  iterable for the events; the final array is the last emission. Best of both.
