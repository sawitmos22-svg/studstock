<?php
declare(strict_types=1);

/*
 * Shared security helpers: login throttling, session checks and CSRF.
 * Kept out of config.php so the live server's config (database password) is never touched.
 */

const LOGIN_MAX_FAILURES_PER_USER = 5;
const LOGIN_MAX_FAILURES_PER_IP = 20;
const LOGIN_LOCK_MINUTES = 15;
const SESSION_IDLE_SECONDS = 12 * 60 * 60;
// password_verify() against this when the user does not exist, so both cases take the same time
const LOGIN_DUMMY_HASH = '$2y$10$0hVKcU.qyiPUriPTrsGVxuxnCsuwCyJgadV0Rz1X.A8fXMVgkNbTm';

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/** True when too many failed logins for this username or this address in the last few minutes. */
function login_is_locked(PDO $pdo, string $username): bool
{
    $byUser = $pdo->prepare(
        "SELECT COUNT(*) FROM activity_logs
         WHERE event_type = 'LOGIN_FAILED' AND LOWER(username) = LOWER(?)
           AND created_at > NOW() - INTERVAL " . LOGIN_LOCK_MINUTES . " MINUTE
           AND id > COALESCE((SELECT MAX(id) FROM activity_logs
                              WHERE event_type = 'LOGIN' AND LOWER(username) = LOWER(?)), 0)"
    );
    $byUser->execute([$username, $username]);
    if ((int) $byUser->fetchColumn() >= LOGIN_MAX_FAILURES_PER_USER) {
        return true;
    }
    $ip = client_ip();
    if ($ip === '') {
        return false;
    }
    $byIp = $pdo->prepare(
        "SELECT COUNT(*) FROM activity_logs
         WHERE event_type = 'LOGIN_FAILED' AND details LIKE ?
           AND created_at > NOW() - INTERVAL " . LOGIN_LOCK_MINUTES . " MINUTE"
    );
    $byIp->execute(['%· IP ' . addcslashes($ip, '%_\\')]);
    return (int) $byIp->fetchColumn() >= LOGIN_MAX_FAILURES_PER_IP;
}

function password_fingerprint(string $passwordHash): string
{
    return hash('sha256', $passwordHash);
}

/** Session cookie that scripts cannot read and other sites cannot send along. */
function harden_session_cookie(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
        return;
    }
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? '')) === 'on'
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires' => 0,
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'],
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function end_session(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Runs after require_login(): signs the user out when idle too long, when the account's
 * password was changed since this session signed in, or when the account was disabled,
 * and keeps the role in the session in step with the database.
 */
function enforce_session(bool $api): void
{
    $signOut = static function () use ($api): never {
        end_session();
        if ($api) {
            http_response_code(401);
            echo json_encode(['error' => 'หมดเวลาการใช้งาน กรุณาเข้าสู่ระบบใหม่'], JSON_UNESCAPED_UNICODE);
        } else {
            header('Location: index.php');
        }
        exit;
    };

    $now = time();
    if (isset($_SESSION['last_seen']) && $now - (int) $_SESSION['last_seen'] > SESSION_IDLE_SECONDS) {
        $signOut();
    }
    $statement = db()->prepare('SELECT username, full_name, role, active, password_hash FROM users WHERE id = ? LIMIT 1');
    $statement->execute([$_SESSION['user']['id']]);
    $account = $statement->fetch();
    if (!$account || (int) $account['active'] !== 1) {
        $signOut();
    }
    $fingerprint = password_fingerprint((string) $account['password_hash']);
    if (!isset($_SESSION['pw'])) {
        $_SESSION['pw'] = $fingerprint; // sessions from before this check: adopt, do not sign everyone out
    } elseif (!hash_equals($_SESSION['pw'], $fingerprint)) {
        $signOut();
    }
    $_SESSION['user']['username'] = $account['username'];
    $_SESSION['user']['full_name'] = $account['full_name'];
    $_SESSION['user']['role'] = $account['role'];
    $_SESSION['last_seen'] = $now;
}

function csrf_token_valid($token): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && is_string($expected) && $expected !== '' && hash_equals($expected, $token);
}
