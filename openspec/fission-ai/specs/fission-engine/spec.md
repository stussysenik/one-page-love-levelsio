# Spec: Fission Engine Core

> The heart of Fission AI. `fission(brief, options) → directions[]`.
> One brief → N parallel directions → gate each → sign the passes.

## 1. Contract

```typescript
// The primitive you sell.
function fission(brief: string, options?: FissionOptions): FissionResult;

interface FissionOptions {
  directions?: number;          // default 6
  constraint: ConstraintSystem; // the frontend-lock
  model?: ModelConfig;          // default Gemma4 31B, OpenAI-compatible
  sign?: boolean;               // default true — provenance on passes
}

interface FissionResult {
  brief: string;
  publicKey: string;            // Ed25519 public key (verifies signatures)
  directions: Direction[];      // length === options.directions
  summary: { total: number; passed: number; failed: number };
  events: FissionEvent[];       // the microinteraction stream (ordered, timed)
}

interface Direction {
  index: number;
  html: string;                 // raw HTML (stripped of markdown fences)
  passed: boolean;
  failures: GateFailure[];      // empty when passed
  document?: SignedDocument;    // present only when passed
}

interface SignedDocument {
  appId: string;
  url: string;                  // promised URL (consumer routes it)
  signature: string;            // Ed25519 over html+ir
  irSignature: string;          // Ed25519 over the IR
  publicKey: string;
  generatedAt: number;          // epoch ms
}
```

## 2. Pipeline (the moat — unchanged in spirit)

```
brief
  │
  ▼
build prompt per direction  (constraint injected, direction index → "lean this way")
  │
  ▼
llm_complete_parallel(N)    (Promise.all, OpenAI-compatible /chat/completions)
  │
  ▼
per direction:
  ├─ strip markdown fences
  ├─ run_all_gates(html, constraint)   → GateResult[]
  ├─ if all pass: sign → SignedDocument
  └─ if any fail: collect failures (rule, path, msg)
  │
  ▼
record usage, emit events, return FissionResult
```

## 3. Constraint System (the frontend-lock)

```typescript
interface ConstraintSystem {
  colors: TokenSet;        // G1 checks against this
  type: TypeScale;         // Manrope / DM Mono / etc.
  spacing: SpacingScale;   // 4px base, etc.
  components: ComponentPatterns; // button, section, CTA patterns (G5)
  breakpoints: number[];   // G2 — default [320, 768, 1440]
}

interface TokenSet {
  // closed set of legal color literals. G1 rejects anything outside it.
  values: string[];        // e.g. ['#0b0b0b', '#f5f5f4', ...]
}
```

The constraint is **input, not output**. The caller brings a system; the engine
locks to it. The prompt builder injects the constraint so the model generates
*inside* it; the gates verify it. This is what makes the same engine serve
Valoric's design system today and another team's tomorrow.

## 4. Gates (named measurements — never boolean secrets)

Each gate returns `{pass: boolean, rule?, path?, msg?}`. Failures name the rule
and the reason — the detent the user reads.

| Gate | Rule id | Measures |
|------|---------|----------|
| G1 Token purity | `token_hex_illegal` | No color literal outside `constraint.colors` |
| G2 Responsive | `responsive_missing` | `@media` for each `constraint.breakpoints` |
| G3 Depth | `depth_insufficient` | ≥ 3 structural sections |
| G4 Content | `content_placeholder` | No placeholder text |
| G5 CTA | `cta_missing` | ≥ 1 CTA using a constraint button pattern |

```typescript
interface GateResult {
  pass: boolean;
  rule?: string;     // stable id, e.g. 'responsive_missing'
  path?: string;     // where, e.g. 'document' or 'offset:42'
  msg?: string;      // human-readable, e.g. 'No @media for 320px found.'
}

interface GateFailure extends Omit<GateResult, 'pass'> {}
```

`runAllGates(html, constraint): GateResult[]` — runs all five. `allPassed()`,
`failures()` helpers. Gates are independently testable; each has a unit test.

## 5. Provenance (Ed25519)

```typescript
createSignedDocument(ir: object, html: string): SignedDocument
verifyDocument(doc: SignedDocument): boolean
```

- `sign(message: string): string` — Ed25519 detached, base64.
- Signs both the HTML and the IR (intermediate representation: `{version,
  brief, variation}`).
- Public key returned at top level of `FissionResult` so consumers can verify
  any direction's signature offline.
- Key from `FISSION_SIGNING_KEY` (base64 secret) — documented `generateKey()`
  helper; ephemeral key in dev with a logged warning.

## 6. Microinteraction event layer

Every state transition emits a named, timed event. The UI renders these as
detents (skeletons, toasts, reveals). See `specs/microinteractions`.

```typescript
type FissionEvent =
  | { t: number; name: 'fission:start'; brief: string }
  | { t: number; name: 'direction:generating'; index: number }
  | { t: number; name: 'direction:revealed'; index: number; passed: boolean }
  | { t: number; name: 'gate:pass'; index: number; rule: string }
  | { t: number; name: 'gate:fail'; index: number; rule: string; msg: string }
  | { t: number; name: 'sign:complete'; index: number; appId: string }
  | { t: number; name: 'fission:complete'; summary: FissionResult['summary'] };
```

`FissionResult.events` is the ordered, timed log. A UI can replay it to animate
the instrument's feel. The engine never touches the DOM — it emits; the UI
renders.

## 7. Output / Error handling

- **No API key:** `fission()` throws `FissionError('NO_API_KEY')` — legible,
  catchable, renderable as a setup prompt.
- **LLM failure on a direction:** that direction returns `{passed: false,
  failures: [{rule: 'generation_error', msg}]}`; the other directions still
  resolve. Partial success is a feature, not a bug.
- **All fail:** valid result with `summary.passed === 0`. The events tell the
  story (which rules failed) — the user iterates the brief.

## 8. Testing

- Gates: 100% — each gate has a red/green test (the moat; keep it).
- Signing: round-trip `sign → verify`; tamper detection.
- Constraint injection: prompt includes the token set; gate rejects an illegal hex.
- Events: firing order and payload shape for a 2-direction run.
- Parallel: all N directions resolve; a single failure doesn't reject the rest.
