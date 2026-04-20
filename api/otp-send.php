<?php
/**
 * POST /api/otp-send.php
 * Body: { "email": "user@example.com" }
 * 
 * Generates OTP, stores it, sends via SMTP.
 * For waitlist AND login.
 */

require_once __DIR__ . '/../config.php';
handle_preflight();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(['ok' => false, 'error' => 'method not allowed'], 405);
}

// Rate limit: 5 OTP sends per hour per IP
if (!rate_limit_check('otp_' . client_ip(), 5)) {
    send_json(['ok' => false, 'error' => 'too many requests — try again later'], 429);
}

$input = json_decode(file_get_contents('php://input'), true);
$email = sanitize_email($input['email'] ?? '');

if (!$email) {
    send_json(['ok' => false, 'error' => 'invalid email address'], 400);
}

// Block disposable email domains
$disposable = ['tempmail.com','guerrillamail.com','throwaway.email','mailinator.com',
    'yopmail.com','trashmail.com','fakeinbox.com','sharklasers.com','guerrillamailblock.com',
    'grr.la','dispostable.com','maildrop.cc','10minutemail.com'];
$domain = substr($email, strrpos($email, '@') + 1);
if (in_array($domain, $disposable)) {
    send_json(['ok' => false, 'error' => 'disposable email not allowed'], 400);
}

$otp = generate_otp();
$expires = time() + OTP_EXPIRY;

// Store OTP
$otps = read_json_file(OTP_FILE);
// Remove expired + existing for this email
$otps = array_values(array_filter($otps, fn($o) => $o['expires'] > time() && $o['email'] !== $email));
$otps[] = [
    'email' => $email,
    'code' => password_hash($otp, PASSWORD_BCRYPT),
    'expires' => $expires,
    'ip' => client_ip(),
    'created_at' => date('c'),
];
write_json_file(OTP_FILE, $otps);

// Send email via SMTP using cURL (no PHPMailer needed)
$sent = send_otp_email($email, $otp);

if ($sent) {
    send_json(['ok' => true, 'message' => 'OTP sent to your email', 'expires_in' => OTP_EXPIRY]);
} else {
    send_json(['ok' => false, 'error' => 'failed to send email — try again'], 500);
}

function send_otp_email($to, $otp) {
    // Use PHP mail() as fallback, or SMTP via cURL
    $subject = "AutoSE7EN — Your verification code: $otp";
    $body = "
    <div style='font-family:monospace;max-width:480px;margin:0 auto;padding:32px;background:#0a0d12;color:#f8fafc;border:1px solid #222;border-radius:8px;'>
        <div style='text-align:center;margin-bottom:24px;'>
            <h1 style='color:#ccff00;font-size:24px;margin:0;'>AUTOSE7EN</h1>
        </div>
        <p style='color:#8b949e;font-size:14px;line-height:1.6;'>Your verification code is:</p>
        <div style='text-align:center;margin:24px 0;'>
            <span style='font-size:36px;font-weight:700;letter-spacing:8px;color:#ccff00;background:#1a1d24;padding:16px 32px;border-radius:8px;border:1px solid #333;display:inline-block;'>$otp</span>
        </div>
        <p style='color:#8b949e;font-size:12px;line-height:1.6;'>This code expires in 5 minutes. If you didn't request this, ignore this email.</p>
        <div style='margin-top:24px;padding-top:16px;border-top:1px solid #222;text-align:center;'>
            <span style='color:#555;font-size:11px;'>AutoSE7EN — Autonomous Agent Infrastructure</span>
        </div>
    </div>";

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . SMTP_FROM_NAME . " <" . SMTP_USER . ">\r\n";

    return @mail($to, $subject, $body, $headers);
}
