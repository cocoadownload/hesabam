<?php

declare(strict_types=1);

namespace Hesabam\Support;

final class Response
{
    public static function basePath(): string
    {
        $configured = (string) Env::get('APP_BASE_PATH', '');
        if ($configured !== '') {
            return rtrim($configured, '/');
        }
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(dirname($scriptName), '/');
        if ($dir === '/' || $dir === '.') {
            return '';
        }
        return $dir;
    }

    public static function url(string $path = '/'): string
    {
        $base = self::basePath();
        $clean = '/' . ltrim($path, '/');
        if ($clean === '//') {
            $clean = '/';
        }
        return $base . $clean;
    }

    public static function flash(string $type, string $message): void
    {
        Security::startSession();
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return array<int, array{type:string,message:string}>
     */
    public static function pullFlashes(): array
    {
        Security::startSession();
        $items = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($items) ? $items : [];
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path), true, 302);
        exit;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function view(string $template, array $data = [], ?string $layout = 'layout'): void
    {
        $viewsDir = Env::rootPath() . '/src/Views';
        $templateFile = $viewsDir . '/' . $template . '.php';
        if (!is_file($templateFile)) {
            http_response_code(500);
            echo 'View not found: ' . Security::e($template);
            exit;
        }

        extract($data, EXTR_SKIP);
        $flashes = self::pullFlashes();

        ob_start();
        require $templateFile;
        $content = (string) ob_get_clean();

        if ($layout !== null) {
            $layoutFile = $viewsDir . '/' . $layout . '.php';
            if (is_file($layoutFile)) {
                require $layoutFile;
                exit;
            }
        }
        echo $content;
        exit;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
