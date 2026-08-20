<?php
/**
 * Valoric — Forgot password endpoint.
 * No email provider wired in this build; acknowledge without leaking which emails exist.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

$body = json_decode(file_get_contents('php://input') ?? '{}', true);
$email = trim($body['email'] ?? '');

// Always respond success to avoid user enumeration. A real build sends a reset link.
json_response(['ok' => true, 'message' => 'If an account exists, a reset link has been sent.']);
