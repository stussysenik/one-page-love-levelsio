# Spec: Provenance (Ed25519 signing)

> The trust primitive. Every passing direction is signed — indisputable proof of
> what the system produced and when. The signature is the *detent* that says
> "finished, proven, yours."

## 1. What it is

```typescript
createSignedDocument(ir: object, html: string): SignedDocument
verifyDocument(doc: SignedDocument): boolean
generateKey(): string   // base64 secret, paste into FISSION_SIGNING_KEY
```

A `SignedDocument` is the output primitive for a passing direction:

```typescript
interface SignedDocument {
  ir: object;            // { version, brief, variation }
  html: string;
  signature: string;     // Ed25519 detached over html, base64
  irSignature: string;   // Ed25519 detached over IR JSON, base64
  publicKey: string;     // base64 — verifies both signatures
  generatedAt: number;   // epoch ms
}
```

## 2. Why Ed25519

- **Small keys, fast verify.** 32-byte public key, 64-byte signature. Verifies
  in microseconds — anyone can check a direction's provenance offline.
- **Detached signatures.** The signature is separate from the message — the HTML
  stays clean, the signature travels alongside.
- **Standard, well-audited.** `tweetnacl` / Node `crypto.ed25519` (Node 18+).
  No custom crypto.

## 3. Why sign at all

In a world of AI slop, provenance is the differentiator. The signature is not
crypto-ceremony — it is the trust signal that makes the format feel *finished*:

- **Integrity:** the HTML hasn't been altered since the system produced it.
- **Origin:** it was produced by *this* system (this public key), not copy-pasted.
- **Time:** `generatedAt` anchors when.

For Valoric, the signature is the "verified" seal. For other consumers, it is an
audit trail. Either way, it is the click of the dial.

## 4. Key management

- `FISSION_SIGNING_KEY` env var (base64 Ed25519 secret key) in production.
- `generateKey()` helper prints a fresh key for setup.
- **Dev fallback:** if no key is set, generate an ephemeral key per boot and log
  a warning. Signatures verify within the session but not across restarts — fine
  for dev, never for prod.
- Public key is returned at the top level of `FissionResult` so consumers can
  verify any direction offline (no secret needed to verify).

## 5. What is signed, exactly

- `signature`: over the raw HTML string (exact bytes the user will deploy).
- `irSignature`: over the canonical JSON of the IR (`{version, brief,
  variation}`) — proves the *intent* behind the output.

Both verified with the same `publicKey`. Tampering with either byte fails
verification.

## 6. Verification

```typescript
verifyDocument(doc): boolean {
  return (
    verify(doc.html, doc.signature, doc.publicKey) &&
    verify(serialize(doc.ir), doc.irSignature, doc.publicKey)
  );
}
```

Pure function, no network, no secrets. A consumer (or a reader a year later) can
confirm: this HTML came from this system, for this brief, at this time.

## 7. Testing

- Round-trip: `sign → verify` true.
- Tamper: flip one byte of HTML → `verify` false.
- Wrong key: verify with a different public key → false.
- `generateKey` output is valid base64 of the right length.
- Ephemeral dev key logs a warning and still verifies within session.
