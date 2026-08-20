# Proposal — Fission AI

> **Fission AI** is a constraint-exploration engine for the web's one-page format.
> You give it a brief and a *design system*; it fissions the brief into N explored
> directions, gates each against the system, and signs the ones that pass.
>
> It is the engine inside Valoric, extracted as a reusable npm package.

## The viewpoint — industrial designer for the web format

Most AI page tools treat generation as a text problem: prompt in, HTML out, hope
it's not slop. They optimize for *output volume*. An industrial designer for the
web format thinks differently. The output is not the point — **the system's
response to constraint is the point.** Three beliefs follow:

1. **Constraint is the creative act.** A locked design system (tokens, type
   scale, spacing, components) is not a limitation — it is the discipline that
   makes the format *feel* designed. You don't prompt a blank page; you design
   *inside* a system. The frontend-lock is the product.

2. **Microinteractions are the bread and butter.** The feel of the instrument
   lives in the small responses: a gate failing *with a name and a reason*, a
   direction revealing as the model finishes, a signature appearing as proof,
   a slug locking into place. These are not decoration — they are how the user
   *reads* the system's state. Legibility is a feature.

3. **Exploration, exploration.** One answer is a commodity. N diverse attempts,
   each measured against the system, is an *instrument*. The user picks, combines,
   iterates. The engine is a thinking partner, not a vending machine.

## What it does

```
brief + design-system ──► fission ──► N directions (parallel)
                                          │
                                          ▼
                                    gate each against the system
                                     ├── pass → sign → provenance doc
                                     └── fail → name the rule, name the reason
```

- **Fission:** one brief → N parallel LLM calls, each a distinct creative
  direction *inside* the constraint system.
- **Gate:** every direction measured against the closed design system (token
  purity, responsive breakpoints, structural depth, no placeholders, CTA
  presence). Pass/fail is not a boolean — it is `{rule, path, msg}`.
- **Sign:** passing directions get an Ed25519 signature over the HTML + IR.
  Indisputable provenance. The signature is the trust signal: "this passed the
  bars, and here is proof."
- **Explore, repeat:** the user iterates the brief; the system fissions again.
  Each round is a conversation with the constraint.

## Why a separate npm package

Valoric (the product) is one consumer. The constraint-exploration primitive is
general: any tool that wants "give me N measured directions inside a system"
can use it. Extracting it forces the engine to have clean inputs/outputs, no
product coupling, and a sharp contract. Valoric wires a UI on top; other tools
can wire their own.

## Goals

- A reusable `fission(brief, options) → directions[]` primitive, framework-agnostic.
- Pluggable design-system constraint (bring your own tokens/type/spacing/components).
- Five quality gates as named, legible measurements — not boolean secrets.
- Ed25519 provenance on every passing direction.
- Microinteraction contract: every state transition (generating, pass, fail, sign,
  deploy) emits a named, timed event a UI can render.

## Non-goals

- **Not a page builder UI.** Valoric owns the UI. Fission is the engine.
- **Not a generic LLM wrapper.** It fissions + gates + signs. That's the product.
- **Not a hosting/deploy platform.** Deploy is Valoric's concern; Fission emits
  signed HTML, something else serves it.
- **Not a design-system editor.** The constraint is input, not output. You bring
  a system; the engine explores inside it.

## Success looks like

- A Valoric user writes a brief, watches six directions reveal (some passing,
  some failing *with reasons*), picks one, and sees it signed and live — without
  knowing where the engine ends and the product begins.
- A different team drops `fission` into their own tool with their own design
  system and gets the same measured, signed directions.
- A failing gate tells you *which rule* and *why* — never a silent reject.
