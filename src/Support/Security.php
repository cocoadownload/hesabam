<?php

declare(strict_types=1);

namespace Hesabam\Support;

final class Security
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) === '443')
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params([
            'lifetime' => 60 * 60 * 24 * 14,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name('hesabam_sid');
        session_start();
    }

    public static function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        $sessionToken = (string) ($_SESSION['_csrf_token'] ?? '');
        if ($sessionToken === '' || $token === null || $token === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function loginUser(int $userId): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
    }

    public static function logoutUser(): void
    {
        self::startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?? '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function sessionUserId(): ?int
    {
        self::startSession();
        $id = $_SESSION['user_id'] ?? null;
        return $id !== null ? (int) $id : null;
    }

    public static function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($header === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            foreach ($headers as $k => $v) {
                if (strtolower((string) $k) === 'authorization') {
                    $header = (string) $v;
                    break;
                }
            }
        }
        if (preg_match('/^\s*Bearer\s+(.+)$/i', $header, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    public static function generateApiToken(): array
    {
        $plain = 'hsb_' . bin2hex(random_bytes(24));
        return [
            'plain' => $plain,
            'hash' => hash('sha256', $plain),
        ];
    }

    public static function hashApiToken(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public static function generateFourDigitPin(): string
    {
        return (string) random_int(1000, 9999);
    }

    public static function isValidUsername(string $username): bool
    {
        return preg_match('/^[a-z0-9_.-]{3,60}$/', $username) === 1;
    }

    public static function clientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
        return $ip !== '' ? $ip : '0.0.0.0';
    }

    /**
     * Check if a rate limit key has exceeded maxAttempts within windowSeconds.
     * Returns seconds remaining until unlock, or null if allowed.
     */
    public static function rateLimitRetryAfter(string $key, int $maxAttempts = 10, int $windowSeconds = 600): ?int
    {
        $file = self::rateLimitFile($key);
        if (!is_file($file)) {
            return null;
        }
        $now = time();
        $timestamps = self::readRateTimestamps($file, $now - $windowSeconds);
        if (count($timestamps) < $maxAttempts) {
            return null;
        }
        $oldest = (int) min($timestamps);
        return max(1, ($oldest + $windowSeconds) - $now);
    }

    public static function hitRateLimit(string $key, int $windowSeconds = 600): void
    {
        $file = self::rateLimitFile($key);
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $now = time();
        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            return;
        }
        if (flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $decoded = json_decode((string) $raw, true);
            $cutoff = $now - $windowSeconds;
            $timestamps = [];
            if (is_array($decoded)) {
                foreach ($decoded as $ts) {
                    $tsInt = (int) $ts;
                    if ($tsInt > $cutoff) {
                        $timestamps[] = $tsInt;
                    }
                }
            }
            $timestamps[] = $now;
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($timestamps));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }

    public static function resetRateLimit(string $key): void
    {
        $file = self::rateLimitFile($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function rateLimitFile(string $key): string
    {
        $root = Env::rootPath() ?: dirname(__DIR__, 2);
        $dir = $root . '/storage/ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            $dir = rtrim(sys_get_temp_dir(), '/\\') . '/hesabam_rl';
            if (!is_dir($dir)) {
                @mkdir($dir, 0770, true);
            }
        }
        return $dir . '/' . hash('sha256', $key) . '.json';
    }

    /**
     * @return array<int, int>
     */
    private static function readRateTimestamps(string $file, int $cutoff): array
    {
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $result = [];
        foreach ($decoded as $ts) {
            $tsInt = (int) $ts;
            if ($tsInt > $cutoff) {
                $result[] = $tsInt;
            }
        }
        return $result;
    }
}
