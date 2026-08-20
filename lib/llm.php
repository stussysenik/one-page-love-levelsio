<?php
/**
 * Valoric — LLM Client
 * OpenAI-compatible chat completions, with curl_multi parallel support
 * (replaces Promise.all in the TS version).
 */

declare(strict_types=1);

/**
 * Single chat completion call.
 * @return array{content:string, error:string|null}
 */
function llm_complete(string $systemPrompt, string $userMessage, float $temperature = 0.8, int $maxTokens = 8000): array {
    if (LLM_API_KEY === '') {
        return ['content' => '', 'error' => 'No API key configured. Set OPENAI_API_KEY or CEREBRAS_API_KEY in .env.local.'];
    }

    $payload = [
        'model' => LLM_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userMessage],
        ],
        'temperature' => $temperature,
        'max_tokens' => $maxTokens,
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

    if ($body === false) {
        return ['content' => '', 'error' => 'LLM request failed: ' . $cerr];
    }

    $data = json_decode($body, true);
    if ($status >= 400) {
        $msg = $data['error']['message'] ?? "HTTP {$status}";
        return ['content' => '', 'error' => $msg];
    }

    $content = $data['choices'][0]['message']['content'] ?? '';
    return ['content' => $content, 'error' => null];
}

/**
 * Run N completions in parallel via curl_multi.
 * @param array $jobs array of ['system'=>..., 'user'=>...]
 * @return array array of ['content'=>..., 'error'=>...]
 */
function llm_complete_parallel(array $jobs): array {
    if (!$jobs) return [];
    if (LLM_API_KEY === '') {
        return array_fill(0, count($jobs), ['content' => '', 'error' => 'No API key configured.']);
    }

    $mh = curl_multi_init();
    $handles = [];
    $payloads = [];

    foreach ($jobs as $i => $job) {
        $payload = [
            'model' => LLM_MODEL,
            'messages' => [
                ['role' => 'system', 'content' => $job['system']],
                ['role' => 'user', 'content' => $job['user']],
            ],
            'temperature' => $job['temperature'] ?? 0.8,
            'max_tokens' => $job['max_tokens'] ?? 8000,
        ];
        $payloads[$i] = $payload;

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
        curl_multi_add_handle($mh, $ch);
        $handles[$i] = $ch;
    }

    // Event loop.
    $running = null;
    do {
        curl_multi_exec($mh, $running);
        curl_multi_select($mh);
    } while ($running > 0);

    $results = [];
    foreach ($handles as $i => $ch) {
        $body = curl_multi_getcontent($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_multi_remove_handle($mh, $ch);

        if ($body === false) {
            $results[$i] = ['content' => '', 'error' => 'Request failed: ' . $cerr];
            continue;
        }
        $data = json_decode($body, true);
        if ($status >= 400) {
            $msg = $data['error']['message'] ?? "HTTP {$status}";
            $results[$i] = ['content' => '', 'error' => $msg];
            continue;
        }
        $results[$i] = [
            'content' => $data['choices'][0]['message']['content'] ?? '',
            'error' => null,
        ];
    }
    curl_multi_close($mh);
    return $results;
}

const NUM_VERSIONS = 6;
