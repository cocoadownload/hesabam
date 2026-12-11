<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Repositories\RegistrationInviteRepository;
use Hesabam\Repositories\SettingsRepository;
use Hesabam\Repositories\TokenRepository;
use Hesabam\Repositories\UserRepository;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

final class AuthController
{
    public static function requireUser(bool $allowPendingPasswordChange = false): array
    {
        $userId = Security::sessionUserId();
        if ($userId === null) {
            Response::redirect('/login');
        }
        $user = (new UserRepository())->findById($userId);
        if (!$user) {
            Security::logoutUser();
            Response::redirect('/login');
        }
        if (!$allowPendingPasswordChange && ((int) ($user['must_change_password'] ?? 0)) === 1) {
            Response::flash('error', 'برای ادامه کار، لطفاً رمز عبور اولیه (۴ رقمی) خود را تغییر دهید و حساب خود را تکمیل کنید.');
            Response::redirect('/profile');
        }
        return $user;
    }

    public function showLogin(): void
    {
        if (Security::sessionUserId() !== null) {
            Response::redirect('/');
        }
        $regMode = (new SettingsRepository())->registrationMode();
        Response::view('login', [
            'title' => 'ورود به حسابم',
            'registrationMode' => $regMode,
        ], null);
    }

    public function login(): void
    {
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'نشست امنیتی منقضی شده است.');
            Response::redirect('/login');
        }

        $login = strtolower(trim((string) ($_POST['login'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($login === '' || $password === '') {
            Response::flash('error', 'نام کاربری و رمز عبور را وارد کنید.');
            Response::redirect('/login');
        }

        $ip = Security::clientIp();
        $ipKey = 'web_login_ip:' . $ip;
        $userKey = 'web_login:' . $ip . ':' . $login;
        if (Security::rateLimitRetryAfter($ipKey, 30, 600) !== null || Security::rateLimitRetryAfter($userKey, 10, 600) !== null) {
            http_response_code(429);
            Response::flash('error', 'تعداد تلاش‌های ناموفق بیش از حد مجاز بوده است. لطفاً چند دقیقه دیگر دوباره تلاش کنید.');
            Response::redirect('/login');
        }

        $user = (new UserRepository())->findByLogin($login);
        if (!$user || !Security::verifyPassword($password, (string) $user['password_hash'])) {
            Security::hitRateLimit($ipKey, 600);
            Security::hitRateLimit($userKey, 600);
            Response::flash('error', 'نام کاربری یا رمز عبور اشتباه است.');
            Response::redirect('/login');
        }

        Security::resetRateLimit($userKey);
        Security::loginUser((int) $user['id']);
        if (((int) ($user['must_change_password'] ?? 0)) === 1) {
            Response::flash('error', 'ورود با رمز اولیه انجام شد. لطفاً نام کاربری دلخواه و رمز عبور جدید خود را تنظیم کنید.');
            Response::redirect('/profile');
        }
        Response::redirect('/');
    }

    public function showRegister(): void
    {
        if (Security::sessionUserId() !== null) {
            Response::redirect('/');
        }
        $regMode = (new SettingsRepository())->registrationMode();
        Response::view('register', [
            'title' => 'ثبت‌نام در حسابم',
            'registrationMode' => $regMode,
        ], null);
    }

    public function register(): void
    {
        if (Security::sessionUserId() !== null) {
            Response::redirect('/');
        }
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'نشست امنیتی منقضی شده است.');
            Response::redirect('/register');
        }

        $regKey = 'web_reg:' . Security::clientIp();
        if (Security::rateLimitRetryAfter($regKey, 15, 600) !== null) {
            http_response_code(429);
            Response::flash('error', 'درخواست‌های ثبت‌نام بیش از حد مجاز است. لطفاً دقایقی دیگر تلاش کنید.');
            Response::redirect('/register');
        }

        $regMode = (new SettingsRepository())->registrationMode();
        if ($regMode === 'disabled') {
            Response::flash('error', 'ثبت‌نام کاربران جدید توسط مدیر سیستم غیرفعال شده است.');
            Response::redirect('/register');
        }

        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if ($name === '' || !Security::isValidUsername($username)) {
            Response::flash('error', 'نام و نام کاربری معتبر (حداقل ۳ کاراکتر انگلیسی، عدد، نقطه یا خط تیره) وارد کنید.');
            Response::redirect('/register');
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Response::flash('error', 'فرمت ایمیل واردشده معتبر نیست.');
            Response::redirect('/register');
        }
        if (strlen($password) < 4 || $password !== $confirm) {
            Response::flash('error', 'رمز عبور باید حداقل ۴ کاراکتر باشد و با تکرار آن مطابقت داشته باشد.');
            Response::redirect('/register');
        }

        $inviteRepo = new RegistrationInviteRepository();
        $matchedInvite = null;
        if ($regMode === 'invite_only') {
            $matchedInvite = $inviteRepo->findActiveMatch($username, $email);
            if ($matchedInvite === null) {
                Security::hitRateLimit($regKey, 600);
                Response::flash('error', 'ثبت‌نام فقط برای ایمیل یا نام کاربری‌هایی که مدیر از قبل اضافه کرده مجاز است.');
                Response::redirect('/register');
            }
        }

        $repo = new UserRepository();
        if ($repo->findByUsername($username) !== null) {
            Response::flash('error', 'این نام کاربری قبلاً انتخاب شده است.');
            Response::redirect('/register');
        }
        if ($email !== '' && $repo->findByEmail($email) !== null) {
            Response::flash('error', 'این ایمیل قبلاً ثبت شده است.');
            Response::redirect('/register');
        }

        Security::hitRateLimit($regKey, 600);
        $uid = $repo->create($name, $username, $email ?: null, $password, false, false);
        if ($matchedInvite !== null) {
            $inviteRepo->markUsed((int) $matchedInvite['id'], $uid);
        }
        Security::loginUser($uid);
        Response::flash('success', 'ثبت‌نام با موفقیت انجام شد. خوش آمدید!');
        Response::redirect('/');
    }

    public function logout(): void
    {
        if (Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Security::logoutUser();
        }
        Response::redirect('/login');
    }

    public function profile(): void
    {
        $user = self::requireUser(true);
        $isSuperAdmin = ((int) ($user['is_super_admin'] ?? 0)) === 1;
        $newToken = $isSuperAdmin ? ($_SESSION['_new_api_token'] ?? null) : null;
        unset($_SESSION['_new_api_token']);

        Response::view('profile', [
            'title' => 'پروفایل و امنیت',
            'user' => $user,
            'mustChangePassword' => ((int) ($user['must_change_password'] ?? 0)) === 1,
            'newToken' => $newToken,
        ]);
    }

    public function completeFirstLogin(): void
    {
        $user = self::requireUser(true);
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/profile');
        }

        $userId = (int) $user['id'];
        $name = mb_substr(trim((string) ($_POST['name'] ?? (string) $user['name'])), 0, 120);
        $username = strtolower(trim((string) ($_POST['username'] ?? (string) $user['username'])));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');

        if ($name === '' || !Security::isValidUsername($username)) {
            Response::flash('error', 'نام و نام کاربری معتبر (حداقل ۳ کاراکتر انگلیسی، عدد، نقطه یا خط تیره) وارد کنید.');
            Response::redirect('/profile');
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Response::flash('error', 'فرمت ایمیل معتبر نیست.');
            Response::redirect('/profile');
        }
        if (strlen($newPassword) < 4 || $newPassword !== $confirm) {
            Response::flash('error', 'رمز عبور جدید باید حداقل ۴ کاراکتر و برابر با تکرار آن باشد.');
            Response::redirect('/profile');
        }

        $repo = new UserRepository();
        $existingUser = $repo->findByUsername($username);
        if ($existingUser !== null && (int) $existingUser['id'] !== $userId) {
            Response::flash('error', 'این نام کاربری توسط فرد دیگری استفاده می‌شود.');
            Response::redirect('/profile');
        }
        if ($email !== '') {
            $existingEmail = $repo->findByEmail($email);
            if ($existingEmail !== null && (int) $existingEmail['id'] !== $userId) {
                Response::flash('error', 'این ایمیل قبلاً ثبت شده است.');
                Response::redirect('/profile');
            }
        }

        $repo->completeFirstLogin($userId, $name, $username, $email ?: null, $newPassword);
        session_regenerate_id(true);
        Response::flash('success', 'اطلاعات حساب و رمز عبور جدید با موفقیت ذخیره شد. حالا می‌توانید از تمام بخش‌های برنامه استفاده کنید.');
        Response::redirect('/');
    }

    public function updateAccount(): void
    {
        $user = self::requireUser(true);
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/profile');
        }

        $userId = (int) $user['id'];
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));

        if ($name === '' || !Security::isValidUsername($username)) {
            Response::flash('error', 'نام و نام کاربری معتبر (حداقل ۳ کاراکتر انگلیسی، عدد، نقطه یا خط تیره) وارد کنید.');
            Response::redirect('/profile');
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Response::flash('error', 'فرمت ایمیل معتبر نیست.');
            Response::redirect('/profile');
        }

        $repo = new UserRepository();
        $existingUser = $repo->findByUsername($username);
        if ($existingUser !== null && (int) $existingUser['id'] !== $userId) {
            Response::flash('error', 'این نام کاربری قبلاً انتخاب شده است.');
            Response::redirect('/profile');
        }
        if ($email !== '') {
            $existingEmail = $repo->findByEmail($email);
            if ($existingEmail !== null && (int) $existingEmail['id'] !== $userId) {
                Response::flash('error', 'این ایمیل قبلاً ثبت شده است.');
                Response::redirect('/profile');
            }
        }

        $repo->updateProfile($userId, $name, $username, $email ?: null);
        Response::flash('success', 'نام و نام کاربری با موفقیت به‌روزرسانی شد.');
        Response::redirect('/profile');
    }

    public function updatePassword(): void
    {
        $user = self::requireUser(true);
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/profile');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $next = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');

        $repo = new UserRepository();
        $fullUser = $repo->findByLogin((string) $user['username']);
        if (!$fullUser || !Security::verifyPassword($current, (string) $fullUser['password_hash'])) {
            Response::flash('error', 'رمز عبور فعلی اشتباه است.');
            Response::redirect('/profile');
        }

        if (strlen($next) < 4 || $next !== $confirm) {
            Response::flash('error', 'رمز عبور جدید باید حداقل ۴ کاراکتر باشد و با تکرار آن مطابقت داشته باشد.');
            Response::redirect('/profile');
        }

        $repo->updatePassword((int) $user['id'], $next, true);
        session_regenerate_id(true);
        Response::flash('success', 'رمز عبور با موفقیت تغییر یافت.');
        Response::redirect('/profile');
    }

    public function createApiToken(): void
    {
        $user = self::requireUser();
        if (((int) ($user['is_super_admin'] ?? 0)) !== 1) {
            http_response_code(403);
            Response::flash('error', 'فقط مدیر سیستم امکان ساخت توکن API دارد.');
            Response::redirect('/profile');
        }
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/profile');
        }

        $device = mb_substr(trim((string) ($_POST['device_name'] ?? 'mobile-app')), 0, 100) ?: 'mobile-app';
        $token = (new TokenRepository())->issue((int) $user['id'], $device);
        $_SESSION['_new_api_token'] = $token;
        Response::flash('success', 'توکن API جدید ساخته شد. آن را در جای امن ذخیره کنید.');
        Response::redirect('/profile');
    }
}
