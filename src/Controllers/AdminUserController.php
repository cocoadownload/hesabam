<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Repositories\RegistrationInviteRepository;
use Hesabam\Repositories\SettingsRepository;
use Hesabam\Repositories\UserRepository;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

final class AdminUserController
{
    public static function requireSuperAdmin(): array
    {
        $user = AuthController::requireUser();
        if (((int) ($user['is_super_admin'] ?? 0)) !== 1) {
            http_response_code(403);
            Response::flash('error', 'فقط مدیر سیستم به بخش مدیریت کاربران دسترسی دارد.');
            Response::redirect('/');
        }
        return $user;
    }

    public function index(): void
    {
        self::requireSuperAdmin();
        Response::redirect('/settings?tab=users');
    }

    public function store(): void
    {
        self::requireSuperAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/settings?tab=users');
        }

        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $isSuperAdmin = isset($_POST['is_super_admin']);
        $mustChange = isset($_POST['must_change_password']);

        if ($name === '') {
            Response::flash('error', 'نام کاربر نمی‌تواند خالی باشد.');
            Response::redirect('/settings?tab=users');
        }

        $repo = new UserRepository();
        if ($username !== '' && !Security::isValidUsername($username)) {
            Response::flash('error', 'نام کاربری باید شامل حروف انگلیسی، عدد، نقطه یا خط تیره (حداقل ۳ کاراکتر) باشد.');
            Response::redirect('/settings?tab=users');
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Response::flash('error', 'فرمت ایمیل معتبر نیست.');
            Response::redirect('/settings?tab=users');
        }
        if ($username !== '' && $repo->findByUsername($username) !== null) {
            Response::flash('error', 'این نام کاربری قبلاً ثبت شده است.');
            Response::redirect('/settings?tab=users');
        }
        if ($email !== '' && $repo->findByEmail($email) !== null) {
            Response::flash('error', 'این ایمیل قبلاً ثبت شده است.');
            Response::redirect('/settings?tab=users');
        }

        if ($password === '') {
            $cred = $repo->createWithPin($name, $username ?: null, $email ?: null, $isSuperAdmin);
            $_SESSION['_created_credentials'] = [$cred];
            Response::flash('success', "کاربر «{$name}» با رمز اولیه ۴ رقمی ساخته شد.");
            Response::redirect('/settings?tab=users');
        }

        if (strlen($password) < 4) {
            Response::flash('error', 'رمز عبور باید حداقل ۴ کاراکتر باشد (یا خالی بگذارید تا رمز ۴ رقمی تصادفی ساخته شود).');
            Response::redirect('/settings?tab=users');
        }

        $finalUsername = $username !== '' ? $username : $repo->generateUniqueUsername();
        $repo->create($name, $finalUsername, $email ?: null, $password, $isSuperAdmin, $mustChange);
        $_SESSION['_created_credentials'] = [[
            'name' => $name,
            'username' => $finalUsername,
            'pin' => $password,
        ]];
        Response::flash('success', "کاربر «{$name}» ایجاد شد.");
        Response::redirect('/settings?tab=users');
    }

    public function update(int $targetId): void
    {
        $admin = self::requireSuperAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/settings?tab=users');
        }

        $repo = new UserRepository();
        $target = $repo->findById($targetId);
        if (!$target) {
            Response::flash('error', 'کاربر یافت نشد.');
            Response::redirect('/settings?tab=users');
        }

        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $isSuperAdmin = isset($_POST['is_super_admin']);

        if ((int) $admin['id'] === $targetId) {
            $isSuperAdmin = true; // Prevent super admin from locking themselves out
        }

        if ($name === '' || !Security::isValidUsername($username)) {
            Response::flash('error', 'نام و نام کاربری معتبر وارد کنید.');
            Response::redirect('/settings?tab=users');
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Response::flash('error', 'فرمت ایمیل معتبر نیست.');
            Response::redirect('/settings?tab=users');
        }

        $existingUser = $repo->findByUsername($username);
        if ($existingUser !== null && (int) $existingUser['id'] !== $targetId) {
            Response::flash('error', 'این نام کاربری قبلاً توسط فرد دیگری ثبت شده است.');
            Response::redirect('/settings?tab=users');
        }
        if ($email !== '') {
            $existingEmail = $repo->findByEmail($email);
            if ($existingEmail !== null && (int) $existingEmail['id'] !== $targetId) {
                Response::flash('error', 'این ایمیل قبلاً ثبت شده است.');
                Response::redirect('/settings?tab=users');
            }
        }

        $repo->updateAdminUser($targetId, $name, $username, $email ?: null, $isSuperAdmin);
        Response::flash('success', "اطلاعات کاربر «{$name}» به‌روزرسانی شد.");
        Response::redirect('/settings?tab=users');
    }

    public function resetPin(int $targetId): void
    {
        $admin = self::requireSuperAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/settings?tab=users');
        }

        if ((int) $admin['id'] === $targetId) {
            Response::flash('error', 'برای تغییر رمز خودتان از بخش پروفایل استفاده کنید.');
            Response::redirect('/settings?tab=users');
        }

        $repo = new UserRepository();
        $target = $repo->findById($targetId);
        if (!$target) {
            Response::flash('error', 'کاربر یافت نشد.');
            Response::redirect('/settings?tab=users');
        }

        $pin = $repo->resetToFourDigitPin($targetId);
        $_SESSION['_created_credentials'] = [[
            'name' => (string) $target['name'],
            'username' => (string) $target['username'],
            'pin' => $pin,
        ]];
        Response::flash('success', "رمز ۴ رقمی جدید برای «{$target['name']}» صادر شد و در اولین ورود باید تغییر یابد.");
        Response::redirect('/settings?tab=users');
    }

    public function delete(int $targetId): void
    {
        $admin = self::requireSuperAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/settings?tab=users');
        }

        if ((int) $admin['id'] === $targetId) {
            Response::flash('error', 'نمی‌توانید حساب کاربری خودتان را حذف کنید.');
            Response::redirect('/settings?tab=users');
        }

        (new UserRepository())->delete($targetId);
        Response::flash('success', 'کاربر حذف شد.');
        Response::redirect('/settings?tab=users');
    }

    public function updateRegistrationPolicy(): void
    {
        self::requireSuperAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/settings?tab=users');
        }

        $mode = (string) ($_POST['registration_mode'] ?? 'open');
        if (!in_array($mode, SettingsRepository::REGISTRATION_MODES, true)) {
            $mode = 'open';
        }

        (new SettingsRepository())->setMany(['registration_mode' => $mode]);
        $labels = [
            'open' => 'آزاد برای همه',
            'invite_only' => 'فقط ایمیل یا نام کاربری تاییدشده توسط مدیر',
            'disabled' => 'غیرفعال',
        ];
        Response::flash('success', 'وضعیت ثبت‌نام به «' . ($labels[$mode] ?? $mode) . '» تغییر یافت.');
        Response::redirect('/settings?tab=users');
    }

    public function addInvite(): void
    {
        $admin = self::requireSuperAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/settings?tab=users');
        }

        $raw = trim((string) ($_POST['identifiers'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));
        $parts = preg_split('/[\r\n,،;]+/u', $raw) ?: [];
        $repo = new RegistrationInviteRepository();

        $added = 0;
        $invalid = 0;
        foreach ($parts as $part) {
            $idn = strtolower(trim($part));
            if ($idn === '') {
                continue;
            }
            $isEmail = filter_var($idn, FILTER_VALIDATE_EMAIL) !== false;
            $isUser = Security::isValidUsername($idn);
            if (!$isEmail && !$isUser) {
                ++$invalid;
                continue;
            }
            if ($repo->add($idn, $note ?: null, (int) $admin['id'])) {
                ++$added;
            }
        }

        if ($added === 0 && $invalid > 0) {
            Response::flash('error', 'ایمیل یا نام کاربری معتبر وارد کنید (حداقل ۳ کاراکتر انگلیسی یا فرمت ایمیل).');
        } elseif ($added === 0) {
            Response::flash('error', 'مورد جدیدی برای افزودن ثبت نشد (ممکن است تکراری باشد).');
        } else {
            Response::flash('success', "{$added} ایمیل/نام کاربری به فهرست مجاز ثبت‌نام اضافه شد.");
        }
        Response::redirect('/settings?tab=users');
    }

    public function deleteInvite(int $inviteId): void
    {
        self::requireSuperAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/settings?tab=users');
        }

        (new RegistrationInviteRepository())->delete($inviteId);
        Response::flash('success', 'مورد از فهرست مجاز ثبت‌نام حذف شد.');
        Response::redirect('/settings?tab=users');
    }
}
