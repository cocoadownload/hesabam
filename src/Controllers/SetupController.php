<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Database\Connection;
use Hesabam\Database\Migrator;
use Hesabam\Repositories\UserRepository;
use Hesabam\Support\Env;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

final class SetupController
{
    public static function isLocked(): bool
    {
        return Env::isInstalled() || (Env::isDbConfigured() && Connection::isSchemaReady());
    }

    public function show(): void
    {
        if (self::isLocked()) {
            Response::redirect('/');
        }

        Response::view('setup', [
            'title' => 'نصب و راه‌اندازی حسابم',
            'defaults' => [
                'driver' => (string) Env::get('DB_DRIVER', 'pgsql'),
                'host' => (string) Env::get('DB_HOST', 'host.docker.internal'),
                'port' => (string) Env::get('DB_PORT', '5432'),
                'name' => (string) Env::get('DB_NAME', 'hesabam'),
                'user' => (string) Env::get('DB_USER', 'postgres'),
            ],
        ], null);
    }

    public function testConnection(): void
    {
        if (self::isLocked()) {
            Response::json(['ok' => false, 'message' => 'برنامه قبلاً نصب شده است.'], 403);
        }

        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::json(['ok' => false, 'message' => 'توکن امنیتی نامعتبر است.'], 419);
        }

        $driver = (string) ($_POST['db_driver'] ?? 'mysql');
        $host = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $port = trim((string) ($_POST['db_port'] ?? ''));
        $name = trim((string) ($_POST['db_name'] ?? ''));
        $user = trim((string) ($_POST['db_user'] ?? ''));
        $pass = (string) ($_POST['db_pass'] ?? '');

        try {
            $pdo = Connection::create($driver, $host, $port, $name, $user, $pass);
            $pdo->query('SELECT 1');
            Response::json(['ok' => true, 'message' => 'اتصال به دیتابیس با موفقیت برقرار شد.']);
        } catch (\Throwable $e) {
            Response::json(['ok' => false, 'message' => 'خطا در اتصال: ' . $e->getMessage()], 422);
        }
    }

    public function install(): void
    {
        if (self::isLocked()) {
            Response::redirect('/');
        }

        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'نشست منقضی شده است. لطفاً دوباره تلاش کنید.');
            Response::redirect('/setup');
        }

        $driver = trim((string) ($_POST['db_driver'] ?? 'mysql'));
        $host = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $port = trim((string) ($_POST['db_port'] ?? ($driver === 'pgsql' ? '5432' : '3306')));
        $dbName = trim((string) ($_POST['db_name'] ?? ''));
        $dbUser = trim((string) ($_POST['db_user'] ?? ''));
        $dbPass = (string) ($_POST['db_pass'] ?? '');

        $adminName = trim((string) ($_POST['admin_name'] ?? 'مدیر سیستم'));
        $adminUsername = strtolower(trim((string) ($_POST['admin_username'] ?? 'admin')));
        $adminEmail = trim((string) ($_POST['admin_email'] ?? ''));
        $adminPass = (string) ($_POST['admin_password'] ?? '');

        if ($dbName === '' || $dbUser === '' || $adminUsername === '' || strlen($adminPass) < 4) {
            Response::flash('error', 'لطفاً نام دیتابیس، نام کاربری دیتابیس، نام کاربری و رمز عبور (حداقل ۴ کاراکتر) را وارد کنید.');
            Response::redirect('/setup');
        }

        try {
            $normalizedDriver = Connection::normalizeDriver($driver);
            $pdo = Connection::create($normalizedDriver, $host, $port, $dbName, $dbUser, $dbPass);
            Migrator::migrate($pdo, $normalizedDriver);

            $userRepo = new UserRepository($pdo);
            $existingAdmin = $userRepo->findByLogin($adminUsername);
            if ($existingAdmin) {
                $adminId = (int) $existingAdmin['id'];
            } else {
                $adminId = $userRepo->create($adminName ?: 'مدیر سیستم', $adminUsername, $adminEmail, $adminPass, true);
            }

            Env::writeLocalConfig([
                'APP_INSTALLED' => true,
                'DB_DRIVER' => $normalizedDriver,
                'DB_HOST' => $host,
                'DB_PORT' => $port,
                'DB_NAME' => $dbName,
                'DB_USER' => $dbUser,
                'DB_PASS' => $dbPass,
                'DB_CHARSET' => 'utf8mb4',
            ]);
            Connection::reset();

            Security::loginUser($adminId);
            Response::flash('success', 'نصب با موفقیت انجام شد. خوش آمدید!');
            Response::redirect('/');
        } catch (\Throwable $e) {
            Response::flash('error', 'خطا در راه‌اندازی: ' . $e->getMessage());
            Response::redirect('/setup');
        }
    }
}
