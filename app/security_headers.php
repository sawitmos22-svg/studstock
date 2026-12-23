<?php
if (!defined('APP_CSP_NONCE')) {
    define('APP_CSP_NONCE', base64_encode(random_bytes(18)));
}
$cspNonce = APP_CSP_NONCE;

header_remove('X-Powered-By');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(self), microphone=(), geolocation=(), payment=(), usb=()');
header('Cross-Origin-Opener-Policy: same-origin');
header(
    "Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; "
    . "form-action 'self'; script-src 'self' 'nonce-{$cspNonce}'; "
    . "style-src 'self' https://fonts.googleapis.com; "
    . "font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob:; connect-src 'self'"
);

$isHttps = strtolower((string) ($_SERVER['HTTPS'] ?? '')) === 'on'
    || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000');
}

if (function_exists('harden_session_cookie')) {
    harden_session_cookie();
}
