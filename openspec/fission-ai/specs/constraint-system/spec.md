# Spec: Constraint System (the frontend-lock)

> The design system the AI explores *inside*. Not a filter applied after
> generation — the creative space itself. The lock is the product.

## 1. What it is

A `ConstraintSystem` is a typed, JSON-serializable object the caller passes into
`fission()`. It defines the closed world: the only legal colors, the type scale,
the spacing scale, the component patterns, and the responsive breakpoints. The
prompt builder injects it (so the model generates inside it); the gates verify
it (so output that strays is caught and named).

```typescript
interface ConstraintSystem {
  name: string;                 // 'Valoric', 'Acme', …
  colors: TokenSet;             // G1
  type: TypeScale;              // font families, sizes, weights
  spacing: SpacingScale;        // 4px-base scale
  components: ComponentPatterns;// G5 — button/section/CTA patterns
  breakpoints: number[];        // G2 — default [320, 768, 1440]
}

interface TokenSet {
  values: string[];             // closed set of legal color literals, e.g.
                                // ['#0b0b0b', '#f5f5f4', '#dc2626', ...]
  // Optional semantic map for nicer prompts / UI:
  semantic?: Record<string, string>; // { 'bg': '#0b0b0b', 'accent': '#dc2626' }
}

interface TypeScale {
  families: { heading: string; body: string; mono: string };
  sizes: Record<string, string>;  // { 'xs':'12px', 'sm':'14px', … }
  weights: Record<string, number>;
}

interface SpacingScale {
  base: number;                  // 4 → 4,8,12,16,24,32,48,64
  units: number[];               // generated from base
}

interface ComponentPatterns {
  btnClass: string;              // 'valoric-btn' — G5 looks for this
  sectionClass: string;          // 'valoric-section' — G3 counts these
  ctaText: string[];             // ['get started','sign up',…] — G5 alt
}
```

## 2. Constraint is input, not output

The engine does **not** design a system. The caller brings one. This is what
makes the same engine serve Valoric (Manrope/DM Mono/oklch tokens) today and
another team's system tomorrow — the lock is configurable, the discipline is
constant.

The constraint flows two ways:
- **Into the prompt** — the prompt builder serializes `colors.values`,
  `type.families`, `breakpoints` into the system prompt so the model generates
  *inside* the system.
- **Into the gates** — G1 checks literals against `colors.values`; G2 checks
  `@media` for each `breakpoints`; G5 checks for `btnClass` / `ctaText`.

## 3. Validation

`validateConstraint(system): ConstraintError[]` — callers can preflight:
- `colors.values` non-empty, all valid hex.
- `breakpoints` non-empty, ascending, all > 0.
- `type.families` non-empty strings.
Invalid constraint → legible errors (not silent coercion). A bad lock is worse
than no lock.

## 4. JSON-serializable (for persistence)

`ConstraintSystem` is plain data — `JSON.parse(JSON.stringify(sys))` is safe.
Valoric persists it per-team; it can be stored, versioned, shared. No class
instances, no methods, no circular refs.

## 5. Default system (Valoric's)

A shipped `valoricConstraint: ConstraintSystem` is the default — the ported
globals.css tokens (oklch colors, Manrope/DM Mono, 4px spacing, 320/768/1440
breakpoints). Passing no constraint uses Valoric's lock; passing your own
replaces it wholesale.

## 6. Relationship to gates

| Gate | Reads from constraint |
|------|----------------------|
| G1 Token purity | `colors.values` — rejects any hex outside the set |
| G2 Responsive | `breakpoints` — requires `@media` for each |
| G3 Depth | `components.sectionClass` — counts structural sections |
| G4 Content | (none — universal) |
| G5 CTA | `components.btnClass` + `components.ctaText` |

The gates are constraint-aware, not hardcoded. Change the constraint, and the
same gates lock to the new system.

## 7. Testing

- A valid constraint validates clean.
- An empty `colors.values` rejects with a legible error.
- A color outside the set is rejected by G1; a color inside passes.
- A `@media` missing a breakpoint is rejected by G2 with the breakpoint named.
- Round-trip: `JSON.parse(JSON.stringify(sys))` deep-equals the original.
