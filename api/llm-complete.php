<?php
/**
 * Valoric — Thin LLM proxy.
 * The ONLY server-side piece of the fission pipeline: forwards one chat
 * completion with the auth header (the API key never reaches the client).
 * The client fans out N calls in parallel; each call is one direction.
 *
 * POST /api/llm-complete  { system, user, temperature?, max_tokens? }
 * → { content, error }
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input) || !is_string($input['system'] ?? null) || !is_string($input['user'] ?? null)) {
    json_response(['error' => 'Body must be JSON with string "system" and "user".'], 400);
    exit;
}

if (LLM_API_KEY === '') {
    json_response(['content' => '', 'error' => 'No API key configured. Set OPENAI_API_KEY or CEREBRAS_API_KEY in .env.local.'], 200);
    exit;
}

$payload = [
    'model' => LLM_MODEL,
    'messages' => [
        ['role' => 'system', 'content' => $input['system']],
        ['role' => 'user', 'content' => $input['user']],
    ],
    'temperature' => isset($input['temperature']) ? (float)$input['temperature'] : 0.8,
    'max_tokens' => isset($input['max_tokens']) ? (int)$input['max_tokens'] : 8000,
];

$ch = curl_init(LLM_BASE_URL . '/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . LLM_API_KEY,
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 120,
]);

$body = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$cerr = curl_error($ch);
curl_close($ch);

if ($body === false) {
    json_response(['content' => '', 'error' => 'LLM request failed: ' . $cerr], 200);
    exit;
}

$data = json_decode($body, true);
if ($status >= 400) {
    $msg = $data['error']['message'] ?? "HTTP {$status}";
    json_response(['content' => '', 'error' => $msg], 200);
    exit;
}

$content = $data['choices'][0]['message']['content'] ?? '';
json_response(['content' => $content, 'error' => null], 200);
