<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Repositories\CompanyRepository;
use Hesabam\Repositories\DepositRepository;
use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

final class DepositController
{
    public function create(int $companyId): void
    {
        $ctx = CompanyController::requireCompany($companyId);
        $members = (new CompanyRepository())->members($companyId);

        Response::view('companies/deposit_form', [
            'title' => 'اعلام واریزی',
            'user' => $ctx['user'],
            'company' => $ctx['company'],
            'members' => $members,
            'todayJalali' => Jalali::formatInputJalali(date('Y-m-d')),
            'todayGregorian' => date('Y-m-d'),
        ]);
    }

    public function store(int $companyId): void
    {
        $ctx = CompanyController::requireCompany($companyId);
        $user = $ctx['user'];

        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect("/companies/{$companyId}/deposits/create");
        }

        $members = (new CompanyRepository())->members($companyId);
        $validMemberIds = array_map(static fn(array $m): int => (int) $m['id'], $members);

        $fromUserId = (int) ($_POST['from_user_id'] ?? $user['id']);
        $targetType = ($_POST['target_type'] ?? 'shared_fund') === 'person' ? 'person' : 'shared_fund';
        $toUserId = $targetType === 'person' ? (int) ($_POST['to_user_id'] ?? 0) : null;
        $amount = Jalali::parseAmount((string) ($_POST['amount'] ?? '0'));
        $depositDate = Jalali::parseToGregorian((string) ($_POST['deposit_date'] ?? ''), date('Y-m-d'));
        $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 200);
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        if (!in_array($fromUserId, $validMemberIds, true)) {
            Response::flash('error', 'واریزکننده معتبر نیست.');
            Response::redirect("/companies/{$companyId}/deposits/create");
        }

        if ($amount <= 0) {
            Response::flash('error', 'مبلغ واریزی باید بزرگ‌تر از صفر باشد.');
            Response::redirect("/companies/{$companyId}/deposits/create");
        }

        if ($targetType === 'person') {
            if ($toUserId === null || !in_array($toUserId, $validMemberIds, true) || $toUserId === $fromUserId) {
                Response::flash('error', 'گیرنده واریزی باید یکی دیگر از اعضای گروه باشد.');
                Response::redirect("/companies/{$companyId}/deposits/create");
            }
            if ($title === '') {
                $title = 'واریز مستقیم به شخص';
            }
        } elseif ($title === '') {
            $title = 'واریز به حساب مشترک';
        }

        (new DepositRepository())->create(
            $companyId,
            $fromUserId,
            $targetType,
            $toUserId,
            $amount,
            $depositDate,
            $title,
            $notes,
            (int) $user['id']
        );

        Response::flash('success', 'واریزی با موفقیت ثبت شد.');
        $redirectTo = ($_POST['redirect_to'] ?? '') === 'settlement'
            ? "/companies/{$companyId}/settlement"
            : "/companies/{$companyId}";
        Response::redirect($redirectTo);
    }

    public function delete(int $companyId, int $depositId): void
    {
        $ctx = CompanyController::requireCompany($companyId);
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect("/companies/{$companyId}");
        }

        $repo = new DepositRepository();
        $deposit = $repo->find($depositId, $companyId);
        if (!$deposit) {
            Response::flash('error', 'واریزی یافت نشد.');
            Response::redirect("/companies/{$companyId}");
        }

        $isAdmin = $ctx['isSuperAdmin'] || ($ctx['company']['member_role'] ?? '') === 'admin';
        $uid = (int) $ctx['user']['id'];
        if (!$isAdmin && (int) $deposit['created_by'] !== $uid && (int) $deposit['from_user_id'] !== $uid) {
            Response::flash('error', 'اجازه حذف این واریزی را ندارید.');
            Response::redirect("/companies/{$companyId}");
        }

        $repo->delete($depositId, $companyId);
        Response::flash('success', 'واریزی حذف شد.');
        Response::redirect("/companies/{$companyId}");
    }
}
