<?php
/**
 * Valoric — Quality Gates
 * Every generated artifact must pass. Failures name their rule.
 * Ported verbatim from lib/gates.ts.
 */

declare(strict_types=1);

/** G1: Token purity — no hex literals outside the closed set. */
function gate_token_purity(string $html): array {
    if (!preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $html, $matches, PREG_OFFSET_CAPTURE)) {
        return ['pass' => true];
    }
    $valid = array_map('strtolower', VALID_HEX_VALUES);
    foreach ($matches[0] as [$hex, $offset]) {
        if (!in_array(strtolower($hex), $valid, true)) {
            return [
                'pass' => false,
                'rule' => 'token_hex_illegal',
                'path' => 'offset:' . $offset,
                'msg' => "Illegal hex color \"{$hex}\" found. All colors must derive from the Valoric token set.",
            ];
        }
    }
    return ['pass' => true];
}

/** G2: Responsive — must have mobile breakpoints. */
function gate_responsive(string $html): array {
    if (!str_contains($html, '@media')) {
        return [
            'pass' => false,
            'rule' => 'responsive_missing',
            'path' => 'document',
            'msg' => 'No responsive breakpoints found. Must include @media queries for 320px, 768px, 1440px.',
        ];
    }
    return ['pass' => true];
}

/** G3: Depth — minimum component count. */
function gate_depth(string $html): array {
    $sectionCount = preg_match_all('/<(section|header|footer|main|article|div\s+class="valoric-section")/', $html);
    if ($sectionCount < 3) {
        return [
            'pass' => false,
            'rule' => 'depth_insufficient',
            'path' => 'document',
            'msg' => "Only {$sectionCount} structural sections found. Minimum 3 required for a complete landing page.",
        ];
    }
    return ['pass' => true];
}

/** G4: Content — no placeholder text. */
function gate_content(string $html): array {
    $lower = strtolower($html);
    foreach (['lorem ipsum', 'todo', 'fixme', 'xxx', 'your text here'] as $p) {
        if (str_contains($lower, $p)) {
            return [
                'pass' => false,
                'rule' => 'content_placeholder',
                'path' => 'document',
                'msg' => "Placeholder text \"{$p}\" found. All content must be meaningful.",
            ];
        }
    }
    // "placeholder" but not CSS ::placeholder or HTML placeholder="..."
    if (preg_match('/(?<!::)\bplaceholder\b(?!\s*=\s*["\'])/i', $html)) {
        return [
            'pass' => false,
            'rule' => 'content_placeholder',
            'path' => 'document',
            'msg' => 'Placeholder text "placeholder" found. All content must be meaningful.',
        ];
    }
    return ['pass' => true];
}

/** G5: CTA presence — must have at least one call to action. */
function gate_cta(string $html): array {
    $hasClass = preg_match('/class="[^"]*valoric-btn[^"]*"/', $html);
    $hasCTA = preg_match('/<(a|button)[^>]*>[\s\S]*?(get started|sign up|try|start|buy|subscribe|contact|download)[\s\S]*?<\/(a|button)>/i', $html);
    if (!$hasClass && !$hasCTA) {
        return [
            'pass' => false,
            'rule' => 'cta_missing',
            'path' => 'document',
            'msg' => 'No call-to-action button found. Every landing page needs at least one CTA.',
        ];
    }
    return ['pass' => true];
}

function all_gate_functions(): array {
    return ['gate_token_purity', 'gate_responsive', 'gate_depth', 'gate_content', 'gate_cta'];
}

/** Run ALL gates. Returns array of results. */
function run_all_gates(string $html): array {
    $results = [];
    foreach (all_gate_functions() as $fn) {
        $results[] = $fn($html);
    }
    return $results;
}

function all_passed(array $results): bool {
    foreach ($results as $r) {
        if (!$r['pass']) return false;
    }
    return true;
}

function gate_failures(array $results): array {
    return array_values(array_filter($results, fn($r) => !$r['pass']));
}
