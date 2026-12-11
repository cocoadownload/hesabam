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
        if (Env::isInstalled() && !empty($_SESSION['_setup_reconfigure']) && !Connection::isSchemaReady()) {
            return false;
        }
        return Env::isInstalled() || (Env::isDbConfigured() && Connection::isSchemaReady());
    }

    public function requestReconfigure(): void
    {
        if (Env::isInstalled() && Connection::isSchemaReady()) {
            http_response_code(403);
            Response::redirect('/');
        }
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است. لطفاً دوباره تلاش کنید.');
            Response::redirect('/');
        }

        $_SESSION['_setup_reconfigure'] = true;
        unset($_SESSION['_setup_verified_db']);
        Response::redirect('/setup');
    }

    public function show(): void
    {
        if (self::isLocked()) {
            Response::redirect('/');
        }

        $defaultDriver = (string) Env::get('DB_DRIVER', 'pgsql');
        $defaultPort = (string) Env::get('DB_PORT', $defaultDriver === 'pgsql' ? '5432' : '3306');

        Response::view('setup', [
            'title' => 'نصب و راه‌اندازی حسابم',
            'storageWritable' => Env::isStorageWritable(),
            'isReconfigure' => !empty($_SESSION['_setup_reconfigure']),
            'defaults' => [
                'driver' => $defaultDriver,
                'host' => (string) Env::get('DB_HOST', 'host.docker.internal'),
                'port' => $defaultPort,
                'name' => (string) Env::get('DB_NAME', 'hesabam'),
                'user' => (string) Env::get('DB_USER', $defaultDriver === 'pgsql' ? 'postgres' : 'root'),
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
            $normalizedDriver = Connection::normalizeDriver($driver);
            $effectivePort = $port !== '' ? $port : ($normalizedDriver === 'pgsql' ? '5432' : '3306');
            $pdo = Connection::create($normalizedDriver, $host, $effectivePort, $name, $user, $pass);
            $pdo->query('SELECT 1');

            $info = Migrator::inspectDatabase($pdo, $normalizedDriver);
            $_SESSION['_setup_verified_db'] = [
                'hash' => self::dbCredentialsHash($normalizedDriver, $host, $effectivePort, $name, $user, $pass),
                'has_data' => $info['has_data'],
                'has_users' => $info['has_users'],
            ];

            $message = $info['has_data']
                ? 'اتصال موفق بود، اما این دیتابیس دارای داده‌های قبلی است. حالت بازگردانی یا نصب مجدد را انتخاب کنید.'
                : 'اتصال به دیتابیس با موفقیت برقرار شد. اکنون می‌توانید نصب را انجام دهید.';

            Response::json([
                'ok' => true,
                'message' => $message,
                'has_data' => $info['has_data'],
                'has_users' => $info['has_users'],
                'user_count' => $info['user_count'],
                'company_count' => $info['company_count'],
                'table_count' => count($info['tables']),
            ]);
        } catch (\Throwable $e) {
            unset($_SESSION['_setup_verified_db']);
            Response::json(['ok' => false, 'has_data' => false, 'message' => 'خطا در اتصال: ' . $e->getMessage()], 422);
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
        $portRaw = trim((string) ($_POST['db_port'] ?? ''));
        $dbName = trim((string) ($_POST['db_name'] ?? ''));
        $dbUser = trim((string) ($_POST['db_user'] ?? ''));
        $dbPass = (string) ($_POST['db_pass'] ?? '');
        $installMode = ($_POST['install_mode'] ?? 'fresh') === 'restore' ? 'restore' : 'fresh';

        try {
            $normalizedDriver = Connection::normalizeDriver($driver);
        } catch (\Throwable $e) {
            Response::flash('error', 'نوع دیتابیس معتبر نیست.');
            Response::redirect('/setup');
        }
        $port = $portRaw !== '' ? $portRaw : ($normalizedDriver === 'pgsql' ? '5432' : '3306');

        $verified = $_SESSION['_setup_verified_db'] ?? null;
        $currentHash = self::dbCredentialsHash($normalizedDriver, $host, $port, $dbName, $dbUser, $dbPass);
        if (!is_array($verified) || !hash_equals((string) ($verified['hash'] ?? ''), $currentHash)) {
            Response::flash('error', 'ابتدا باید با دکمه «تست اتصال به دیتابیس» اتصال موفق را تایید کنید.');
            Response::redirect('/setup');
        }

        try {
            $pdo = Connection::create($normalizedDriver, $host, $port, $dbName, $dbUser, $dbPass);
            $info = Migrator::inspectDatabase($pdo, $normalizedDriver);

            if ($installMode === 'restore') {
                if (!$info['has_users']) {
                    Response::flash('error', 'برای بازگردانی باید جدول کاربران در دیتابیس وجود داشته باشد. در غیر این صورت گزینه «نصب مجدد» را انتخاب کنید.');
                    Response::redirect('/setup');
                }

                Migrator::migrate($pdo, $normalizedDriver);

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
                unset($_SESSION['_setup_reconfigure'], $_SESSION['_setup_verified_db']);
                $_SESSION['_schema_v'] = 3;

                Response::flash('success', 'اطلاعات اتصال به دیتابیس با موفقیت بازگردانی و ذخیره شد. می‌توانید با حساب قبلی خود وارد شوید.');
                Response::redirect('/login');
            }

            $adminName = mb_substr(trim((string) ($_POST['admin_name'] ?? 'مدیر سیستم')), 0, 120);
            $adminUsername = strtolower(trim((string) ($_POST['admin_username'] ?? 'admin')));
            $adminEmail = strtolower(trim((string) ($_POST['admin_email'] ?? '')));
            $adminPass = (string) ($_POST['admin_password'] ?? '');

            if ($dbName === '' || $dbUser === '' || !Security::isValidUsername($adminUsername) || strlen($adminPass) < 4) {
                Response::flash('error', 'لطفاً نام دیتابیس، نام کاربری دیتابیس، نام کاربری معتبر (حداقل ۳ کاراکتر انگلیسی) و رمز عبور (حداقل ۴ کاراکتر) را وارد کنید.');
                Response::redirect('/setup');
            }
            if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
                Response::flash('error', 'فرمت ایمیل مدیر معتبر نیست.');
                Response::redirect('/setup');
            }

            if ($info['has_data']) {
                Migrator::dropAllTables($pdo, $normalizedDriver);
            }
            Migrator::migrate($pdo, $normalizedDriver);

            $userRepo = new UserRepository($pdo);
            $adminId = $userRepo->create($adminName ?: 'مدیر سیستم', $adminUsername, $adminEmail ?: null, $adminPass, true);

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
            unset($_SESSION['_setup_reconfigure'], $_SESSION['_setup_verified_db']);

            Security::loginUser($adminId);
            $_SESSION['_schema_v'] = 3;
            Response::flash('success', 'نصب با موفقیت انجام شد. خوش آمدید!');
            Response::redirect('/');
        } catch (\Throwable $e) {
            Response::flash('error', 'خطا در راه‌اندازی: ' . $e->getMessage());
            Response::redirect('/setup');
        }
    }

    private static function dbCredentialsHash(
        string $driver,
        string $host,
        string $port,
        string $name,
        string $user,
        string $pass
    ): string {
        return hash('sha256', json_encode([$driver, $host, $port, $name, $user, $pass], JSON_UNESCAPED_UNICODE) ?: '');
    }
}
