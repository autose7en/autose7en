<?php
/**
 * AutoSE7EN — config template
 * 
 * Copy this file to `config.php` and fill in your real keys.
 * NEVER commit the actual config.php to git.
 */

/* ============================================================
   Claude API
   ============================================================ */
define('CLAUDE_API_KEY', 'sk-ant-YOUR-KEY-HERE');
define('CLAUDE_MODEL', 'claude-sonnet-4-5-20250929');

/* ============================================================
   Email / OTP — SMTP for sending OTP codes
   ============================================================ */
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 465);
define('SMTP_USER', 'noreply@yourdomain.com');
define('SMTP_PASS', 'YOUR_EMAIL_PASSWORD');
define('SMTP_FROM_NAME', 'AutoSE7EN');
define('OTP_EXPIRY', 300);    // 5 minutes
define('OTP_LENGTH', 6);

/* ============================================================
   Session / Auth
   ============================================================ */
define('SESSION_SECRET', 'GENERATE_A_RANDOM_64_CHAR_STRING');
define('SESSION_TTL', 7 * 24 * 60 * 60);

/* ============================================================
   Admin
   ============================================================ */
define('ADMIN_EMAIL', 'admin@yourdomain.com');
define('ADMIN_KEY', 'GENERATE_A_DIFFERENT_RANDOM_KEY');

/* ============================================================
   Stripe (optional)
   ============================================================ */
define('STRIPE_SECRET_KEY', '');
define('STRIPE_PUBLISHABLE_KEY', '');

/* ============================================================
   Solana RPC
   ============================================================ */
define('SOLANA_RPC', 'https://api.mainnet-beta.solana.com');
define('AS7_MINT_ADDRESS', '');
define('MIN_HOLDER_BALANCE', 1000);

/* ============================================================
   Paths
   ============================================================ */
define('DATA_DIR', __DIR__ . '/data');
define('WAITLIST_FILE', DATA_DIR . '/waitlist.json');
define('USERS_FILE', DATA_DIR . '/users.json');
define('OTP_FILE', DATA_DIR . '/otp.json');
define('SESSIONS_FILE', DATA_DIR . '/sessions.json');

/* ============================================================
   Rate limits
   ============================================================ */
define('RATE_LIMIT_PER_HOUR', 60);
define('MAX_MESSAGE_LENGTH', 8000);

/* ============================================================
   CORS
   ============================================================ */
define('ALLOWED_ORIGIN', 'https://yourdomain.com');

/* ============================================================
   Helpers (do not modify below unless you know what you're doing)
   ============================================================ */

function send_json($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
    header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    echo json_encode($data);
    exit;
}

function handle_preflight() {
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') send_json(['ok' => true]);
}

function read_json_file($path) {
    if (!file_exists($path)) return [];
    $raw = @file_get_contents($path);
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function write_json_file($path, $data) {
    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $tmp = $path . '.tmp';
    file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    rename($tmp, $path);
}

function client_ip() {
    return trim($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function sanitize_email($email) {
    $email = trim(strtolower($email));
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
}

function sanitize_solana_address($addr) {
    $addr = trim($addr);
    if (preg_match('/^[1-9A-HJ-NP-Za-km-z]{32,44}$/', $addr)) return $addr;
    return null;
}

function rate_limit_check($key, $max, $window = 3600) {
    $file = DATA_DIR . '/rate_' . md5($key) . '.json';
    $now = time();
    $data = read_json_file($file);
    $data = array_filter($data, fn($ts) => $ts > $now - $window);
    if (count($data) >= $max) return false;
    $data[] = $now;
    write_json_file($file, array_values($data));
    return true;
}

function generate_otp() {
    return str_pad(random_int(0, 999999), OTP_LENGTH, '0', STR_PAD_LEFT);
}

function generate_token() {
    return bin2hex(random_bytes(32));
}

function authenticate() {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/^Bearer\s+(.+)$/i', $header, $m)) {
        $token = $m[1];
        $sessions = read_json_file(SESSIONS_FILE);
        foreach ($sessions as $s) {
            if (hash_equals($s['token'], $token) && $s['expires'] > time()) {
                return $s;
            }
        }
    }
    return null;
}

function require_auth() {
    $session = authenticate();
    if (!$session) send_json(['ok' => false, 'error' => 'unauthorized'], 401);
    return $session;
}

function require_admin() {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $key = $_GET['key'] ?? '';
    if ($key && hash_equals(ADMIN_KEY, $key)) return true;
    if (preg_match('/^Bearer\s+(.+)$/i', $header, $m)) {
        if (hash_equals(ADMIN_KEY, $m[1])) return true;
    }
    send_json(['ok' => false, 'error' => 'unauthorized'], 401);
}
