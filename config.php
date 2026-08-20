<?php
/**
 * Valoric — Configuration & Env Loading
 * Loads .env (or .env.local) into $_ENV, defines app constants.
 */

declare(strict_types=1);

function valoric_load_env(string $dir): void {
    $file = $dir . '/.env.local';
    if (!file_exists($file)) {
        $file = $dir . '/.env';
    }
    if (!file_exists($file)) return;

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        if (!str_contains($line, '=')) continue;
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val);
        // strip surrounding quotes
        if (preg_match('/^["\']/', $val) && preg_match('/["\']$/', $val)) {
            $val = substr($val, 1, -1);
        }
        $_ENV[$key] = $val;
        putenv("{$key}={$val}");
    }
}

function env(string $key, $default = null) {
    $v = $_ENV[$key] ?? getenv($key);
    return $v === false || $v === null ? $default : $v;
}

// --- Bootstrap env from project root ---
define('VALORIC_ROOT', dirname(__FILE__));
valoric_load_env(VALORIC_ROOT);

// --- Core constants ---
define('VALORIC_VERSION', '0.1.0');
define('DB_PATH', VALORIC_ROOT . '/data/valoric.db');
define('DEPLOY_BASE_URL', env('DEPLOY_BASE_URL', 'http://localhost:8000'));

// --- AI provider ---
define('CEREBRAS_API_KEY', env('CEREBRAS_API_KEY', ''));
define('OPENAI_API_KEY', env('OPENAI_API_KEY', ''));
define('LLM_API_KEY', CEREBRAS_API_KEY ?: OPENAI_API_KEY);
define('LLM_BASE_URL', CEREBRAS_API_KEY ? 'https://api.cerebras.ai/v1' : 'https://api.openai.com/v1');
define('LLM_MODEL', CEREBRAS_API_KEY ? env('CEREBRAS_MODEL', 'llama-3.3-70b') : env('OPENAI_MODEL', 'gpt-4o'));

// --- Signing ---
define('VALORIC_SIGNING_KEY', env('VALORIC_SIGNING_KEY', ''));

// --- Auth ---
define('AUTH_SECRET', env('AUTH_SECRET', 'valoric-insecure-dev-secret-change-me'));
define('APP_URL', env('APP_URL', 'http://localhost:8000'));
