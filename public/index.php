<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

use Hesabam\Controllers\AdminUserController;
use Hesabam\Controllers\Api\V1Controller;
use Hesabam\Controllers\AuthController;
use Hesabam\Controllers\CompanyController;
use Hesabam\Controllers\DashboardController;
use Hesabam\Controllers\DepositController;
use Hesabam\Controllers\ExpenseController;
use Hesabam\Controllers\PersonalController;
use Hesabam\Controllers\SettingsController;
use Hesabam\Controllers\SettlementController;
use Hesabam\Controllers\SetupController;
use Hesabam\Database\Connection;
use Hesabam\Database\Migrator;
use Hesabam\Support\Env;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

Security::startSession();

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$uriPath = (string) (parse_url($rawUri, PHP_URL_PATH) ?: '/');

$basePath = Response::basePath();
if ($basePath !== '' && str_starts_with($uriPath, $basePath)) {
    $uriPath = substr($uriPath, strlen($basePath)) ?: '/';
}
$path = '/' . trim($uriPath, '/');
if ($path === '//') {
    $path = '/';
}

// API routes
if (str_starts_with($path, '/api/v1')) {
    if ($method === 'GET' && $path === '/api/v1/health') {
        $ready = Env::isDbConfigured() && Connection::isSchemaReady();
        Response::json(['ok' => true, 'service' => 'hesabam', 'version' => '1.0', 'installed' => $ready]);
    }
    if (!Env::isDbConfigured() || !Connection::isSchemaReady()) {
        Response::json(['ok' => false, 'error' => 'Service unavailable'], 503);
    }
    if ((int) ($_SESSION['_schema_v'] ?? 0) < 3) {
        Migrator::migrate(Connection::get());
        $_SESSION['_schema_v'] = 3;
    }
    (new V1Controller())->handle($method, $path);
    exit;
}

// Setup wizard routes
if ($path === '/setup') {
    $ctrl = new SetupController();
    if ($method === 'POST') {
        $ctrl->install();
    } else {
        $ctrl->show();
    }
    exit;
}
if ($path === '/setup/test' && $method === 'POST') {
    (new SetupController())->testConnection();
    exit;
}
if ($path === '/setup/reset' && $method === 'POST') {
    (new SetupController())->requestReconfigure();
    exit;
}

// Redirect to /setup if not installed yet or user requested reconfigure while DB is unreachable
$allowReconfigure = !empty($_SESSION['_setup_reconfigure']) && !Connection::isSchemaReady();
if ((!Env::isInstalled() || $allowReconfigure) && (!Env::isDbConfigured() || !Connection::isSchemaReady())) {
    Response::redirect('/setup');
}
if (!Env::isDbConfigured() || !Connection::isSchemaReady()) {
    http_response_code(503);
    Response::view('db_error', [
        'showDebug' => Env::bool('APP_DEBUG', false),
        'dbError' => Connection::lastError(),
        'hasLocalConfig' => is_file(Env::localConfigPath()),
    ], null);
}

// Ensure incremental DB migrations (up to 003_tags_settings_invites) are applied
if ((int) ($_SESSION['_schema_v'] ?? 0) < 3) {
    Migrator::migrate(Connection::get());
    $_SESSION['_schema_v'] = 3;
}

// Auth routes
if ($path === '/login') {
    $ctrl = new AuthController();
    if ($method === 'POST') {
        $ctrl->login();
    } else {
        $ctrl->showLogin();
    }
    exit;
}
if ($path === '/register') {
    $ctrl = new AuthController();
    if ($method === 'POST') {
        $ctrl->register();
    } else {
        $ctrl->showRegister();
    }
    exit;
}
if ($path === '/logout' && $method === 'POST') {
    (new AuthController())->logout();
    exit;
}
if ($path === '/profile') {
    $ctrl = new AuthController();
    if ($method === 'GET') {
        $ctrl->profile();
    } else {
        Response::redirect('/profile');
    }
    exit;
}
if ($path === '/profile/first-login' && $method === 'POST') {
    (new AuthController())->completeFirstLogin();
    exit;
}
if ($path === '/profile/account' && $method === 'POST') {
    (new AuthController())->updateAccount();
    exit;
}
if ($path === '/profile/password' && $method === 'POST') {
    (new AuthController())->updatePassword();
    exit;
}
if ($path === '/profile/tokens' && $method === 'POST') {
    (new AuthController())->createApiToken();
    exit;
}

// User & System Settings
if ($path === '/settings' && $method === 'GET') {
    (new SettingsController())->index();
    exit;
}
if ($path === '/settings/user' && $method === 'POST') {
    (new SettingsController())->updateUser();
    exit;
}
if ($path === '/settings/system' && $method === 'POST') {
    (new SettingsController())->updateSystem();
    exit;
}

// System Super Admin: User Management & Registration Allowlist
if ($path === '/admin/users') {
    $ctrl = new AdminUserController();
    if ($method === 'POST') {
        $ctrl->store();
    } else {
        $ctrl->index();
    }
    exit;
}
if (preg_match('#^/admin/users/(\d+)/update$#', $path, $m) && $method === 'POST') {
    (new AdminUserController())->update((int) $m[1]);
    exit;
}
if (preg_match('#^/admin/users/(\d+)/reset-pin$#', $path, $m) && $method === 'POST') {
    (new AdminUserController())->resetPin((int) $m[1]);
    exit;
}
if (preg_match('#^/admin/users/(\d+)/delete$#', $path, $m) && $method === 'POST') {
    (new AdminUserController())->delete((int) $m[1]);
    exit;
}
if ($path === '/admin/registration-mode' && $method === 'POST') {
    (new AdminUserController())->updateRegistrationPolicy();
    exit;
}
if ($path === '/admin/invites' && $method === 'POST') {
    (new AdminUserController())->addInvite();
    exit;
}
if (preg_match('#^/admin/invites/(\d+)/delete$#', $path, $m) && $method === 'POST') {
    (new AdminUserController())->deleteInvite((int) $m[1]);
    exit;
}

// Home = Personal accounting & daily expense management first
if ($path === '/' && $method === 'GET') {
    (new PersonalController())->index();
    exit;
}

// Personal expenses
if ($path === '/personal') {
    $ctrl = new PersonalController();
    if ($method === 'POST') {
        $ctrl->store();
    } else {
        $ctrl->index();
    }
    exit;
}
if (preg_match('#^/personal/(\d+)/delete$#', $path, $m) && $method === 'POST') {
    (new PersonalController())->delete((int) $m[1]);
    exit;
}

// Shared groups (companies, dongi, trips, custom labels)
if ($path === '/groups') {
    if ($method === 'POST') {
        (new CompanyController())->store();
    } else {
        (new DashboardController())->index();
    }
    exit;
}
if ($path === '/companies' && $method === 'POST') {
    (new CompanyController())->store();
    exit;
}

$groupPath = str_starts_with($path, '/groups/')
    ? '/companies/' . substr($path, strlen('/groups/'))
    : $path;

if (preg_match('#^/companies/(\d+)$#', $groupPath, $m) && $method === 'GET') {
    (new CompanyController())->show((int) $m[1]);
    exit;
}
if (preg_match('#^/companies/(\d+)/members$#', $groupPath, $m)) {
    $ctrl = new CompanyController();
    if ($method === 'POST') {
        $ctrl->addMember((int) $m[1]);
    } else {
        $ctrl->members((int) $m[1]);
    }
    exit;
}
if (preg_match('#^/companies/(\d+)/members/(\d+)/remove$#', $groupPath, $m) && $method === 'POST') {
    (new CompanyController())->removeMember((int) $m[1], (int) $m[2]);
    exit;
}
if (preg_match('#^/companies/(\d+)/settings$#', $groupPath, $m) && $method === 'POST') {
    (new CompanyController())->updateSettings((int) $m[1]);
    exit;
}
if (preg_match('#^/companies/(\d+)/delete$#', $groupPath, $m) && $method === 'POST') {
    (new CompanyController())->deleteGroup((int) $m[1]);
    exit;
}

// Group expenses
if (preg_match('#^/companies/(\d+)/expenses/create$#', $groupPath, $m) && $method === 'GET') {
    (new ExpenseController())->create((int) $m[1]);
    exit;
}
if (preg_match('#^/companies/(\d+)/expenses$#', $groupPath, $m) && $method === 'POST') {
    (new ExpenseController())->store((int) $m[1]);
    exit;
}
if (preg_match('#^/companies/(\d+)/expenses/(\d+)/delete$#', $groupPath, $m) && $method === 'POST') {
    (new ExpenseController())->delete((int) $m[1], (int) $m[2]);
    exit;
}

// Group deposits
if (preg_match('#^/companies/(\d+)/deposits/create$#', $groupPath, $m) && $method === 'GET') {
    (new DepositController())->create((int) $m[1]);
    exit;
}
if (preg_match('#^/companies/(\d+)/deposits$#', $groupPath, $m) && $method === 'POST') {
    (new DepositController())->store((int) $m[1]);
    exit;
}
if (preg_match('#^/companies/(\d+)/deposits/(\d+)/delete$#', $groupPath, $m) && $method === 'POST') {
    (new DepositController())->delete((int) $m[1], (int) $m[2]);
    exit;
}

// Group settlement
if (preg_match('#^/companies/(\d+)/settlement$#', $groupPath, $m) && $method === 'GET') {
    (new SettlementController())->show((int) $m[1]);
    exit;
}

http_response_code(404);
echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><body style="font-family:sans-serif;padding:2rem;text-align:center"><h2>صفحه مورد نظر پیدا نشد (404)</h2><a href="' . Security::e(Response::url('/')) . '">بازگشت به خانه</a></body></html>';
