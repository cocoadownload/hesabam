<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Repositories\RegistrationInviteRepository;
use Hesabam\Repositories\SettingsRepository;
use Hesabam\Repositories\UserRepository;
use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

final class SettingsController
{
    public function index(): void
    {
        $user = AuthController::requireUser();
        $isSuperAdmin = ((int) ($user['is_super_admin'] ?? 0)) === 1;
        $systemSettings = (new SettingsRepository())->allSystem();

        $createdCredentials = [];
        $users = [];
        $invites = [];

        $availableTabs = [
            'general' => [
                'label' => $isSuperAdmin ? '⚙️ تنظیمات کلی و سامانه' : '⚙️ تنظیمات کلی حساب',
            ],
        ];

        if ($isSuperAdmin) {
            $createdCredentials = $_SESSION['_created_credentials'] ?? [];
            unset($_SESSION['_created_credentials']);
            if (!is_array($createdCredentials)) {
                $createdCredentials = [];
            }

            $users = (new UserRepository())->allWithStats();
            $invites = (new RegistrationInviteRepository())->all();

            $availableTabs['users'] = [
                'label' => '🛡️ مدیریت کاربران و ثبت‌نام (' . Jalali::toPersianDigits(count($users)) . ')',
            ];
        }

        $requestedTab = (string) ($_GET['tab'] ?? 'general');
        $activeTab = array_key_exists($requestedTab, $availableTabs) ? $requestedTab : 'general';
        if (!empty($createdCredentials) && array_key_exists('users', $availableTabs)) {
            $activeTab = 'users';
        }

        Response::view('settings', [
            'title' => 'تنظیمات',
            'user' => $user,
            'isSuperAdmin' => $isSuperAdmin,
            'availableTabs' => $availableTabs,
            'activeTab' => $activeTab,
            'systemSettings' => $systemSettings,
            'registrationMode' => (string) ($systemSettings['registration_mode'] ?? 'open'),
            'currencyPresets' => SettingsRepository::CURRENCY_PRESETS,
            'users' => $users,
            'invites' => $invites,
            'createdCredentials' => $createdCredentials,
        ]);
    }

    public function updateUser(): void
    {
        $user = AuthController::requireUser();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/settings');
        }

        $currency = trim((string) ($_POST['default_currency'] ?? 'تومان')) ?: 'تومان';
        $calendar = ($_POST['default_calendar'] ?? 'jalali') === 'gregorian' ? 'gregorian' : 'jalali';
        $digits = ($_POST['number_digits'] ?? 'persian') === 'latin' ? 'latin' : 'persian';

        (new UserRepository())->updatePreferences((int) $user['id'], $currency, $calendar, $digits);
        Response::flash('success', 'تنظیمات کلی حساب شما ذخیره شد.');
        Response::redirect('/settings');
    }

    public function updateSystem(): void
    {
        AdminUserController::requireSuperAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/settings');
        }

        $regMode = (string) ($_POST['registration_mode'] ?? 'open');
        if (!in_array($regMode, SettingsRepository::REGISTRATION_MODES, true)) {
            $regMode = 'open';
        }
        $currency = trim((string) ($_POST['default_currency'] ?? 'تومان')) ?: 'تومان';
        $calendar = ($_POST['default_calendar'] ?? 'jalali') === 'gregorian' ? 'gregorian' : 'jalali';
        $digits = ($_POST['number_digits'] ?? 'persian') === 'latin' ? 'latin' : 'persian';

        (new SettingsRepository())->setMany([
            'registration_mode' => $regMode,
            'default_currency' => mb_substr($currency, 0, 30),
            'default_calendar' => $calendar,
            'number_digits' => $digits,
        ]);

        Response::flash('success', 'تنظیمات سامانه ذخیره شد.');
        Response::redirect('/settings');
    }
}
