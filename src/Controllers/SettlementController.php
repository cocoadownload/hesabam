<?php

declare(strict_types=1);

namespace Hesabam\Controllers;

use Hesabam\Domain\SettlementCalculator;
use Hesabam\Repositories\CompanyRepository;
use Hesabam\Repositories\DepositRepository;
use Hesabam\Repositories\ExpenseRepository;
use Hesabam\Support\Jalali;
use Hesabam\Support\Response;

final class SettlementController
{
    public function show(int $companyId): void
    {
        $ctx = CompanyController::requireCompany($companyId);
        $company = $ctx['company'];

        $members = (new CompanyRepository())->members($companyId);
        $expenses = (new ExpenseRepository())->listByCompany($companyId);
        $deposits = (new DepositRepository())->listByCompany($companyId);
        $settlement = SettlementCalculator::calculate($members, $expenses, $deposits);

        Response::view('companies/settlement', [
            'title' => 'تسویه و وضعیت بدهی‌ها - ' . $company['name'],
            'user' => $ctx['user'],
            'company' => $company,
            'settlement' => $settlement,
            'todayJalali' => Jalali::formatInputJalali(date('Y-m-d')),
        ]);
    }
}
