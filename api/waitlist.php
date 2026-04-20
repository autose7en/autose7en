<?php
/**
 * POST /api/waitlist.php
 * Body: { "type": "email" | "wallet", "value": "..." }
 */

require_once __DIR__ . '/../config.php';

handle_preflight();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(['ok' => false, 'error' => 'method not allowed'], 405);
}

// Rate limit: 10 waitlist signups per hour per IP
if (!rate_limit_check('waitlist_' . client_ip(), 10)) {
    send_json(['ok' => false, 'error' => 'too many requests'], 429);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    send_json(['ok' => false, 'error' => 'invalid body'], 400);
}

$type = $input['type'] ?? '';
$value = $input['value'] ?? '';

if ($type === 'email') {
    $email = sanitize_email($value);
    if (!$email) send_json(['ok' => false, 'error' => 'invalid email'], 400);
    $entry = [
        'type' => 'email',
        'value' => $email,
        'ip' => client_ip(),
        'ua' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 200),
        'created_at' => date('c'),
    ];
} elseif ($type === 'wallet') {
    $wallet = sanitize_solana_address($value);
    if (!$wallet) send_json(['ok' => false, 'error' => 'invalid wallet address'], 400);
    $entry = [
        'type' => 'wallet',
        'value' => $wallet,
        'ip' => client_ip(),
        'ua' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 200),
        'created_at' => date('c'),
    ];
} else {
    send_json(['ok' => false, 'error' => 'invalid type'], 400);
}

// Load existing, check duplicates
$list = read_json_file(WAITLIST_FILE);

foreach ($list as $existing) {
    if ($existing['type'] === $entry['type'] && strtolower($existing['value']) === strtolower($entry['value'])) {
        send_json(['ok' => true, 'message' => 'already on waitlist', 'duplicate' => true]);
    }
}

$list[] = $entry;
write_json_file(WAITLIST_FILE, $list);

send_json([
    'ok' => true,
    'message' => 'reserved',
    'position' => count($list),
]);
