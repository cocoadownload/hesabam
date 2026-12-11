<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Domain\SettlementCalculator;
use Hesabam\Repositories\CompanyRepository;
use Hesabam\Repositories\DepositRepository;
use Hesabam\Repositories\ExpenseRepository;
use Hesabam\Repositories\PersonalExpenseRepository;
use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

final class PersonalController
{
    private const CATEGORIES = [
        'روزمره',
        'خوراک و نوشیدنی',
        'حمل‌ونقل',
        'خرید',
        'قبض و اشتراک',
        'درمان و سلامت',
        'تفریح',
        'سایر',
    ];

    public function index(): void
    {
        $user = AuthController::requireUser();
        $userId = (int) $user['id'];
        $isSuperAdmin = ((int) $user['is_super_admin']) === 1;
        $currency = (string) ($user['default_currency'] ?? 'تومان');
        $calendar = ($user['default_calendar'] ?? 'jalali') === 'gregorian' ? 'gregorian' : 'jalali';
        $persianDigits = ($user['number_digits'] ?? 'persian') !== 'latin';

        $repo = new PersonalExpenseRepository();

        $search = trim((string) ($_GET['q'] ?? ''));
        $category = trim((string) ($_GET['category'] ?? ''));
        $fromInput = trim((string) ($_GET['from'] ?? ''));
        $toInput = trim((string) ($_GET['to'] ?? ''));

        $fromDate = $fromInput !== '' ? Jalali::parseToGregorian($fromInput, '') : '';
        $toDate = $toInput !== '' ? Jalali::parseToGregorian($toInput, '') : '';

        $items = $repo->listForUser($userId, $fromDate ?: null, $toDate ?: null, $search ?: null, $category ?: null);

        $groupedByDay = [];
        $filteredTotal = 0;
        foreach ($items as $item) {
            $d = (string) $item['expense_date'];
            if (!isset($groupedByDay[$d])) {
                $groupedByDay[$d] = [
                    'date' => $d,
                    'display_date' => Jalali::format($d, $calendar, true, $persianDigits),
                    'total' => 0,
                    'items' => [],
                ];
            }
            $groupedByDay[$d]['total'] += (int) $item['amount'];
            $groupedByDay[$d]['items'][] = $item;
            $filteredTotal += (int) $item['amount'];
        }

        $today = date('Y-m-d');
        [$monthStart, $monthEnd, $monthLabel] = Jalali::currentMonthRange($calendar, $today, $persianDigits);
        $todayTotal = $repo->sumRange($userId, $today, $today);
        $monthTotal = $repo->sumRange($userId, $monthStart, $monthEnd);
        $categoryTotals = $repo->categoryBreakdown($userId, $fromDate ?: $monthStart, $toDate ?: $monthEnd);

        // Quick shared groups overview for banner/shortcut
        $companyRepo = new CompanyRepository();
        $expenseRepo = new ExpenseRepository();
        $depositRepo = new DepositRepository();
        $groups = $companyRepo->forUser($userId, $isSuperAdmin);
        $netAcrossGroups = 0;
        $topGroups = [];
        foreach ($groups as $g) {
            $gid = (int) $g['id'];
            $members = $companyRepo->members($gid);
            $expenses = $expenseRepo->listByCompany($gid);
            $deposits = $depositRepo->listByCompany($gid);
            $calc = SettlementCalculator::calculate($members, $expenses, $deposits);
            $myBal = 0;
            foreach ($calc['members'] as $m) {
                if ((int) $m['user_id'] === $userId) {
                    $myBal = (int) $m['net_balance'];
                    break;
                }
            }
            $netAcrossGroups += $myBal;
            if (count($topGroups) < 3) {
                $topGroups[] = [
                    'id' => $gid,
                    'name' => (string) $g['name'],
                    'tags' => (array) ($g['tags'] ?? []),
                    'group_type' => (string) ($g['group_type'] ?? 'گروه'),
                    'currency' => (string) ($g['currency'] ?? $currency),
                    'my_balance' => $myBal,
                ];
            }
        }

        Response::view('personal/index', [
            'title' => 'حساب شخصی و خرج‌های من',
            'user' => $user,
            'currency' => $currency,
            'calendar' => $calendar,
            'persianDigits' => $persianDigits,
            'categories' => self::CATEGORIES,
            'groupedByDay' => $groupedByDay,
            'todayTotal' => $todayTotal,
            'monthTotal' => $monthTotal,
            'filteredTotal' => $filteredTotal,
            'monthLabel' => $monthLabel,
            'categoryTotals' => $categoryTotals,
            'todayDisplay' => Jalali::format($today, $calendar, true, $persianDigits),
            'todayInput' => $calendar === 'gregorian' ? $today : Jalali::formatInputJalali($today),
            'groupCount' => count($groups),
            'netAcrossGroups' => $netAcrossGroups,
            'topGroups' => $topGroups,
            'filters' => [
                'q' => $search,
                'category' => $category,
                'from' => $fromInput,
                'to' => $toInput,
            ],
        ]);
    }

    public function store(): void
    {
        $user = AuthController::requireUser();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/');
        }

        $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 200);
        $category = mb_substr(trim((string) ($_POST['category'] ?? 'روزمره')) ?: 'روزمره', 0, 80);
        $amount = Jalali::parseAmount((string) ($_POST['amount'] ?? '0'));
        $expenseDate = Jalali::parseToGregorian((string) ($_POST['expense_date'] ?? ''), date('Y-m-d'));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if ($title === '' || $amount <= 0) {
            Response::flash('error', 'عنوان خرید و مبلغ معتبر را وارد کنید.');
            Response::redirect('/');
        }

        (new PersonalExpenseRepository())->create((int) $user['id'], $title, $category, $amount, $expenseDate, $notes);
        Response::flash('success', "خرید «{$title}» ثبت شد.");
        Response::redirect('/');
    }

    public function delete(int $id): void
    {
        $user = AuthController::requireUser();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            Response::flash('error', 'توکن امنیتی نامعتبر است.');
            Response::redirect('/');
        }

        (new PersonalExpenseRepository())->delete($id, (int) $user['id']);
        Response::flash('success', 'هزینه روزمره حذف شد.');
        Response::redirect('/');
    }
}
