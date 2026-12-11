<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Domain\SettlementCalculator;
use Hesabam\Repositories\CompanyRepository;
use Hesabam\Repositories\DepositRepository;
use Hesabam\Repositories\ExpenseRepository;
use Hesabam\Repositories\UserRepository;
use Hesabam\Support\Jalali;
use Hesabam\Support\Response;

final class DashboardController
{
    public const GROUP_TYPE_PRESETS = [
        'دُنگی',
        'شرکت',
        'سفر',
        'خانه',
        'پروژه',
        'دورهمی',
    ];

    public function index(): void
    {
        $user = AuthController::requireUser();
        $userId = (int) $user['id'];
        $isSuperAdmin = ((int) $user['is_super_admin']) === 1;
        $defaultCurrency = (string) ($user['default_currency'] ?? 'تومان');
        $defaultCalendar = ($user['default_calendar'] ?? 'jalali') === 'gregorian' ? 'gregorian' : 'jalali';
        $persianDigits = ($user['number_digits'] ?? 'persian') !== 'latin';

        $activeTag = trim((string) ($_GET['tag'] ?? ''));

        $companyRepo = new CompanyRepository();
        $expenseRepo = new ExpenseRepository();
        $depositRepo = new DepositRepository();
        $userRepo = new UserRepository();

        $allTags = $companyRepo->allTagsForUser($userId, $isSuperAdmin);
        $companies = $companyRepo->forUser($userId, $isSuperAdmin, $activeTag !== '' ? $activeTag : null);
        $companyCards = [];

        foreach ($companies as $company) {
            $cid = (int) $company['id'];
            $members = $companyRepo->members($cid);
            $expenses = $expenseRepo->listByCompany($cid);
            $deposits = $depositRepo->listByCompany($cid);
            $calc = SettlementCalculator::calculate($members, $expenses, $deposits);

            $myBalance = 0;
            $myPaid = 0;
            $myShare = 0;
            foreach ($calc['members'] as $m) {
                if ((int) $m['user_id'] === $userId) {
                    $myBalance = (int) $m['net_balance'];
                    $myPaid = (int) $m['total_paid'];
                    $myShare = (int) $m['expense_share'];
                    break;
                }
            }

            $companyCards[] = [
                'company' => $company,
                'summary' => $calc['summary'],
                'my_balance' => $myBalance,
                'my_paid' => $myPaid,
                'my_share' => $myShare,
                'transfers_count' => count($calc['transfers']),
            ];
        }

        $otherUsers = array_values(array_filter(
            $userRepo->all(),
            static fn(array $u): bool => (int) $u['id'] !== $userId
        ));

        Response::view('dashboard', [
            'title' => 'گروه‌ها و حساب‌های مشترک',
            'user' => $user,
            'companyCards' => $companyCards,
            'otherUsers' => $otherUsers,
            'groupTypePresets' => self::GROUP_TYPE_PRESETS,
            'allTags' => $allTags,
            'activeTag' => $activeTag,
            'defaultCurrency' => $defaultCurrency,
            'defaultCalendar' => $defaultCalendar,
            'persianDigits' => $persianDigits,
            'todayJalali' => Jalali::format(date('Y-m-d'), $defaultCalendar, true, $persianDigits),
        ]);
    }
}
