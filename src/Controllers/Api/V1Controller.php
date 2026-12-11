<?php

declare(strict_types=1);

namespace Hesabam\Controllers\Api;

use Hesabam\Domain\SettlementCalculator;
use Hesabam\Repositories\CompanyRepository;
use Hesabam\Repositories\DepositRepository;
use Hesabam\Repositories\ExpenseRepository;
use Hesabam\Repositories\PersonalExpenseRepository;
use Hesabam\Repositories\RegistrationInviteRepository;
use Hesabam\Repositories\SettingsRepository;
use Hesabam\Repositories\TokenRepository;
use Hesabam\Repositories\UserRepository;
use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

final class V1Controller
{
    public function handle(string $method, string $path): void
    {
        // Strip /api/v1 prefix
        $route = substr($path, strlen('/api/v1')) ?: '/';

        if ($method === 'GET' && $route === '/health') {
            Response::json(['ok' => true, 'service' => 'hesabam', 'version' => '1.0']);
        }

        if ($method === 'POST' && $route === '/auth/login') {
            $this->login();
        }

        if ($method === 'POST' && $route === '/auth/register') {
            $this->register();
        }

        $user = $this->authenticate();

        if ($method === 'POST' && $route === '/auth/logout') {
            $token = Security::bearerToken();
            if ($token !== null) {
                (new TokenRepository())->revoke($token);
            }
            Response::json(['ok' => true]);
        }

        if ($method === 'GET' && $route === '/me') {
            Response::json(['ok' => true, 'user' => $user]);
        }

        if ($route === '/settings') {
            if ($method === 'GET') {
                Response::json([
                    'ok' => true,
                    'user_settings' => [
                        'default_currency' => $user['default_currency'] ?? 'تومان',
                        'default_calendar' => $user['default_calendar'] ?? 'jalali',
                        'number_digits' => $user['number_digits'] ?? 'persian',
                    ],
                ]);
            }
            if ($method === 'POST' || $method === 'PUT') {
                $body = $this->jsonBody();
                $cur = trim((string) ($body['default_currency'] ?? ($user['default_currency'] ?? 'تومان'))) ?: 'تومان';
                $cal = ($body['default_calendar'] ?? ($user['default_calendar'] ?? 'jalali')) === 'gregorian' ? 'gregorian' : 'jalali';
                $dig = ($body['number_digits'] ?? ($user['number_digits'] ?? 'persian')) === 'latin' ? 'latin' : 'persian';
                (new UserRepository())->updatePreferences((int) $user['id'], $cur, $cal, $dig);
                Response::json(['ok' => true]);
            }
        }

        // Normalize /groups* API alias to /companies*
        if ($route === '/groups' || str_starts_with($route, '/groups/')) {
            $route = '/companies' . substr($route, strlen('/groups'));
        }

        if ($route === '/companies') {
            $isSuper = ((int) $user['is_super_admin']) === 1;
            if ($method === 'GET') {
                $tag = isset($_GET['tag']) ? trim((string) $_GET['tag']) : null;
                $companies = (new CompanyRepository())->forUser((int) $user['id'], $isSuper, $tag ?: null);
                Response::json(['ok' => true, 'companies' => $companies]);
            }
            if ($method === 'POST') {
                $body = $this->jsonBody();
                $name = mb_substr(trim((string) ($body['name'] ?? '')), 0, 160);
                $tags = CompanyRepository::normalizeTags((array) ($body['tags'] ?? []));
                $groupType = mb_substr(trim((string) ($body['group_type'] ?? '')), 0, 60);
                if ($tags === [] && $groupType !== '') {
                    $tags = [$groupType];
                }
                $primary = mb_substr($tags[0] ?? 'گروه', 0, 60);
                $description = isset($body['description']) ? mb_substr(trim((string) $body['description']), 0, 2000) : null;
                $userCur = (string) ($user['default_currency'] ?? 'تومان');
                $userCal = ($user['default_calendar'] ?? 'jalali') === 'gregorian' ? 'gregorian' : 'jalali';
                $currency = mb_substr(trim((string) ($body['currency'] ?? $userCur)) ?: $userCur, 0, 30);
                $calendar = ($body['calendar'] ?? $userCal) === 'gregorian' ? 'gregorian' : 'jalali';
                if ($name === '') {
                    Response::json(['ok' => false, 'error' => 'name is required'], 422);
                }
                $memberIds = array_map('intval', (array) ($body['member_ids'] ?? []));
                $cid = (new CompanyRepository())->create($name, $primary, $description, $currency, $calendar, (int) $user['id'], $memberIds, $tags);
                Response::json(['ok' => true, 'id' => $cid], 201);
            }
        }

        if (preg_match('#^/companies/(\d+)$#', $route, $m) && $method === 'GET') {
            $cid = (int) $m[1];
            $company = $this->requireCompanyAccess($cid, $user);
            $members = (new CompanyRepository())->members($cid);
            $expenses = (new ExpenseRepository())->listByCompany($cid);
            $deposits = (new DepositRepository())->listByCompany($cid);
            $settlement = SettlementCalculator::calculate($members, $expenses, $deposits);
            Response::json([
                'ok' => true,
                'company' => $company,
                'members' => $members,
                'settlement' => $settlement,
            ]);
        }

        if (preg_match('#^/companies/(\d+)/expenses$#', $route, $m)) {
            $cid = (int) $m[1];
            $this->requireCompanyAccess($cid, $user);
            if ($method === 'GET') {
                Response::json(['ok' => true, 'expenses' => (new ExpenseRepository())->listByCompany($cid)]);
            }
            if ($method === 'POST') {
                $this->storeCompanyExpense($cid, $user);
            }
        }

        if (preg_match('#^/companies/(\d+)/deposits$#', $route, $m)) {
            $cid = (int) $m[1];
            $this->requireCompanyAccess($cid, $user);
            if ($method === 'GET') {
                Response::json(['ok' => true, 'deposits' => (new DepositRepository())->listByCompany($cid)]);
            }
            if ($method === 'POST') {
                $this->storeCompanyDeposit($cid, $user);
            }
        }

        if (preg_match('#^/companies/(\d+)/settlement$#', $route, $m) && $method === 'GET') {
            $cid = (int) $m[1];
            $company = $this->requireCompanyAccess($cid, $user);
            $members = (new CompanyRepository())->members($cid);
            $expenses = (new ExpenseRepository())->listByCompany($cid);
            $deposits = (new DepositRepository())->listByCompany($cid);
            Response::json([
                'ok' => true,
                'company' => $company,
                'settlement' => SettlementCalculator::calculate($members, $expenses, $deposits),
            ]);
        }

        if ($route === '/personal-expenses') {
            $repo = new PersonalExpenseRepository();
            $uid = (int) $user['id'];
            if ($method === 'GET') {
                $from = $_GET['from'] ?? null;
                $to = $_GET['to'] ?? null;
                $q = $_GET['q'] ?? null;
                $cat = $_GET['category'] ?? null;
                $items = $repo->listForUser($uid, $from ?: null, $to ?: null, $q ?: null, $cat ?: null);
                $today = date('Y-m-d');
                Response::json([
                    'ok' => true,
                    'today_total' => $repo->sumRange($uid, $today, $today),
                    'items' => $items,
                ]);
            }
            if ($method === 'POST') {
                $body = $this->jsonBody();
                $title = mb_substr(trim((string) ($body['title'] ?? '')), 0, 200);
                $category = mb_substr(trim((string) ($body['category'] ?? 'روزمره')) ?: 'روزمره', 0, 80);
                $amount = Jalali::parseAmount((string) ($body['amount'] ?? '0'));
                $date = Jalali::parseToGregorian((string) ($body['expense_date'] ?? ''), date('Y-m-d'));
                $notes = isset($body['notes']) ? mb_substr(trim((string) $body['notes']), 0, 2000) : null;
                if ($title === '' || $amount <= 0) {
                    Response::json(['ok' => false, 'error' => 'title and positive amount are required'], 422);
                }
                $id = $repo->create($uid, $title, $category, $amount, $date, $notes);
                Response::json(['ok' => true, 'id' => $id], 201);
            }
        }

        if (preg_match('#^/personal-expenses/(\d+)$#', $route, $m) && $method === 'DELETE') {
            (new PersonalExpenseRepository())->delete((int) $m[1], (int) $user['id']);
            Response::json(['ok' => true]);
        }

        Response::json(['ok' => false, 'error' => 'Endpoint not found'], 404);
    }

    private function login(): never
    {
        $body = $this->jsonBody();
        $login = strtolower(trim((string) ($body['login'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $device = mb_substr(trim((string) ($body['device_name'] ?? 'mobile-app')), 0, 100) ?: 'mobile-app';

        if ($login === '' || $password === '') {
            Response::json(['ok' => false, 'error' => 'Login and password are required'], 422);
        }

        $ip = Security::clientIp();
        $ipKey = 'api_login_ip:' . $ip;
        $userKey = 'api_login:' . $ip . ':' . $login;
        $retry = Security::rateLimitRetryAfter($userKey, 10, 600) ?? Security::rateLimitRetryAfter($ipKey, 30, 600);
        if ($retry !== null) {
            header('Retry-After: ' . $retry);
            Response::json(['ok' => false, 'error' => 'Too many login attempts'], 429);
        }

        $user = (new UserRepository())->findByLogin($login);
        if (!$user || !Security::verifyPassword($password, (string) $user['password_hash'])) {
            Security::hitRateLimit($ipKey, 600);
            Security::hitRateLimit($userKey, 600);
            Response::json(['ok' => false, 'error' => 'Invalid credentials'], 401);
        }

        if (((int) ($user['must_change_password'] ?? 0)) === 1) {
            Response::json(['ok' => false, 'error' => 'Initial PIN must be changed on web login first'], 403);
        }

        Security::resetRateLimit($userKey);
        $token = (new TokenRepository())->issue((int) $user['id'], $device);
        Response::json([
            'ok' => true,
            'token' => $token,
            'user' => [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'username' => $user['username'],
                'email' => $user['email'],
                'is_super_admin' => ((int) ($user['is_super_admin'] ?? 0)) === 1,
                'must_change_password' => false,
                'default_currency' => $user['default_currency'] ?? 'تومان',
                'default_calendar' => $user['default_calendar'] ?? 'jalali',
                'number_digits' => $user['number_digits'] ?? 'persian',
            ],
        ]);
    }

    private function register(): never
    {
        $regKey = 'api_reg:' . Security::clientIp();
        $retry = Security::rateLimitRetryAfter($regKey, 15, 600);
        if ($retry !== null) {
            header('Retry-After: ' . $retry);
            Response::json(['ok' => false, 'error' => 'Too many registration attempts'], 429);
        }

        $regMode = (new SettingsRepository())->registrationMode();
        if ($regMode === 'disabled') {
            Response::json(['ok' => false, 'error' => 'Registration is disabled by administrator'], 403);
        }

        $body = $this->jsonBody();
        $name = mb_substr(trim((string) ($body['name'] ?? '')), 0, 120);
        $username = strtolower(trim((string) ($body['username'] ?? '')));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $device = mb_substr(trim((string) ($body['device_name'] ?? 'mobile-app')), 0, 100) ?: 'mobile-app';

        if ($name === '' || !Security::isValidUsername($username)) {
            Response::json(['ok' => false, 'error' => 'Valid name and username (3-60 chars: a-z, 0-9, _, ., -) are required'], 422);
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Response::json(['ok' => false, 'error' => 'Invalid email format'], 422);
        }
        if (strlen($password) < 4) {
            Response::json(['ok' => false, 'error' => 'Password must be at least 4 characters'], 422);
        }

        $inviteRepo = new RegistrationInviteRepository();
        $matchedInvite = null;
        if ($regMode === 'invite_only') {
            $matchedInvite = $inviteRepo->findActiveMatch($username, $email);
            if ($matchedInvite === null) {
                Security::hitRateLimit($regKey, 600);
                Response::json(['ok' => false, 'error' => 'Registration is restricted to admin-approved emails or usernames'], 403);
            }
        }

        $repo = new UserRepository();
        if ($repo->findByUsername($username) !== null) {
            Response::json(['ok' => false, 'error' => 'Username already taken'], 409);
        }
        if ($email !== '' && $repo->findByEmail($email) !== null) {
            Response::json(['ok' => false, 'error' => 'Email already registered'], 409);
        }

        Security::hitRateLimit($regKey, 600);
        $uid = $repo->create($name, $username, $email ?: null, $password, false, false);
        if ($matchedInvite !== null) {
            $inviteRepo->markUsed((int) $matchedInvite['id'], $uid);
        }
        $createdUser = $repo->findById($uid);
        $token = (new TokenRepository())->issue($uid, $device);
        Response::json([
            'ok' => true,
            'token' => $token,
            'user' => [
                'id' => $uid,
                'name' => $name,
                'username' => $username,
                'email' => $email ?: null,
                'is_super_admin' => false,
                'must_change_password' => false,
                'default_currency' => $createdUser['default_currency'] ?? 'تومان',
                'default_calendar' => $createdUser['default_calendar'] ?? 'jalali',
                'number_digits' => $createdUser['number_digits'] ?? 'persian',
            ],
        ], 201);
    }

    private function authenticate(): array
    {
        $bearer = Security::bearerToken();
        if ($bearer !== null) {
            $user = (new TokenRepository())->findUserByPlainToken($bearer);
            if ($user) {
                if (((int) ($user['must_change_password'] ?? 0)) === 1) {
                    Response::json(['ok' => false, 'error' => 'Password change required before API access'], 403);
                }
                return $user;
            }
            Response::json(['ok' => false, 'error' => 'Invalid or expired token'], 401);
        }

        $uid = Security::sessionUserId();
        if ($uid !== null) {
            $user = (new UserRepository())->findById($uid);
            if ($user) {
                if (((int) ($user['must_change_password'] ?? 0)) === 1) {
                    Response::json(['ok' => false, 'error' => 'Password change required before API access'], 403);
                }
                return $user;
            }
        }

        Response::json(['ok' => false, 'error' => 'Unauthorized'], 401);
    }

    private function requireCompanyAccess(int $companyId, array $user): array
    {
        $isSuper = ((int) $user['is_super_admin']) === 1;
        $company = (new CompanyRepository())->findForUser($companyId, (int) $user['id'], $isSuper);
        if (!$company) {
            Response::json(['ok' => false, 'error' => 'Forbidden'], 403);
        }
        return $company;
    }

    private function storeCompanyExpense(int $companyId, array $user): never
    {
        $body = $this->jsonBody();
        $title = mb_substr(trim((string) ($body['title'] ?? '')), 0, 200);
        $category = mb_substr(trim((string) ($body['category'] ?? 'عمومی')) ?: 'عمومی', 0, 80);
        $totalAmount = Jalali::parseAmount((string) ($body['total_amount'] ?? '0'));
        $date = Jalali::parseToGregorian((string) ($body['expense_date'] ?? ''), date('Y-m-d'));
        $notes = isset($body['notes']) ? trim((string) $body['notes']) : null;

        $members = (new CompanyRepository())->members($companyId);
        $validIds = array_map(static fn(array $m): int => (int) $m['id'], $members);
        $participantIds = $validIds;

        $rawPayments = (array) ($body['payments'] ?? []);
        $payments = [];
        foreach ($rawPayments as $p) {
            if (!is_array($p)) {
                continue;
            }
            $ptype = ($p['payer_type'] ?? 'user') === 'shared_fund' ? 'shared_fund' : 'user';
            $uid = $ptype === 'shared_fund' ? null : (int) ($p['user_id'] ?? 0);
            $amt = Jalali::parseAmount((string) ($p['amount'] ?? '0'));
            if ($amt <= 0) {
                continue;
            }
            if ($ptype === 'user' && ($uid === null || !in_array($uid, $validIds, true))) {
                continue;
            }
            $payments[] = ['payer_type' => $ptype, 'user_id' => $uid, 'amount' => $amt];
        }

        if ($title === '' || $totalAmount <= 0 || $participantIds === [] || array_sum(array_column($payments, 'amount')) !== $totalAmount) {
            Response::json(['ok' => false, 'error' => 'Invalid expense payload or payment sum mismatch'], 422);
        }

        $id = (new ExpenseRepository())->create($companyId, $title, $category, $totalAmount, $date, $notes, (int) $user['id'], $payments, $participantIds);
        Response::json(['ok' => true, 'id' => $id], 201);
    }

    private function storeCompanyDeposit(int $companyId, array $user): never
    {
        $body = $this->jsonBody();
        $members = (new CompanyRepository())->members($companyId);
        $validIds = array_map(static fn(array $m): int => (int) $m['id'], $members);

        $fromId = (int) ($body['from_user_id'] ?? $user['id']);
        $targetType = ($body['target_type'] ?? 'shared_fund') === 'person' ? 'person' : 'shared_fund';
        $toId = $targetType === 'person' ? (int) ($body['to_user_id'] ?? 0) : null;
        $amount = Jalali::parseAmount((string) ($body['amount'] ?? '0'));
        $date = Jalali::parseToGregorian((string) ($body['deposit_date'] ?? ''), date('Y-m-d'));
        $title = mb_substr(trim((string) ($body['title'] ?? ($targetType === 'person' ? 'واریز مستقیم' : 'واریز به حساب مشترک'))), 0, 200);
        $notes = isset($body['notes']) ? mb_substr(trim((string) $body['notes']), 0, 2000) : null;

        if (!in_array($fromId, $validIds, true) || $amount <= 0) {
            Response::json(['ok' => false, 'error' => 'Invalid deposit payload'], 422);
        }
        if ($targetType === 'person' && ($toId === null || !in_array($toId, $validIds, true) || $toId === $fromId)) {
            Response::json(['ok' => false, 'error' => 'Invalid target person'], 422);
        }

        $id = (new DepositRepository())->create($companyId, $fromId, $targetType, $toId, $amount, $date, $title, $notes, (int) $user['id']);
        Response::json(['ok' => true, 'id' => $id], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return $_POST;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
