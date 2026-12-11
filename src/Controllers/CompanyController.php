<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Domain\SettlementCalculator;
use Hesabam\Repositories\CompanyRepository;
use Hesabam\Repositories\DepositRepository;
use Hesabam\Repositories\ExpenseRepository;
use Hesabam\Repositories\UserRepository;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

final class CompanyController
{
    public static function requireCompany(int $companyId, bool $requireAdmin = false): array
    {
        $user = AuthController::requireUser();
        $isSuperAdmin = ((int) $user['is_super_admin']) === 1;
        $company = (new CompanyRepository())->findForUser($companyId, (int) $user['id'], $isSuperAdmin);
        if (!$company) {
            http_response_code(403);
            Response::flash('error', 'شما به این گروه دسترسی ندارید.');
            Response::redirect('/groups');
        }
        if ($requireAdmin && !$isSuperAdmin && ($company['member_role'] ?? '') !== 'admin') {
            Response::flash('error', 'فقط مدیر گروه به این بخش دسترسی دارد.');
            Response::redirect('/companies/' . $companyId);
        }
        return ['user' => $user, 'company' => $company, 'isSuperAdmin' => $isSuperAdmin];
    }

    public function store(): void
    {
        $user = AuthController::requireUser();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/groups');
        }

        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 160);
        $selectedTags = array_map('strval', (array) ($_POST['tags'] ?? []));
        $customTags = (string) ($_POST['custom_tags'] ?? '');
        $tags = CompanyRepository::normalizeTags($selectedTags, $customTags);
        $rawGroupType = trim((string) ($_POST['group_type'] ?? ''));
        if ($tags === [] && $rawGroupType !== '' && $rawGroupType !== 'گروه') {
            $tags = [$rawGroupType];
        }
        $groupType = mb_substr($tags[0] ?? 'گروه', 0, 60);

        $description = trim((string) ($_POST['description'] ?? ''));
        $userCur = (string) ($user['default_currency'] ?? 'تومان');
        $userCal = ($user['default_calendar'] ?? 'jalali') === 'gregorian' ? 'gregorian' : 'jalali';
        $currency = mb_substr(trim((string) ($_POST['currency'] ?? $userCur)) ?: $userCur, 0, 30);
        $calendar = ($_POST['calendar'] ?? $userCal) === 'gregorian' ? 'gregorian' : 'jalali';

        if ($name === '') {
            Response::flash('error', 'نام گروه / حساب نمی‌تواند خالی باشد.');
            Response::redirect('/groups');
        }

        $userRepo = new UserRepository();
        $initialMemberIds = array_map('intval', (array) ($_POST['existing_members'] ?? []));
        $validInitialIds = [];
        foreach ($initialMemberIds as $uid) {
            if ($uid > 0 && $userRepo->findById($uid)) {
                $validInitialIds[] = $uid;
            }
        }

        $createdCreds = [];
        $quickRaw = trim((string) ($_POST['quick_members'] ?? ''));
        foreach ($this->parseQuickNames($quickRaw) as $qName) {
            $cred = $userRepo->createWithPin($qName);
            $validInitialIds[] = $cred['id'];
            $createdCreds[] = $cred;
        }

        $cid = (new CompanyRepository())->create(
            $name,
            $groupType,
            $description,
            $currency,
            $calendar,
            (int) $user['id'],
            $validInitialIds,
            $tags
        );
        if ($createdCreds !== []) {
            $_SESSION['_created_credentials'] = $createdCreds;
        }
        Response::flash('success', "گروه «{$name}» ایجاد شد.");
        Response::redirect('/companies/' . $cid);
    }

    public function show(int $companyId): void
    {
        $ctx = self::requireCompany($companyId);
        $company = $ctx['company'];
        $user = $ctx['user'];
        $isAdmin = $ctx['isSuperAdmin'] || ($company['member_role'] ?? '') === 'admin';

        $companyRepo = new CompanyRepository();
        $expenseRepo = new ExpenseRepository();
        $depositRepo = new DepositRepository();

        $members = $companyRepo->members($companyId);
        $expenses = $expenseRepo->listByCompany($companyId);
        $deposits = $depositRepo->listByCompany($companyId);
        $settlement = SettlementCalculator::calculate($members, $expenses, $deposits);
        $createdCreds = $_SESSION['_created_credentials'] ?? [];
        unset($_SESSION['_created_credentials']);

        Response::view('companies/show', [
            'title' => (string) $company['name'],
            'user' => $user,
            'company' => $company,
            'isAdmin' => $isAdmin,
            'members' => $members,
            'expenses' => $expenses,
            'deposits' => $deposits,
            'settlement' => $settlement,
            'createdCredentials' => is_array($createdCreds) ? $createdCreds : [],
        ]);
    }

    public function members(int $companyId): void
    {
        $ctx = self::requireCompany($companyId, true);
        $company = $ctx['company'];
        $user = $ctx['user'];

        $companyRepo = new CompanyRepository();
        $userRepo = new UserRepository();

        $members = $companyRepo->members($companyId);
        $memberIds = array_map(static fn(array $m): int => (int) $m['id'], $members);
        $allUsers = $userRepo->all();
        $availableUsers = array_values(array_filter(
            $allUsers,
            static fn(array $u): bool => !in_array((int) $u['id'], $memberIds, true)
        ));
        $createdCreds = $_SESSION['_created_credentials'] ?? [];
        unset($_SESSION['_created_credentials']);

        Response::view('companies/members', [
            'title' => 'اعضا و تنظیمات - ' . $company['name'],
            'user' => $user,
            'company' => $company,
            'members' => $members,
            'availableUsers' => $availableUsers,
            'groupTypePresets' => DashboardController::GROUP_TYPE_PRESETS,
            'createdCredentials' => is_array($createdCreds) ? $createdCreds : [],
        ]);
    }

    public function addMember(int $companyId): void
    {
        self::requireCompany($companyId, true);
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect("/companies/{$companyId}/members");
        }

        $mode = (string) ($_POST['mode'] ?? 'existing');
        $role = ($_POST['role'] ?? 'member') === 'admin' ? 'admin' : 'member';
        $companyRepo = new CompanyRepository();
        $userRepo = new UserRepository();

        if ($mode === 'quick_batch') {
            $names = $this->parseQuickNames((string) ($_POST['quick_names'] ?? ''));
            if ($names === []) {
                Response::flash('error', 'حداقل یک نام وارد کنید.');
                Response::redirect("/companies/{$companyId}/members");
            }
            $createdCreds = [];
            foreach ($names as $name) {
                $cred = $userRepo->createWithPin($name);
                $companyRepo->addOrUpdateMember($companyId, $cred['id'], $role);
                $createdCreds[] = $cred;
            }
            $_SESSION['_created_credentials'] = $createdCreds;
            Response::flash('success', count($createdCreds) . ' نفر با رمز اولیه ۴ رقمی ساخته و به گروه اضافه شدند.');
            Response::redirect("/companies/{$companyId}/members");
        }

        if ($mode === 'new_user') {
            $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
            $username = strtolower(trim((string) ($_POST['username'] ?? '')));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');

            if ($name === '') {
                Response::flash('error', 'نام عضو نمی‌تواند خالی باشد.');
                Response::redirect("/companies/{$companyId}/members");
            }
            if ($username !== '' && !Security::isValidUsername($username)) {
                Response::flash('error', 'نام کاربری باید شامل حروف انگلیسی، عدد، نقطه یا خط تیره (حداقل ۳ کاراکتر) باشد.');
                Response::redirect("/companies/{$companyId}/members");
            }
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                Response::flash('error', 'فرمت ایمیل معتبر نیست.');
                Response::redirect("/companies/{$companyId}/members");
            }
            if ($username !== '' && $userRepo->findByUsername($username) !== null) {
                Response::flash('error', 'این نام کاربری قبلاً ثبت شده است. از بخش انتخاب کاربران موجود استفاده کنید.');
                Response::redirect("/companies/{$companyId}/members");
            }
            if ($email !== '' && $userRepo->findByEmail($email) !== null) {
                Response::flash('error', 'این ایمیل قبلاً ثبت شده است.');
                Response::redirect("/companies/{$companyId}/members");
            }

            if ($password === '') {
                $cred = $userRepo->createWithPin($name, $username ?: null, $email ?: null, false);
                $companyRepo->addOrUpdateMember($companyId, $cred['id'], $role);
                $_SESSION['_created_credentials'] = [$cred];
                Response::flash('success', "کاربر «{$name}» با رمز اولیه ۴ رقمی ساخته و به گروه اضافه شد.");
                Response::redirect("/companies/{$companyId}/members");
            }

            if (strlen($password) < 4) {
                Response::flash('error', 'رمز عبور باید حداقل ۴ کاراکتر باشد (یا خالی بگذارید تا رمز ۴ رقمی تصادفی ساخته شود).');
                Response::redirect("/companies/{$companyId}/members");
            }

            $finalUsername = $username !== '' ? $username : $userRepo->generateUniqueUsername();
            $mustChange = isset($_POST['must_change_password']);
            $newUid = $userRepo->create($name, $finalUsername, $email ?: null, $password, false, $mustChange);
            $companyRepo->addOrUpdateMember($companyId, $newUid, $role);
            $_SESSION['_created_credentials'] = [[
                'name' => $name,
                'username' => $finalUsername,
                'pin' => $password,
            ]];
            Response::flash('success', "کاربر «{$name}» ساخته و به گروه اضافه شد.");
            Response::redirect("/companies/{$companyId}/members");
        }

        $targetIds = array_map('intval', (array) ($_POST['user_ids'] ?? []));
        if ($targetIds === [] && isset($_POST['user_id'])) {
            $targetIds = [(int) $_POST['user_id']];
        }

        $addedCount = 0;
        foreach ($targetIds as $targetUserId) {
            if ($targetUserId > 0 && $userRepo->findById($targetUserId)) {
                $companyRepo->addOrUpdateMember($companyId, $targetUserId, $role);
                ++$addedCount;
            }
        }

        if ($addedCount === 0) {
            Response::flash('error', 'هیچ کاربر معتبری انتخاب نشده است.');
            Response::redirect("/companies/{$companyId}/members");
        }

        Response::flash('success', "{$addedCount} عضو با موفقیت به گروه اضافه/به‌روزرسانی شد.");
        Response::redirect("/companies/{$companyId}/members");
    }

    public function removeMember(int $companyId, int $memberId): void
    {
        $ctx = self::requireCompany($companyId, true);
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect("/companies/{$companyId}/members");
        }

        if ($memberId === (int) $ctx['user']['id']) {
            Response::flash('error', 'نمی‌توانید خودتان را حذف کنید.');
            Response::redirect("/companies/{$companyId}/members");
        }

        (new CompanyRepository())->removeMember($companyId, $memberId);
        Response::flash('success', 'عضو از گروه حذف شد.');
        Response::redirect("/companies/{$companyId}/members");
    }

    public function updateSettings(int $companyId): void
    {
        self::requireCompany($companyId, true);
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect("/companies/{$companyId}/members");
        }

        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 160);
        $selectedTags = array_map('strval', (array) ($_POST['tags'] ?? []));
        $customTags = (string) ($_POST['custom_tags'] ?? '');
        $tags = CompanyRepository::normalizeTags($selectedTags, $customTags);
        $rawGroupType = trim((string) ($_POST['group_type'] ?? ''));
        if ($tags === [] && $rawGroupType !== '' && $rawGroupType !== 'گروه') {
            $tags = [$rawGroupType];
        }
        $groupType = mb_substr($tags[0] ?? 'گروه', 0, 60);

        $description = trim((string) ($_POST['description'] ?? ''));
        $currency = mb_substr(trim((string) ($_POST['currency'] ?? 'تومان')) ?: 'تومان', 0, 30);
        $calendar = ($_POST['calendar'] ?? 'jalali') === 'gregorian' ? 'gregorian' : 'jalali';

        if ($name === '') {
            Response::flash('error', 'نام گروه نمی‌تواند خالی باشد.');
            Response::redirect("/companies/{$companyId}/members");
        }

        (new CompanyRepository())->updateSettings($companyId, $name, $groupType, $description, $currency, $calendar, $tags);
        Response::flash('success', 'تنظیمات و تگ‌های گروه ذخیره شد.');
        Response::redirect("/companies/{$companyId}/members");
    }

    public function deleteGroup(int $companyId): void
    {
        $ctx = self::requireCompany($companyId, true);
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect("/companies/{$companyId}/members");
        }

        $name = (string) $ctx['company']['name'];
        (new CompanyRepository())->delete($companyId);
        Response::flash('success', "گروه «{$name}» و اطلاعات آن حذف شد.");
        Response::redirect('/groups');
    }

    /**
     * @return array<int, string>
     */
    private function parseQuickNames(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }
        $parts = preg_split('/[\r\n,،;]+/u', $raw) ?: [];
        $names = [];
        foreach ($parts as $p) {
            $clean = trim($p);
            if ($clean !== '') {
                $names[] = $clean;
            }
        }
        return $names;
    }
}
