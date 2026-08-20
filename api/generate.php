<?php
/**
 * Valoric — Generation API
 * POST /api/generate  {brief} → {brief, publicKey, versions[], summary}
 * Six parallel LLM calls → gates → Ed25519 sign → registry.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// --- Auth ---
$uid = current_user_id();
if (!$uid) {
    json_response(['error' => 'Sign in to generate.', 'authRequired' => true], 401);
}
$user = (new Registry())->get_user($uid);
if (!$user) {
    logout();
    json_response(['error' => 'Sign in to generate.', 'authRequired' => true], 401);
}

// --- Input ---
$body = json_decode(file_get_contents('php://input') ?? '{}', true);
$brief = trim($body['brief'] ?? '');
if ($brief === '') {
    json_response(['error' => 'Brief is required.'], 400);
}

// --- Usage limit ---
$check = can_generate($uid);
if (!$check['allowed']) {
    json_response([
        'error' => "You've used {$check['used']}/{$check['limit']} generations this month. Upgrade to Pro for more.",
        'usageLimit' => true,
        'used' => $check['used'],
        'limit' => $check['limit'],
        'plan' => $check['plan'],
    ], 429);
}

// --- Build 6 parallel jobs ---
$briefHash = sha256_hex($brief);
$jobs = [];
for ($i = 0; $i < NUM_VERSIONS; $i++) {
    $jobs[] = [
        'system' => build_golem_prompt($brief, $i, NUM_VERSIONS),
        'user' => "Generate a landing page for: {$brief}",
        'temperature' => 0.8,
        'max_tokens' => 8000,
    ];
}

// --- Run in parallel ---
$results = llm_complete_parallel($jobs);

// --- Process each version: gates → sign → register ---
$versions = [];
$passed = 0;
$publicKey = valoric_public_key_b64();
$now = (int)(microtime(true) * 1000);
$registry = new Registry();
$userId = $user['id'];
$teamId = $user['team_id'] ?? null;

foreach ($results as $i => $res) {
    $html = strip_markdown_fences($res['content'] ?? '');

    if ($res['error'] ?? null) {
        $versions[] = [
            'versionIndex' => $i,
            'html' => $html,
            'passed' => false,
            'failures' => [['rule' => 'generation_error', 'path' => 'llm', 'msg' => $res['error']]],
        ];
        continue;
    }

    $gateResults = run_all_gates($html);
    $gateFailures = gate_failures($gateResults);
    $didPass = all_passed($gateResults);

    $version = [
        'versionIndex' => $i,
        'html' => $html,
        'passed' => $didPass,
        'failures' => array_map(fn($f) => ['rule' => $f['rule'], 'path' => $f['path'], 'msg' => $f['msg']], $gateFailures),
    ];

    if ($didPass) {
        $appId = new_app_id();
        $irJson = json_encode(['version' => 0, 'brief' => $brief, 'variation' => $i], JSON_UNESCAPED_SLASHES);
        $doc = create_signed_document($irJson, $html);
        $url = "https://{$appId}.valoric.app";

        $registry->set([
            'app_id' => $appId,
            'user_id' => $userId,
            'team_id' => $teamId,
            'brief' => $brief,
            'brief_hash' => $briefHash,
            'ir_hash' => sha256_hex($irJson),
            'html_hash' => sha256_hex($html),
            'signature' => $doc['signature'],
            'slug' => null,
            'html' => $html,
            'status' => 'draft',
            'url' => $url,
            'created_at' => $now,
        ]);

        $deploymentSig = sign_deployment([
            'appId' => $appId,
            'url' => $url,
            'htmlHash' => sha256_hex($html),
            'timestamp' => $now,
        ]);

        $version['document'] = [
            'appId' => $appId,
            'url' => $url,
            'signature' => $deploymentSig,
            'publicKey' => $doc['public_key'],
            'generatedAt' => $doc['generated_at'],
        ];
        $passed++;
    }

    $versions[] = $version;
}

// --- Record usage (one generation regardless of version count) ---
record_generation($uid);

json_response([
    'brief' => $brief,
    'publicKey' => $publicKey,
    'versions' => $versions,
    'summary' => [
        'total' => NUM_VERSIONS,
        'passed' => $passed,
        'failed' => NUM_VERSIONS - $passed,
    ],
]);
