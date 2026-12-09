<?php
/**
 * Server-side "Coming Soon" gate for /fawry-shop/.
 *
 * Defaults:
 *   - Enabled (locked) immediately after deploy. Set FAWRY_COMING_SOON=0 in .env to open publicly.
 *   - Override passcode anytime via FAWRY_GATE_PASS in .env (fallback uses bcrypt hash stored below).
 *   - Visit ?gate_lock=1 to lock the current browser session again.
 */
declare(strict_types=1);

if (!defined('FP_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

const FP_GATE_DEFAULT_HASH = '$2y$10$rVjMK8yG6v79KF/wSS9hdOB9G14CMOtdi1PKUF5ysfnoVZEW6FpnK';

function fp_gate_env(string $key): ?string
{
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return (string) $val;
    }
    static $parsed = null;
    if ($parsed === null) {
        $parsed = [];
        foreach ([dirname(__DIR__, 2) . '/.env', dirname(__DIR__) . '/.env'] as $envPath) {
            if (!is_file($envPath) || !is_readable($envPath)) {
                continue;
            }
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!is_array($lines)) {
                break;
            }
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
                $parsed[$k] = $v;
            }
            break;
        }
    }
    return array_key_exists($key, $parsed) ? $parsed[$key] : null;
}

function fp_gate_is_enabled(): bool
{
    $flag = fp_gate_env('FAWRY_COMING_SOON');
    if ($flag === null) {
        return true; // Locked by default until opened via FAWRY_COMING_SOON=0
    }
    return !in_array(strtolower(trim($flag)), ['0', 'false', 'off', 'no'], true);
}

function fp_gate_verify_pass(string $input): bool
{
    if ($input === '') {
        return false;
    }
    $envPass = fp_gate_env('FAWRY_GATE_PASS');
    if ($envPass !== null && $envPass !== '') {
        if (str_starts_with($envPass, '$2y$') || str_starts_with($envPass, '$2a$') || str_starts_with($envPass, '$argon2')) {
            return password_verify($input, $envPass);
        }
        return hash_equals($envPass, $input);
    }
    return password_verify($input, FP_GATE_DEFAULT_HASH);
}

/**
 * Enforce the Coming Soon gate.
 * @param 'page'|'json'|'raw' $mode
 */
function fp_enforce_coming_soon_gate(string $mode = 'page'): void
{
    if (PHP_SAPI === 'cli' || !fp_gate_is_enabled()) {
        return;
    }

    if ($mode === 'page' && isset($_GET['gate_lock']) && $_GET['gate_lock'] === '1') {
        unset($_SESSION['fp_gate_ok']);
        $cleanUrl = strtok((string) ($_SERVER['REQUEST_URI'] ?? './'), '?') ?: './';
        header('Location: ' . $cleanUrl, true, 303);
        exit;
    }

    if (!empty($_SESSION['fp_gate_ok'])) {
        return;
    }

    if ($mode === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode([
            'ok'          => false,
            'coming_soon' => true,
            'error'       => 'هذا القسم غير متاح حالياً — قادم قريباً.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($mode === 'raw') {
        http_response_code(403);
        exit('Coming Soon');
    }

    $err = null;
    $showForm = false;
    $now = time();
    $lockedUntil = (int) ($_SESSION['fp_gate_lock_until'] ?? 0);

    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['fp_gate_submit'])) {
        $showForm = true;
        $tok = (string) ($_POST['fp_gate_csrf'] ?? '');
        if ($tok === '' || !hash_equals(fp_csrf_token(), $tok)) {
            $err = 'انتهت صلاحية الجلسة — أعد المحاولة.';
        } elseif ($lockedUntil > $now) {
            $wait = $lockedUntil - $now;
            $err = "محاولات كثيرة خاطئة — حاول مرة أخرى بعد {$wait} ثانية.";
        } else {
            $pass = trim((string) ($_POST['fp_gate_pass'] ?? ''));
            if (fp_gate_verify_pass($pass)) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }
                $_SESSION['fp_gate_ok'] = true;
                unset($_SESSION['fp_gate_fails'], $_SESSION['fp_gate_lock_until']);
                $target = strtok((string) ($_SERVER['REQUEST_URI'] ?? './'), '?') ?: './';
                header('Location: ' . $target, true, 303);
                exit;
            }
            $fails = ((int) ($_SESSION['fp_gate_fails'] ?? 0)) + 1;
            $_SESSION['fp_gate_fails'] = $fails;
            if ($fails >= 5) {
                $_SESSION['fp_gate_lock_until'] = $now + 30;
                $_SESSION['fp_gate_fails'] = 0;
                $err = 'محاولات كثيرة خاطئة — يرجى الانتظار 30 ثانية.';
            } else {
                $err = 'كلمة المرور غير صحيحة.';
            }
        }
    }

    $csrf = htmlspecialchars(fp_csrf_token(), ENT_QUOTES, 'UTF-8');
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');
    http_response_code(200);
    ?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>قادم قريباً</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@500;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
            background:
                radial-gradient(ellipse 75% 65% at 25% 25%, rgba(30, 162, 146, 0.22), transparent 60%),
                radial-gradient(ellipse 65% 60% at 80% 78%, rgba(232, 177, 70, 0.14), transparent 60%),
                linear-gradient(145deg, #072e2b, #0e4e48 55%, #083733);
            color: #f3fbf9;
        }
        .card {
            width: 100%;
            max-width: 440px;
            background: rgba(8, 46, 42, 0.84);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 24px;
            padding: 38px 30px 30px;
            text-align: center;
            box-shadow: 0 28px 64px rgba(0, 0, 0, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.16);
            animation: popIn .42s cubic-bezier(.22, 1, .36, 1) both;
        }
        @keyframes popIn {
            from { opacity: 0; transform: translateY(16px) scale(.96); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .icon-wrap {
            width: 72px;
            height: 72px;
            margin: 0 auto 18px;
            border-radius: 20px;
            background: linear-gradient(135deg, #169888, #0c5e56);
            border: 1.5px solid rgba(244, 203, 114, 0.6);
            display: grid;
            place-items: center;
            color: #ffe3a0;
            box-shadow: 0 14px 32px rgba(22, 152, 136, 0.36);
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(232, 177, 70, 0.16);
            border: 1px solid rgba(244, 203, 114, 0.42);
            color: #fde4a8;
            font-size: 0.78rem;
            font-weight: 800;
            padding: 4px 14px;
            border-radius: 999px;
            margin-bottom: 14px;
        }
        .pill i {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #f5c458;
            display: inline-block;
            box-shadow: 0 0 8px #f5c458;
        }
        h1 {
            font-size: 2rem;
            font-weight: 900;
            letter-spacing: -0.2px;
            margin-bottom: 10px;
            color: #ffffff;
        }
        p {
            font-size: 0.92rem;
            line-height: 1.75;
            color: rgba(224, 245, 240, 0.84);
            margin-bottom: 24px;
        }
        .divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.12);
            margin: 0 0 16px;
        }
        .toggle-btn {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.18);
            color: rgba(230, 247, 243, 0.8);
            font-family: inherit;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 7px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: all .18s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .toggle-btn:hover {
            border-color: rgba(244, 203, 114, 0.55);
            color: #ffe3a0;
            background: rgba(255, 255, 255, 0.05);
        }
        .gate-form {
            display: none;
            margin-top: 14px;
            gap: 8px;
            flex-direction: column;
        }
        .gate-form.open { display: flex; }
        .row {
            display: flex;
            gap: 8px;
        }
        input[type="password"] {
            flex: 1;
            background: rgba(4, 26, 24, 0.8);
            border: 1.5px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 10px 14px;
            color: #fff;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 700;
            text-align: center;
            outline: none;
            transition: border-color .16s ease;
        }
        input[type="password"]:focus {
            border-color: #f4cb72;
        }
        .go-btn {
            background: linear-gradient(135deg, #eab346, #c98b1e);
            color: #072b28;
            border: none;
            border-radius: 12px;
            padding: 10px 22px;
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 900;
            cursor: pointer;
            transition: transform .15s ease, filter .15s ease;
        }
        .go-btn:hover { filter: brightness(1.06); }
        .go-btn:active { transform: scale(.96); }
        .err {
            color: #ffb4b4;
            background: rgba(214, 69, 69, 0.2);
            border: 1px solid rgba(255, 130, 130, 0.4);
            border-radius: 10px;
            padding: 7px 12px;
            font-size: 0.8rem;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="icon-wrap" aria-hidden="true">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/>
                <polyline points="12 7 12 12 15.5 14"/>
            </svg>
        </div>
        <div class="pill"><i></i> قيد التجهيز والتحديث</div>
        <h1>قادم قريباً</h1>
        <p>هذا القسم قيد التجهيز والمراجعة حالياً.<br>سيتم إتاحته للعمل قريباً جداً.</p>
        <div class="divider"></div>
        <button type="button" class="toggle-btn" id="btnToggleGate" onclick="toggleGateForm()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2"/>
                <path d="M7 11V7a5 5 0 0110 0v4"/>
            </svg>
            دخول مصرح له
        </button>
        <form method="post" class="gate-form<?= $showForm ? ' open' : '' ?>" id="gateForm" autocomplete="off">
            <input type="hidden" name="fp_gate_csrf" value="<?= $csrf ?>">
            <input type="hidden" name="fp_gate_submit" value="1">
            <?php if ($err !== null): ?>
                <div class="err"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <div class="row">
                <input type="password" name="fp_gate_pass" id="gatePassInput" placeholder="أدخل الرمز الخاص" required<?= $showForm ? ' autofocus' : '' ?>>
                <button type="submit" class="go-btn">دخول</button>
            </div>
        </form>
    </main>
    <script>
        function toggleGateForm() {
            const f = document.getElementById('gateForm');
            const open = f.classList.toggle('open');
            if (open) document.getElementById('gatePassInput')?.focus();
        }
    </script>
</body>
</html>
    <?php
    exit;
}
