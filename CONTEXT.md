# Valoric — Context

## Product

Valoric is a **one-page design instrument**. Its job is to let designers and
creative builders **explore** what's possible inside a closed design system —
not to produce finished pages on autopilot.

- **Core loop:** Explore within constraints. The user iterates with the AI
  inside a closed system; a finished page is a byproduct of exploration.
- **Customer:** Designers, indie hackers, and creative builders who want to
  *play* with the one-page format — people who value working inside a system
  over open-ended generation. Readymag audience, not Durable audience.

## Domain Terms

- **Constraint (the "frontend-lock"):** The closed design system the user
  designs within. The constraint is the creative discipline — it is a feature,
  not a limitation.
- **Constraint-Explorer:** The AI's role. It produces diverse attempts *inside*
  the Constraint; the gates name which attempts hold up.
- **Legibility:** The property that the gates + Ed25519 signing make the design
  rules visible. The tool is a thinking partner, not a black box — "seeing the
  code represented makes you think differently."
- **Provenance:** The Ed25519 signature over generated HTML + IR. Indisputable
  proof of what the system produced and when.

## Architecture

- Generation pipeline (brief → 6 parallel LLM calls → gates → sign → deploy) is
  the moat. It stays unchanged; everything wraps around it.
- **Fission AI**: the constraint-exploration engine, extracted from Valoric as an
  npm package. `fission(brief, options) → directions[]`. Valoric is the first
  consumer; the engine is reusable.
- Inference: Gemma4 31B (cheap, fast) — chosen because exploration needs diverse,
  low-cost iterations, not one expensive perfect generation.

## Viewpoint — industrial designer for the web format

Optimizes for the *system's response to constraint*, not output volume. Three
beliefs:

- **Constraint is the creative act.** The frontend-lock (ConstraintSystem: tokens,
  type, spacing, components, breakpoints) is the discipline — a feature, not a
  limitation.
- **Detents are named, legible state transitions.** Every engine event
  (generating, reveal, gate pass/fail, sign, complete) is named + timed +
  payloaded — the UI reads system state like a hand reads a dial's detents.
- **The signature is the click.** Ed25519 provenance on every passing direction
  is the detent that says "finished, proven, yours."

## Feel model (from microinteractions spec)

- Never a blank screen — six slots, skeletons, staggered reveal.
- Failures are legible, not punitive — name the rule and the reason.
- Reveal by completion (directions pop in as they finish) — the instrument feels
  alive.
- Constraint visible via a "lock bar" — the user sees the discipline, and a failed
  gate pulses the violated rule.
- Iterate-the-brief is the primary CTA; deploy happens after you've found the one.
