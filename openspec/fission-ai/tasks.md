# Tasks — Fission AI

> Each task is a complete, testable increment. Commit after each. Never leave
> the build broken. Order respects dependencies: constraint → gates → provenance
> → engine → events → microinteractions.

## Phase 0: Constraint System (the lock)

- [ ] `ConstraintSystem` type + JSON-serializable (`specs/constraint-system`)
- [ ] `validateConstraint()` — legible errors, no silent coercion
- [ ] `valoricConstraint` default (ported globals.css tokens)
- [ ] Tests: valid/invalid constraint; G1/G2 constraint-awareness; JSON round-trip

## Phase 1: Gates (named measurements)

- [ ] Five gates, constraint-aware, each returning `{pass, rule, path, msg}`
      (`specs/fission-engine` §4)
- [ ] `runAllGates`, `allPassed`, `failures` helpers
- [ ] Tests: each gate red/green (the moat — 100%)

## Phase 2: Provenance (Ed25519)

- [ ] `sign` / `verify` (detached, base64)
- [ ] `createSignedDocument` + `verifyDocument`
- [ ] `generateKey` helper; `FISSION_SIGNING_KEY` + ephemeral dev fallback
- [ ] Tests: round-trip, tamper detection, wrong-key rejection

## Phase 3: Fission engine core

- [ ] `fission(brief, options)` → `FissionResult` (the primitive)
- [ ] Prompt builder injects constraint + direction index
- [ ] Parallel LLM via `Promise.all`, Gemma4 31B default, OpenAI-compatible
- [ ] Per-direction: strip fences → gates → sign passes → collect failures
- [ ] Tests: full 2-direction run; partial failure; no-API-key error

## Phase 4: Microinteraction event layer

- [ ] `FissionEvent` union + ordered, timed emission through the pipeline
- [ ] `FissionResult.events` log
- [ ] Tests: event order, payload shape, monotonic timing, failure legibility

## Phase 5: Valoric wiring (the first consumer)

- [ ] Replace PHP `lib/gates.php` semantics with Fission npm calls (or keep PHP
      as the product shell, call Fission via HTTP — decide in implementation)
- [ ] Render the detents: skeletons, staggered reveal, lock bar, signature seal
- [ ] Iterate-the-brief as primary CTA
- [ ] Visual verification of the feel (timing budgets, §4 of microinteractions)

## Phase 6: Ship

- [ ] `npm init`, `tsc`, `vitest`, `oxlint` pipeline
- [ ] README: the industrial-designer viewpoint, the primitive, the events
- [ ] Publish (public or scoped)
- [ ] Verify: a stranger can `npm i fission-ai`, pass a constraint, get signed
      directions — zero Valoric coupling
