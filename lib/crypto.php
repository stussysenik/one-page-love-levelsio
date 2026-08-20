<?php
/**
 * Valoric — Ed25519 Signing (sodium). Replaces tweetnacl in the TS version.
 * Signs IRs, HTML, and deployments. The indisputable proof.
 */

declare(strict_types=1);

$__valoric_keypair = null;

function valoric_keypair(): array {
    global $__valoric_keypair;
    if ($__valoric_keypair) return $__valoric_keypair;

    $b64 = VALORIC_SIGNING_KEY;
    if ($b64 !== '') {
        $secretKey = base64_decode($b64, true);
        if ($secretKey === false || strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new RuntimeException('VALORIC_SIGNING_KEY is invalid base64 or wrong length.');
        }
        $publicKey = sodium_crypto_sign_publickey_from_secretkey($secretKey);
    } else {
        // Dev: ephemeral keypair. Signatures won't verify across restarts.
        $kp = sodium_crypto_sign_keypair();
        $secretKey = sodium_crypto_sign_secretkey($kp);
        $publicKey = sodium_crypto_sign_publickey($kp);
        error_log('[valoric] No VALORIC_SIGNING_KEY set — generated ephemeral key.');
    }
    $__valoric_keypair = [
        'secret' => $secretKey,
        'public' => $publicKey,
    ];
    return $__valoric_keypair;
}

function valoric_public_key_b64(): string {
    return base64_encode(valoric_keypair()['public']);
}

/** Sign a message, return base64 signature. */
function valoric_sign(string $message): string {
    $kp = valoric_keypair();
    $sig = sodium_crypto_sign_detached($message, $kp['secret']);
    return base64_encode($sig);
}

/** Verify a detached signature. */
function valoric_verify(string $message, string $sigB64, string $pubB64): bool {
    $sig = base64_decode($sigB64, true);
    $pub = base64_decode($pubB64, true);
    if ($sig === false || $pub === false) return false;
    return sodium_crypto_sign_verify_detached($sig, $message, $pub);
}

function sign_ir(string $irJson): string { return valoric_sign($irJson); }
function sign_html(string $html): string { return valoric_sign($html); }

function sign_deployment(array $record): string {
    return valoric_sign(json_encode($record, JSON_UNESCAPED_SLASHES));
}

/** Create the signed document — the primitive you sell. */
function create_signed_document(string $irJson, string $html): array {
    return [
        'ir' => json_decode($irJson, true),
        'html' => $html,
        'signature' => sign_html($html),
        'ir_signature' => sign_ir($irJson),
        'public_key' => valoric_public_key_b64(),
        'generated_at' => (int)(microtime(true) * 1000),
    ];
}

/** Generate a dev signing key (CLI helper output). */
function valoric_generate_key(): string {
    $kp = sodium_crypto_sign_keypair();
    $secret = sodium_crypto_sign_secretkey($kp);
    return base64_encode($secret);
}
