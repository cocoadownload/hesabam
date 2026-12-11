<?php

declare(strict_types=1);

namespace Hesabam\Repositories;

use Hesabam\Database\Connection;
use PDO;

final class SettingsRepository
{
    public const CURRENCY_PRESETS = ['تومان', 'ریال', 'دلار', 'یورو', 'لیر', 'درهم'];
    public const REGISTRATION_MODES = ['open', 'invite_only', 'disabled'];

    private const DEFAULTS = [
        'registration_mode' => 'open',
        'default_currency' => 'تومان',
        'default_calendar' => 'jalali',
        'number_digits' => 'persian',
    ];

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::get();
    }

    /**
     * @return array<string, string>
     */
    public function allSystem(): array
    {
        $settings = self::DEFAULTS;
        try {
            $rows = $this->pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
            foreach ($rows as $row) {
                $k = (string) ($row['setting_key'] ?? '');
                if ($k !== '') {
                    $settings[$k] = (string) ($row['setting_value'] ?? '');
                }
            }
        } catch (\Throwable) {
            return $settings;
        }
        if (!in_array($settings['registration_mode'], self::REGISTRATION_MODES, true)) {
            $settings['registration_mode'] = 'open';
        }
        if ($settings['default_calendar'] !== 'gregorian') {
            $settings['default_calendar'] = 'jalali';
        }
        if ($settings['number_digits'] !== 'latin') {
            $settings['number_digits'] = 'persian';
        }
        if (trim($settings['default_currency']) === '') {
            $settings['default_currency'] = 'تومان';
        }
        return $settings;
    }

    public function get(string $key, string $default = ''): string
    {
        $all = $this->allSystem();
        return $all[$key] ?? $default;
    }

    public function registrationMode(): string
    {
        return $this->get('registration_mode', 'open');
    }

    /**
     * @param array<string, string> $pairs
     */
    public function setMany(array $pairs): void
    {
        $sel = $this->pdo->prepare('SELECT setting_key FROM system_settings WHERE setting_key = :k');
        $upd = $this->pdo->prepare('UPDATE system_settings SET setting_value = :v, updated_at = CURRENT_TIMESTAMP WHERE setting_key = :k');
        $ins = $this->pdo->prepare('INSERT INTO system_settings (setting_key, setting_value) VALUES (:k, :v)');

        foreach ($pairs as $key => $value) {
            $k = trim((string) $key);
            if ($k === '') {
                continue;
            }
            $v = trim((string) $value);
            $sel->execute([':k' => $k]);
            if ($sel->fetchColumn() !== false) {
                $upd->execute([':k' => $k, ':v' => $v]);
            } else {
                $ins->execute([':k' => $k, ':v' => $v]);
            }
        }
    }
}
