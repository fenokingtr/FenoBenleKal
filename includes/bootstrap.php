<?php
declare(strict_types=1);

/**
 * Ortak uygulama başlatıcı: güvenli oturum, CSRF, flash bildirimler,
 * rate-limiting, Türkçe karakter uyumlu biçimlendirme ve erişim kontrolleri.
 */

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

require_once __DIR__ . '/../config.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tr_title_case(string $text): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if ($text === '') {
        return '';
    }

    $words = explode(' ', $text);
    $formatted = array_map(static function (string $word): string {
        $first = mb_substr($word, 0, 1, 'UTF-8');
        $rest = mb_substr($word, 1, null, 'UTF-8');

        $upperFirst = strtr($first, ['i' => 'İ', 'ı' => 'I']);
        $upperFirst = mb_strtoupper($upperFirst, 'UTF-8');

        $lowerRest = strtr($rest, ['İ' => 'i', 'I' => 'ı']);
        $lowerRest = mb_strtolower($lowerRest, 'UTF-8');

        return $upperFirst . $lowerRest;
    }, $words);

    return implode(' ', $formatted);
}

function format_full_name(string $name, string $surname = ''): string
{
    return tr_title_case(trim($name . ' ' . $surname));
}

function name_initials(string $name, string $surname = ''): string
{
    $a = mb_substr(trim($name), 0, 1, 'UTF-8');
    $b = mb_substr(trim($surname), 0, 1, 'UTF-8');
    $raw = $a . $b;
    if ($raw === '') {
        return '?';
    }
    $raw = strtr($raw, ['i' => 'İ', 'ı' => 'I']);
    return mb_strtoupper($raw, 'UTF-8');
}

function format_timestamp(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }

    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $msgDay = date('Y-m-d', $ts);

    if ($msgDay === $today) {
        return 'Bugün ' . date('H:i', $ts);
    }
    if ($msgDay === $yesterday) {
        return 'Dün ' . date('H:i', $ts);
    }
    return date('d.m.Y H:i', $ts);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';
    return is_string($submitted) && is_string($stored) && $stored !== '' && hash_equals($stored, $submitted);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function pop_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

function is_admin_session(): bool
{
    return is_logged_in() && !empty($_SESSION['is_admin']);
}

function require_user(string $basePath = '../'): void
{
    if (!is_logged_in() || is_admin_session()) {
        redirect($basePath . 'index.php');
    }
}

function require_admin(string $basePath = '../'): void
{
    if (!is_admin_session()) {
        redirect($basePath . 'index.php');
    }
}

function generate_login_code(int $length = 8): string
{
    // Karışan karakterler (0, O, 1, I) hariç tutulur
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($alphabet) - 1;
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $alphabet[random_int(0, $max)];
    }
    return substr($code, 0, 4) . '-' . substr($code, 4);
}

/**
 * Giriş denemeleri için basit oturum bazlı hız sınırlama (5 hatalı deneme -> 60 sn).
 */
function login_lockout_remaining(): int
{
    $lockedUntil = (int)($_SESSION['login_locked_until'] ?? 0);
    $remaining = $lockedUntil - time();
    return $remaining > 0 ? $remaining : 0;
}

function record_failed_login(): void
{
    $attempts = (int)($_SESSION['login_attempts'] ?? 0) + 1;
    $_SESSION['login_attempts'] = $attempts;
    if ($attempts >= 5) {
        $_SESSION['login_locked_until'] = time() + 60;
        $_SESSION['login_attempts'] = 0;
    }
}

function clear_login_attempts(): void
{
    unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
}
