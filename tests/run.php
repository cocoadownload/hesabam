<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

use Hesabam\Database\Migrator;
use Hesabam\Domain\SettlementCalculator;
use Hesabam\Repositories\CompanyRepository;
use Hesabam\Support\Jalali;
use Hesabam\Support\Security;

$failures = 0;

$assertEq = static function (mixed $expected, mixed $actual, string $label) use (&$failures): void {
    if ($expected !== $actual) {
        ++$failures;
        fwrite(STDERR, "FAIL: {$label}\n  Expected: " . var_export($expected, true) . "\n  Actual:   " . var_export($actual, true) . "\n");
    } else {
        echo "PASS: {$label}\n";
    }
};

// 1. Jalali conversion tests
$assertEq([1405, 1, 1], Jalali::toJalali(2026, 3, 21), 'Gregorian 2026-03-21 -> 1405/01/01');
$assertEq([2026, 3, 21], Jalali::toGregorian(1405, 1, 1), 'Jalali 1405/01/01 -> 2026-03-21');
$assertEq([1405, 9, 9], Jalali::toJalali(2026, 11, 30), 'Gregorian 2026-11-30 -> 1405/09/09');
$assertEq('2026-11-30', Jalali::parseToGregorian('۱۴۰۵/۰۹/۰۹'), 'Parse Persian Jalali date to Gregorian');
$assertEq(1500000, Jalali::parseAmount('۱٬۵۰۰٬۰۰۰ تومان'), 'Parse formatted Persian amount');

// 2. Equal split remainder safety
$shares = SettlementCalculator::splitEqually(100, [1, 2, 3]);
$assertEq(100, array_sum($shares), 'splitEqually preserves exact sum');
$assertEq([1 => 34, 2 => 33, 3 => 33], $shares, 'splitEqually distributes remainder deterministically');

// 3. Single payer + multi-payer + shared fund + deposits settlement test
$members = [
    ['id' => 1, 'name' => 'علی', 'username' => 'ali', 'role' => 'admin'],
    ['id' => 2, 'name' => 'رضا', 'username' => 'reza', 'role' => 'member'],
    ['id' => 3, 'name' => 'مریم', 'username' => 'maryam', 'role' => 'member'],
];

$expenses = [
    // Expense 1: 900,000 paid by Ali, split among all 3 (300,000 each)
    [
        'id' => 1,
        'total_amount' => 900000,
        'payments' => [['payer_type' => 'user', 'user_id' => 1, 'amount' => 900000]],
        'shares' => [
            ['user_id' => 1, 'share_amount' => 300000],
            ['user_id' => 2, 'share_amount' => 300000],
            ['user_id' => 3, 'share_amount' => 300000],
        ],
    ],
    // Expense 2: 600,000 multi-payer (Reza 200,000 + Shared Fund 400,000), split between Reza & Maryam (300,000 each)
    [
        'id' => 2,
        'total_amount' => 600000,
        'payments' => [
            ['payer_type' => 'user', 'user_id' => 2, 'amount' => 200000],
            ['payer_type' => 'shared_fund', 'user_id' => null, 'amount' => 400000],
        ],
        'shares' => [
            ['user_id' => 2, 'share_amount' => 300000],
            ['user_id' => 3, 'share_amount' => 300000],
        ],
    ],
];

$deposits = [
    // Maryam deposited 400,000 to Shared Fund (covers exact 400,000 spent from Shared Fund -> fund balance = 0)
    ['id' => 1, 'from_user_id' => 3, 'target_type' => 'shared_fund', 'to_user_id' => null, 'amount' => 400000],
    // Reza paid 100,000 directly to Ali
    ['id' => 2, 'from_user_id' => 2, 'target_type' => 'person', 'to_user_id' => 1, 'amount' => 100000],
];

$result = SettlementCalculator::calculate($members, $expenses, $deposits);
$assertEq(1500000, $result['summary']['total_expenses'], 'Total company expenses = 1,500,000');
$assertEq(0, $result['summary']['shared_fund_balance'], 'Shared fund balance = 0');

$byId = [];
foreach ($result['members'] as $row) {
    $byId[$row['user_id']] = $row;
}

// Ali: paid 900k - received 100k - share 300k = +500k
$assertEq(500000, $byId[1]['net_balance'], 'Ali net balance = +500,000');
// Reza: paid 200k + sent 100k - share 600k = -300k
$assertEq(-300000, $byId[2]['net_balance'], 'Reza net balance = -300,000');
// Maryam: deposit_to_fund 400k - share 600k = -200k
$assertEq(-200000, $byId[3]['net_balance'], 'Maryam net balance = -200,000');

// Transfers must settle all debts cleanly: Reza -> Ali 300k, Maryam -> Ali 200k
$assertEq(2, count($result['transfers']), 'Exact 2 settlement transfers');
$assertEq(300000, $result['transfers'][0]['amount'], 'First transfer = 300,000');
$assertEq(200000, $result['transfers'][1]['amount'], 'Second transfer = 200,000');

// 4. Positive shared fund balance test (unspent cash remaining in shared fund)
$deposits2 = [
    ['id' => 1, 'from_user_id' => 1, 'target_type' => 'shared_fund', 'to_user_id' => null, 'amount' => 1000000],
];
$expenses2 = [
    [
        'id' => 1,
        'total_amount' => 400000,
        'payments' => [['payer_type' => 'shared_fund', 'user_id' => null, 'amount' => 400000]],
        'shares' => [
            ['user_id' => 1, 'share_amount' => 200000],
            ['user_id' => 2, 'share_amount' => 200000],
        ],
    ],
];
$res2 = SettlementCalculator::calculate(array_slice($members, 0, 2), $expenses2, $deposits2);
$assertEq(600000, $res2['summary']['shared_fund_balance'], 'Remaining shared fund balance = 600,000');
$sumNet2 = array_sum(array_column($res2['members'], 'net_balance'));
$assertEq(600000, $sumNet2, 'Invariant: sum(member net balances) == shared_fund_balance');
$sumTransfers2 = array_sum(array_column($res2['transfers'], 'amount'));
$assertEq(800000, $sumTransfers2, 'Transfers settle creditor Ali (+800k) from Reza (-200k) + Fund (600k)');

// 5. Migration SQL splitting must preserve UTF-8 Persian bytes (including 0x85 in 'م')
foreach (['pgsql', 'mysql'] as $driver) {
    $sql = file_get_contents(dirname(__DIR__) . "/database/migrations/{$driver}/001_init.sql");
    $stmts = Migrator::splitStatements($sql ?: '');
    $allUtf8 = true;
    foreach ($stmts as $stmt) {
        if (!mb_check_encoding($stmt, 'UTF-8')) {
            $allUtf8 = false;
            break;
        }
    }
    $joined = implode("\n", $stmts);
    $assertEq(true, $allUtf8 && str_contains($joined, 'تومان') && str_contains($joined, 'عمومی') && str_contains($joined, 'group_type'), "Migrator::splitStatements preserves UTF-8 and group_type for {$driver}");

    $sql2 = file_get_contents(dirname(__DIR__) . "/database/migrations/{$driver}/002_must_change_password.sql");
    $stmts2 = Migrator::splitStatements($sql2 ?: '');
    $assertEq(1, count($stmts2), "Migration 002 has 1 valid statement for {$driver}");
    $assertEq(true, str_contains($stmts2[0] ?? '', 'must_change_password'), "Migration 002 adds must_change_password for {$driver}");

    $sql3 = file_get_contents(dirname(__DIR__) . "/database/migrations/{$driver}/003_tags_settings_invites.sql");
    $stmts3 = Migrator::splitStatements($sql3 ?: '');
    $joined3 = implode("\n", $stmts3);
    $assertEq(true, str_contains($joined3, 'system_settings') && str_contains($joined3, 'registration_invites') && str_contains($joined3, 'company_tags'), "Migration 003 has system_settings, registration_invites, company_tags for {$driver}");
}

// 6. Random 4-digit initial PIN generator & username validator
$pinsValid = true;
for ($i = 0; $i < 50; ++$i) {
    $pin = Security::generateFourDigitPin();
    if (preg_match('/^[1-9][0-9]{3}$/', $pin) !== 1) {
        $pinsValid = false;
        break;
    }
}
$assertEq(true, $pinsValid, 'Security::generateFourDigitPin() always returns 4 digits in 1000..9999');

$assertEq(true, Security::isValidUsername('ali_123'), 'Valid username ali_123');
$assertEq(true, Security::isValidUsername('sara.m-2'), 'Valid username sara.m-2');
$assertEq(false, Security::isValidUsername('ab'), 'Too short username rejected');
$assertEq(false, Security::isValidUsername('علی'), 'Non-ASCII username rejected');
$assertEq(false, Security::isValidUsername('bad user'), 'Space in username rejected');

// 7. Tag normalization & user calendar/currency/digits formatting
$normTags = CompanyRepository::normalizeTags(['سفر', 'دُنگی'], 'خانوادگی، سفر، کوهنوردی');
$assertEq(['سفر', 'دُنگی', 'خانوادگی', 'کوهنوردی'], $normTags, 'CompanyRepository::normalizeTags merges and deduplicates tags');
$assertEq('2026-12-11', Jalali::format('2026-12-11', 'gregorian', false, false), 'Gregorian Latin date formatting');
$assertEq('1,250 دلار', Jalali::formatMoney(1250, 'دلار', false), 'Custom currency with Latin digits');
$assertEq(250, Jalali::parseAmount('۲۵۰ دلار'), 'Parse custom currency amount');

// 8. Security & boundary hardening tests
$assertEq(0, Jalali::parseAmount('99999999999999999999'), 'parseAmount rejects integer overflow');
$assertEq(0, Jalali::parseAmount('-500'), 'parseAmount rejects negative numbers');

$rlKey = 'unit_test_rl_' . bin2hex(random_bytes(4));
Security::resetRateLimit($rlKey);
$assertEq(null, Security::rateLimitRetryAfter($rlKey, 3, 60), 'Rate limiter initially allows');
Security::hitRateLimit($rlKey, 60);
Security::hitRateLimit($rlKey, 60);
$assertEq(null, Security::rateLimitRetryAfter($rlKey, 3, 60), 'Rate limiter allows below threshold');
Security::hitRateLimit($rlKey, 60);
$retryAfter = Security::rateLimitRetryAfter($rlKey, 3, 60);
$assertEq(true, is_int($retryAfter) && $retryAfter > 0 && $retryAfter <= 60, 'Rate limiter blocks at threshold with positive Retry-After');
Security::resetRateLimit($rlKey);
$assertEq(null, Security::rateLimitRetryAfter($rlKey, 3, 60), 'Rate limiter resets cleanly');

$assertEq(true, \Hesabam\Support\Env::isStorageWritable(), 'Env::isStorageWritable() returns true in writable test env');

if ($failures > 0) {
    fwrite(STDERR, "\nTotal failures: {$failures}\n");
    exit(1);
}

echo "\nAll tests passed successfully!\n";
