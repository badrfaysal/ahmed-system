<?php
declare(strict_types=1);

if (!defined('FP_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

date_default_timezone_set('Africa/Cairo');

// Security headers
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

// Isolated session so it never collides with the parent Laravel app
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('FP_SHOP_SESSID');
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 12,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Exact 2-decimal rounding and integer piaster (cents) conversion
 */
function fp_to_cents(float|int|string $amount): int
{
    return (int) round(((float) $amount) * 100);
}

function fp_from_cents(int $cents): float
{
    return round($cents / 100, 2);
}

function fp_r2(float|int|string $amount): float
{
    return fp_from_cents(fp_to_cents($amount));
}

function fp_fmt(float|int|string $amount): string
{
    return number_format(fp_r2($amount), 2, '.', ',');
}

function fp_today(): string
{
    return date('Y-m-d');
}

function fp_now_time(): string
{
    return date('H:i:s');
}

/**
 * Load DB credentials from parent Laravel .env (or optional local config.local.php)
 */
function fp_db_config(): array
{
    $localFile = __DIR__ . '/config.local.php';
    if (is_file($localFile)) {
        $cfg = require $localFile;
        if (is_array($cfg)) {
            return $cfg;
        }
    }

    $candidates = [
        dirname(__DIR__, 2) . '/.env',
        dirname(__DIR__) . '/.env',
    ];
    $env = [];
    foreach ($candidates as $envPath) {
        if (is_file($envPath) && is_readable($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (is_array($lines)) {
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                        continue;
                    }
                    [$k, $v] = explode('=', $line, 2);
                    $k = trim($k);
                    $v = trim($v);
                    if (strlen($v) >= 2 && (
                        ($v[0] === '"' && substr($v, -1) === '"') ||
                        ($v[0] === "'" && substr($v, -1) === "'")
                    )) {
                        $v = substr($v, 1, -1);
                    }
                    $env[$k] = $v;
                }
            }
            break;
        }
    }

    return [
        'host'     => $env['DB_HOST'] ?? '127.0.0.1',
        'port'     => $env['DB_PORT'] ?? '3306',
        'database' => $env['DB_DATABASE'] ?? '',
        'username' => $env['DB_USERNAME'] ?? 'root',
        'password' => $env['DB_PASSWORD'] ?? '',
        'charset'  => 'utf8mb4',
    ];
}

/**
 * Singleton PDO connection
 */
function fp_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = fp_db_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['database'],
        $cfg['charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

    return $pdo;
}

/**
 * CSRF protection
 */
function fp_csrf_token(): string
{
    if (empty($_SESSION['fp_csrf'])) {
        $_SESSION['fp_csrf'] = bin2hex(random_bytes(24));
    }
    return (string) $_SESSION['fp_csrf'];
}

function fp_verify_csrf(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    $expected = $_SESSION['fp_csrf'] ?? '';
    if ($expected === '' || !is_string($sent) || !hash_equals($expected, $sent)) {
        fp_json(['ok' => false, 'error' => 'انتهت صلاحية الجلسة (CSRF). حدّث الصفحة وحاول مرة أخرى.'], 419);
    }
}

/**
 * Session auth helpers
 */
function fp_current_user(?PDO $pdo = null): ?array
{
    $uid = (int) ($_SESSION['fp_user_id'] ?? 0);
    if ($uid <= 0) {
        return null;
    }
    $pdo = $pdo ?? fp_pdo();
    $stmt = $pdo->prepare('SELECT id, username, display_name, role, is_active FROM fp_users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $u = $stmt->fetch();
    if (!$u || (int) $u['is_active'] !== 1) {
        unset($_SESSION['fp_user_id']);
        return null;
    }
    return [
        'id'           => (int) $u['id'],
        'username'     => (string) $u['username'],
        'display_name' => (string) $u['display_name'],
        'role'         => (string) $u['role'],
    ];
}

function fp_require_auth(PDO $pdo): array
{
    $u = fp_current_user($pdo);
    if (!$u) {
        fp_json(['ok' => false, 'error' => 'يرجى تسجيل الدخول أولاً.', 'auth_required' => true], 401);
    }
    return $u;
}

function fp_require_owner(PDO $pdo): array
{
    $u = fp_require_auth($pdo);
    if ($u['role'] !== 'owner') {
        fp_json(['ok' => false, 'error' => 'غير مصرح — هذه الصلاحية خاصة بحساب المالك فقط.'], 403);
    }
    return $u;
}

/**
 * JSON response helper
 */
function fp_json(array $payload, int $status = 200): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

function fp_request_body(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

function fp_get_setting(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare('SELECT s_value FROM fp_settings WHERE s_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? (string) $val : $default;
}

function fp_set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('INSERT INTO fp_settings (s_key, s_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE s_value = VALUES(s_value), updated_at = NOW()');
    $stmt->execute([$key, $value]);
}
