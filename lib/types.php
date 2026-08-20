<?php
/**
 * Valoric — Branded ID constructors (TS branded types → PHP functions).
 * Mirrors lib/types.ts. The "closed set" of valid token values lives here too.
 */

declare(strict_types=1);

// Branded ID constructors — the only way to mint these ids.
function App_id(string $s): string { return 'app:' . $s; }
function Brief_hash(string $s): string { return 'bh:' . $s; }
function Ir_hash(string $s): string { return 'ir:' . $s; }
function Html_hash(string $s): string { return 'hh:' . $s; }
function Signature(string $s): string { return 'sig:' . $s; }

// Convenience: mint a fresh app id.
function new_app_id(): string { return App_id(valoric_id(21)); }

// === The closed design token set (VALID_HEX_VALUES in TS) ===
const COLOR_TOKENS = [
    'bg' => '#0E0E10',
    'surface' => '#17171C',
    'surface2' => '#1F1F26',
    'border' => '#2C2C35',
    'borderStrong' => '#3A3A45',
    'text' => '#EDEDF0',
    'textDim' => '#9A9AA6',
    'textFaint' => '#63636E',
    'accent' => '#5C7CFF',
    'accentHover' => '#7192FF',
    'accentPressed' => '#4665E0',
    'danger' => '#FF5C5C',
];

const VALID_HEX_VALUES = COLOR_TOKENS;

const TYPE_TOKENS = [
    'display' => 28, 'title' => 20, 'heading' => 15,
    'body' => 13, 'label' => 12, 'caption' => 11,
];

const SPACING_TOKENS = [
    's2' => 2, 's4' => 4, 's8' => 8, 's12' => 12, 's16' => 16,
    's24' => 24, 's32' => 32, 's48' => 48, 's64' => 64,
];

const VALID_SPACING_VALUES = [2, 4, 8, 12, 16, 24, 32, 48, 64];
const VALID_TYPE_VALUES = [28, 20, 15, 13, 12, 11];
