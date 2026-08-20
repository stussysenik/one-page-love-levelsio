<?php
/**
 * Valoric — Bootstrap
 * Session, DB install, lib autoloader, shared helpers.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/db.php';

// --- Autoload lib/ classes & files ---
spl_autoload_register(function (string $class): void {
    $candidates = [
        __DIR__ . '/lib/' . strtolower($class) . '.php',
        __DIR__ . '/lib/' . $class . '.php',
    ];
    foreach ($candidates as $f) {
        if (file_exists($f)) { require_once $f; return; }
    }
});
// Always load plain-function lib files.
foreach (glob(__DIR__ . '/lib/*.php') as $f) {
    if ($f === __DIR__ . '/lib/db.php') continue;
    require_once $f;
}

// --- Session ---
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

// --- DB install (idempotent) ---
ValoricDb::install();

// ============================================================
// Shared helpers
// ============================================================

/** Generate a URL-safe unique id (nanoid-style). */
function valoric_id(int $size = 21): string {
    $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    $len = strlen($alphabet);
    $bytes = random_bytes($size);
    $out = '';
    for ($i = 0; $i < $size; $i++) {
        $out .= $alphabet[ord($bytes[$i]) % $len];
    }
    return $out;
}

function current_month(): string {
    return date('Y-m');
}

function sha256_hex(string $input): string {
    return hash('sha256', $input);
}

/** JSON response helper. */
function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/** HTML response helper (for htmx partials). */
function html_response(string $html, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

/** Escape for HTML output. */
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Require authenticated user; return user record or bail. */
function require_user(): array {
    if (empty($_SESSION['user_id'])) {
        if (is_ajax()) {
            json_response(['error' => 'Sign in to continue.', 'authRequired' => true], 401);
        }
        redirect('/login?callbackUrl=' . urlencode($_SERVER['REQUEST_URI']));
    }
    $user = (new Registry())->get_user($_SESSION['user_id']);
    if (!$user) {
        session_destroy();
        redirect('/login');
    }
    $user['plan'] = $user['plan'] ?? 'free';
    $user['team_id'] = $user['team_id'] ?? null;
    return $user;
}

function is_ajax(): bool {
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

/** Verify gate helper reused by API layer. */
function strip_markdown_fences(string $html): string {
    $html = trim($html);
    if (str_starts_with($html, '```')) {
        $html = preg_replace('/^```(?:html)?\s*\n?/', '', $html);
        $html = preg_replace('/\n?```\s*$/', '', $html);
    }
    return trim($html);
}
