<?php

declare(strict_types=1);

namespace Hesabam\Support;

final class Env
{
    /** @var array<string, mixed> */
    private static array $values = [];
    private static bool $loaded = false;
    private static string $rootPath = '';

    public static function load(string $rootPath): void
    {
        self::$rootPath = rtrim($rootPath, '/\\');
        self::$values = [];

        $envFile = self::$rootPath . '/.env';
        if (is_file($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#')) {
                        continue;
                    }
                    $pos = strpos($line, '=');
                    if ($pos === false) {
                        continue;
                    }
                    $key = trim(substr($line, 0, $pos));
                    $val = trim(substr($line, $pos + 1));
                    if (
                        (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                        (str_starts_with($val, "'") && str_ends_with($val, "'"))
                    ) {
                        $val = substr($val, 1, -1);
                    }
                    self::$values[$key] = $val;
                }
            }
        }

        // storage/config.php written by /setup wizard overrides .env if present
        $localConfig = self::localConfigPath();
        if (is_file($localConfig)) {
            $data = require $localConfig;
            if (is_array($data)) {
                foreach ($data as $k => $v) {
                    self::$values[(string) $k] = $v;
                }
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$loaded && array_key_exists($key, self::$values) && self::$values[$key] !== '') {
            return self::$values[$key];
        }
        $envVal = getenv($key);
        if ($envVal !== false && $envVal !== '') {
            return $envVal;
        }
        if (array_key_exists($key, $_ENV) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        if (self::$loaded && array_key_exists($key, self::$values)) {
            return self::$values[$key];
        }
        return $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $val = self::get($key);
        if ($val === null || $val === '') {
            return $default;
        }
        if (is_bool($val)) {
            return $val;
        }
        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }

    public static function rootPath(): string
    {
        return self::$rootPath;
    }

    public static function localConfigPath(): string
    {
        return self::$rootPath . '/storage/config.php';
    }

    public static function isDbConfigured(): bool
    {
        $driver = (string) self::get('DB_DRIVER', '');
        $host = (string) self::get('DB_HOST', '');
        $name = (string) self::get('DB_NAME', '');
        return $driver !== '' && $host !== '' && $name !== '';
    }

    public static function isInstalled(): bool
    {
        return self::bool('APP_INSTALLED', false) || (self::isDbConfigured() && is_file(self::localConfigPath()));
    }

    public static function isStorageWritable(): bool
    {
        $path = self::localConfigPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            return false;
        }
        return !is_file($path) || is_writable($path);
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function writeLocalConfig(array $config): void
    {
        $path = self::localConfigPath();
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException("امکان ایجاد پوشه {$dir} وجود ندارد. دسترسی نوشتن روی پوشه storage را بررسی کنید.");
        }
        if (!is_writable($dir) || (is_file($path) && !is_writable($path))) {
            throw new \RuntimeException("فایل {$path} قابل نوشتن نیست. دسترسی نوشتن (chown www-data / chmod 775) روی پوشه storage را تنظیم کنید.");
        }

        $export = var_export($config, true);
        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn {$export};\n";
        $written = @file_put_contents($path, $content, LOCK_EX);
        if ($written === false) {
            throw new \RuntimeException("خطا در ذخیره فایل تنظیمات ({$path}). دسترسی نوشتن وب‌سرور روی پوشه storage را بررسی کنید.");
        }
        @chmod($path, 0640);
        clearstatcache(true, $path);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }
        if (!is_file($path) || !is_readable($path)) {
            throw new \RuntimeException("فایل تنظیمات ({$path}) پس از نوشتن قابل خواندن نیست.");
        }

        foreach ($config as $k => $v) {
            self::$values[(string) $k] = $v;
        }
    }
}
