<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Repositories\CompanyRepository;
use Hesabam\Repositories\ExpenseRepository;
use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

final class ExpenseController
{
    public function create(int $companyId): void
    {
        $ctx = CompanyController::requireCompany($companyId);
        $members = (new CompanyRepository())->members($companyId);

        Response::view('companies/expense_form', [
            'title' => 'ثبت خرید / هزینه مشترک',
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
            Response::redirect("/companies/{$companyId}/expenses/create");
        }

        $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 200);
        $category = mb_substr(trim((string) ($_POST['category'] ?? 'عمومی')) ?: 'عمومی', 0, 80);
        $totalAmount = Jalali::parseAmount((string) ($_POST['total_amount'] ?? '0'));
        $dateRaw = trim((string) ($_POST['expense_date'] ?? ''));
        $expenseDate = Jalali::parseToGregorian($dateRaw, date('Y-m-d'));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $paymentMode = (string) ($_POST['payment_mode'] ?? 'single_user');

        $members = (new CompanyRepository())->members($companyId);
        $validMemberIds = array_map(static fn(array $m): int => (int) $m['id'], $members);
        $participantIds = $validMemberIds;

        if ($participantIds === []) {
            Response::flash('error', 'گروه باید حداقل یک عضو داشته باشد.');
            Response::redirect("/companies/{$companyId}/expenses/create");
        }
        if ($title === '' || $totalAmount <= 0) {
            Response::flash('error', 'عنوان و مبلغ معتبر خرید را وارد کنید.');
            Response::redirect("/companies/{$companyId}/expenses/create");
        }

        $payments = [];
        if ($paymentMode === 'shared_fund') {
            $payments[] = [
                'payer_type' => 'shared_fund',
                'user_id' => null,
                'amount' => $totalAmount,
            ];
        } elseif ($paymentMode === 'multi') {
            $fundAmount = Jalali::parseAmount((string) ($_POST['multi_shared_fund'] ?? '0'));
            if ($fundAmount > 0) {
                $payments[] = [
                    'payer_type' => 'shared_fund',
                    'user_id' => null,
                    'amount' => $fundAmount,
                ];
            }
            $userAmounts = (array) ($_POST['multi_user'] ?? []);
            foreach ($userAmounts as $uidRaw => $amtRaw) {
                $uid = (int) $uidRaw;
                $amt = Jalali::parseAmount((string) $amtRaw);
                if ($amt > 0 && in_array($uid, $validMemberIds, true)) {
                    $payments[] = [
                        'payer_type' => 'user',
                        'user_id' => $uid,
                        'amount' => $amt,
                    ];
                }
            }
            $sumPayments = array_sum(array_column($payments, 'amount'));
            if ($sumPayments !== $totalAmount) {
                Response::flash('error', 'مجموع مبالغ پرداختی افراد و حساب مشترک باید دقیقاً برابر با مبلغ کل خرید باشد.');
                Response::redirect("/companies/{$companyId}/expenses/create");
            }
        } else {
            $payerId = (int) ($_POST['single_payer_id'] ?? $user['id']);
            if (!in_array($payerId, $validMemberIds, true)) {
                Response::flash('error', 'شخص پرداخت‌کننده معتبر نیست.');
                Response::redirect("/companies/{$companyId}/expenses/create");
            }
            $payments[] = [
                'payer_type' => 'user',
                'user_id' => $payerId,
                'amount' => $totalAmount,
            ];
        }

        (new ExpenseRepository())->create(
            $companyId,
            $title,
            $category,
            $totalAmount,
            $expenseDate,
            $notes,
            (int) $user['id'],
            $payments,
            $participantIds
        );

        Response::flash('success', "هزینه «{$title}» با موفقیت ثبت شد.");
        Response::redirect("/companies/{$companyId}");
    }

    public function delete(int $companyId, int $expenseId): void
    {
        $ctx = CompanyController::requireCompany($companyId);
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect("/companies/{$companyId}");
        }

        $repo = new ExpenseRepository();
        $expense = $repo->find($expenseId, $companyId);
        if (!$expense) {
            Response::flash('error', 'هزینه یافت نشد.');
            Response::redirect("/companies/{$companyId}");
        }

        $isAdmin = $ctx['isSuperAdmin'] || ($ctx['company']['member_role'] ?? '') === 'admin';
        if (!$isAdmin && (int) $expense['created_by'] !== (int) $ctx['user']['id']) {
            Response::flash('error', 'اجازه حذف این هزینه را ندارید.');
            Response::redirect("/companies/{$companyId}");
        }

        $repo->delete($expenseId, $companyId);
        Response::flash('success', 'هزینه حذف شد.');
        Response::redirect("/companies/{$companyId}");
    }
}
