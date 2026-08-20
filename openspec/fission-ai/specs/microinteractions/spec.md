# Spec: Microinteractions

> The industrial designer's bread and butter. Fission AI is not a text-in /
> HTML-out pipe — it is an *instrument*, and an instrument is read by its
> responses. This spec defines the **detents**: the named, timed, legible state
> transitions the user feels as the system works.

## 1. Principle — the dial, not the vending machine

A vending machine takes input and drops output. You feel nothing. A dial has
**detents** — little catches that tell your hand "you are at a setting." The
web format's equivalent is the microinteraction: the reveal of a direction, the
naming of a failed gate, the click of a signature appearing, the lock of a slug.

**Rule:** every state transition the engine can make has a *name*, a *time*, and
a *payload*. The engine emits; the UI renders. The engine never touches the DOM.
This spec names the transitions; Valoric's UI (or any consumer) decides the
visual.

## 2. The detents (named transitions)

| Event | When | What the user feels | Suggested render |
|-------|------|---------------------|------------------|
| `fission:start` | Brief submitted | "It's working" — the instrument wakes | Brief card collapses; six empty slots appear, pulsing |
| `direction:generating` | A direction's LLM call begins | "This one is thinking" | Slot *i* shows a skeleton (shimmer), direction label |
| `direction:revealed` | A direction resolves | "Here's one" — the reveal | Skeleton → rendered HTML preview; pass/fail badge |
| `gate:pass` | A gate passes on a direction | "This one's solid" (quiet) | Green tick on the rule chip (subtle — don't spam) |
| `gate:fail` | A gate fails on a direction | "Here's why this one didn't make it" | Red rule chip with the `msg`; slot dims, reason readable |
| `sign:complete` | A passing direction is signed | "This one is proven" — the click | Signature fingerprint appears; "verified" seal |
| `fission:complete` | All directions resolved | "Done — pick one" | Summary chip (4/6 passed); scroll to first pass |

## 3. The feel rules (industrial-designer's non-negotiables)

1. **Never a blank screen.** Between submit and first reveal, the instrument is
   visibly working — six slots, skeletons, staggered. The user reads *progress*,
   not *absence*.

2. **Failures are legible, not punitive.** A failed gate names its rule and
   reason (`responsive_missing: no @media for 320px`). The dimmed slot is not an
   error — it is *information*. The user learns the constraint by seeing it
   enforced. This is the "frontend-lock" made tangible.

3. **Reveal by completion, not by index.** Directions finish at different times
   (Gemma4 is fast but variance is real). Revealing each as it completes — not
   all at once — makes the instrument feel *alive* and *fast*. The staggered
   reveal is the signature microinteraction.

4. **The signature is the click.** When a direction passes and is signed, the
   appearance of the signature fingerprint / "verified" seal is the detent that
   says *finished, proven, yours*. It is the satisfying click of the dial. Do
   not hide it.

5. **Constraint is visible, not assumed.** The active design system (token set,
   breakpoints) is shown as a small, collapsible "lock bar" — the user sees the
   discipline they're designing inside. Tapping a failed gate's rule chip
   highlights which constraint was violated. The lock is the product.

6. **Iterate is the primary action.** After a round, the dominant CTA is "tweak
   the brief and fission again" — not "deploy." Exploration is the loop; deploy
   is what happens *after* you've found the one. The brief input stays prominent
   and editable; common tweaks ("bolder", "more minimal", "darker") are one-tap.

## 4. Timing budgets (latency is a microinteraction)

| Transition | Budget | Why |
|------------|--------|-----|
| `fission:start` → first `direction:revealing` | < 800ms | Skeleton must appear before the user doubts |
| Per-direction reveal (stagger) | as it completes | Never hold a finished direction for a slower one |
| Gate result on a direction | < 100ms (local) | Gates are synchronous regex — instant |
| `sign:complete` → seal visible | < 50ms (local) | Signing is sync crypto — instant |
| Full fission (6 × Gemma4) | < 15s p95 | Gemma4 fast; parallel keeps it sane |

If a direction exceeds 20s, mark it `direction:slow` (the skeleton gains a
subtle "still thinking" note) — honest latency, not a frozen screen.

## 5. States per direction slot

A direction slot is a small state machine the UI renders:

```
empty → generating → revealed(pass) → signed
                         → revealed(fail) → named-failure
```

- **empty:** outline slot, direction number, "waiting".
- **generating:** skeleton shimmer, direction label ("Direction 3 — bold & minimal").
- **revealed(pass):** HTML preview, green "passed" badge, rule chips (all green),
  signature seal once signed.
- **revealed(fail):** dimmed HTML preview, red rule chip(s) for failures with
  `msg`, "why" expandable. Not an error — information.

## 6. The lock bar (constraint visibility)

A persistent, collapsible bar showing the active ConstraintSystem:

```
🔒 Valoric System    ● 8 colors   ·   12/16/24/32 spacing   ·   @320 @768 @1440
```

- Tapping a token swatch shows its hex (and that G1 will reject anything else).
- Tapping a breakpoint reminds the user G2 requires `@media` for each.
- When a gate fails, the lock bar gently pulses the violated constraint — the
  system *points at its own rule*. This is the detent that teaches the discipline.

## 7. Separation of concerns (engine vs. UI)

- **Engine** emits `FissionEvent[]` (see `specs/fission-engine`). It never knows
  about DOM, CSS, or which skeleton component you use.
- **UI** (Valoric) subscribes to events and renders detents. Swap the UI, keep
  the engine. Swap the engine's model, keep the UI. The event layer is the seam.

This is what makes Fission reusable: the *feel contract* is the events; any UI
can honor it.

## 8. Testing the feel

Microinteractions are tested at the *event* layer, not the pixel layer:

- **Event order:** for a 2-direction run, assert the event names fire in the
  expected order (start → generating×2 → revealed×2 → complete).
- **Event payloads:** `gate:fail` carries `rule` + `msg`; `sign:complete` carries
  `appId`; `fission:complete` carries the summary.
- **Timing:** each event carries `t` (epoch ms); assert `t` is monotonic and the
  whole stream is bounded by the timing budget.
- **Failure legibility:** a direction that fails G2 emits a `gate:fail` whose
  `msg` names the missing breakpoint — assert the string, not just the rule id.

Pixel-level feel (skeleton shimmer, stagger animation) is Valoric's concern and
is verified visually, not in unit tests.
