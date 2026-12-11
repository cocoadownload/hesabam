<?php

declare(strict_types=1);

namespace Hesabam\Domain;

use InvalidArgumentException;

final class SettlementCalculator
{
    /**
     * Split an integer amount equally across participant user IDs without losing remainders.
     *
     * @param array<int, int> $participantIds
     * @return array<int, int> Map of user_id => share_amount
     */
    public static function splitEqually(int $totalAmount, array $participantIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $participantIds)));
        if ($ids === []) {
            throw new InvalidArgumentException('حداقل یک عضو باید در هزینه سهیم باشد.');
        }
        if ($totalAmount <= 0) {
            throw new InvalidArgumentException('مبلغ باید بزرگ‌تر از صفر باشد.');
        }

        $count = count($ids);
        $base = intdiv($totalAmount, $count);
        $remainder = $totalAmount % $count;

        $shares = [];
        foreach ($ids as $index => $userId) {
            $shares[$userId] = $base + ($index < $remainder ? 1 : 0);
        }
        return $shares;
    }

    /**
     * Calculate full company balances, shared fund state, and simplified debt settlement transfers.
     *
     * @param array<int, array{id:int, name:string, username:string, role?:string}> $members
     * @param array<int, array{
     *     id:int,
     *     total_amount:int,
     *     payments:array<int, array{payer_type:string, user_id:?int, amount:int}>,
     *     shares:array<int, array{user_id:int, share_amount:int}>
     * }> $expenses
     * @param array<int, array{
     *     id:int,
     *     from_user_id:int,
     *     target_type:string,
     *     to_user_id:?int,
     *     amount:int
     * }> $deposits
     *
     * @return array{
     *     summary: array{
     *         total_expenses: int,
     *         paid_out_of_pocket: int,
     *         paid_from_shared_fund: int,
     *         total_deposits_to_fund: int,
     *         total_direct_transfers: int,
     *         shared_fund_balance: int
     *     },
     *     members: array<int, array{
     *         user_id: int,
     *         name: string,
     *         username: string,
     *         role: string,
     *         expense_paid: int,
     *         deposit_to_fund: int,
     *         deposit_to_person: int,
     *         received_from_person: int,
     *         total_paid: int,
     *         expense_share: int,
     *         net_balance: int
     *     }>,
     *     transfers: array<int, array{
     *         from_type: string,
     *         from_user_id: ?int,
     *         from_name: string,
     *         to_type: string,
     *         to_user_id: ?int,
     *         to_name: string,
     *         amount: int
     *     }>
     * }
     */
    public static function calculate(array $members, array $expenses, array $deposits): array
    {
        $ledger = [];
        foreach ($members as $m) {
            $uid = (int) $m['id'];
            $ledger[$uid] = [
                'user_id' => $uid,
                'name' => (string) $m['name'],
                'username' => (string) $m['username'],
                'role' => (string) ($m['role'] ?? 'member'),
                'expense_paid' => 0,
                'deposit_to_fund' => 0,
                'deposit_to_person' => 0,
                'received_from_person' => 0,
                'total_paid' => 0,
                'expense_share' => 0,
                'net_balance' => 0,
            ];
        }

        $ensureUser = static function (int $uid) use (&$ledger): void {
            if (!isset($ledger[$uid])) {
                $ledger[$uid] = [
                    'user_id' => $uid,
                    'name' => "کاربر #{$uid}",
                    'username' => "user_{$uid}",
                    'role' => 'member',
                    'expense_paid' => 0,
                    'deposit_to_fund' => 0,
                    'deposit_to_person' => 0,
                    'received_from_person' => 0,
                    'total_paid' => 0,
                    'expense_share' => 0,
                    'net_balance' => 0,
                ];
            }
        };

        $totalExpenses = 0;
        $paidOutOfPocket = 0;
        $paidFromSharedFund = 0;

        foreach ($expenses as $expense) {
            $totalExpenses += (int) $expense['total_amount'];

            foreach ($expense['payments'] as $payment) {
                $amount = (int) $payment['amount'];
                if ($payment['payer_type'] === 'shared_fund') {
                    $paidFromSharedFund += $amount;
                } elseif ($payment['user_id'] !== null) {
                    $uid = (int) $payment['user_id'];
                    $ensureUser($uid);
                    $ledger[$uid]['expense_paid'] += $amount;
                    $paidOutOfPocket += $amount;
                }
            }

            foreach ($expense['shares'] as $share) {
                $uid = (int) $share['user_id'];
                $ensureUser($uid);
                $ledger[$uid]['expense_share'] += (int) $share['share_amount'];
            }
        }

        $totalDepositsToFund = 0;
        $totalDirectTransfers = 0;

        foreach ($deposits as $deposit) {
            $amount = (int) $deposit['amount'];
            $fromUid = (int) $deposit['from_user_id'];
            $ensureUser($fromUid);

            if ($deposit['target_type'] === 'shared_fund') {
                $ledger[$fromUid]['deposit_to_fund'] += $amount;
                $totalDepositsToFund += $amount;
            } elseif ($deposit['target_type'] === 'person' && $deposit['to_user_id'] !== null) {
                $toUid = (int) $deposit['to_user_id'];
                $ensureUser($toUid);
                $ledger[$fromUid]['deposit_to_person'] += $amount;
                $ledger[$toUid]['received_from_person'] += $amount;
                $totalDirectTransfers += $amount;
            }
        }

        $sharedFundBalance = $totalDepositsToFund - $paidFromSharedFund;

        $debtors = [];
        $creditors = [];

        foreach ($ledger as $uid => &$row) {
            $row['total_paid'] = $row['expense_paid'] + $row['deposit_to_fund'] + $row['deposit_to_person'];
            $row['net_balance'] = $row['total_paid'] - ($row['expense_share'] + $row['received_from_person']);

            if ($row['net_balance'] < 0) {
                $debtors[] = [
                    'type' => 'user',
                    'user_id' => $uid,
                    'name' => $row['name'],
                    'amount' => abs($row['net_balance']),
                ];
            } elseif ($row['net_balance'] > 0) {
                $creditors[] = [
                    'type' => 'user',
                    'user_id' => $uid,
                    'name' => $row['name'],
                    'amount' => $row['net_balance'],
                ];
            }
        }
        unset($row);

        // Include the Shared Fund treasury if it holds unspent cash (>0) or has an overdraft (<0)
        if ($sharedFundBalance > 0) {
            $debtors[] = [
                'type' => 'shared_fund',
                'user_id' => null,
                'name' => 'حساب مشترک',
                'amount' => $sharedFundBalance,
            ];
        } elseif ($sharedFundBalance < 0) {
            $creditors[] = [
                'type' => 'shared_fund',
                'user_id' => null,
                'name' => 'حساب مشترک',
                'amount' => abs($sharedFundBalance),
            ];
        }

        // Greedy matching (largest debtor -> largest creditor) to minimize transfer count
        usort($debtors, static fn(array $a, array $b): int => $b['amount'] <=> $a['amount']);
        usort($creditors, static fn(array $a, array $b): int => $b['amount'] <=> $a['amount']);

        $transfers = [];
        $di = 0;
        $ci = 0;
        while ($di < count($debtors) && $ci < count($creditors)) {
            $pay = min($debtors[$di]['amount'], $creditors[$ci]['amount']);
            if ($pay > 0) {
                $transfers[] = [
                    'from_type' => $debtors[$di]['type'],
                    'from_user_id' => $debtors[$di]['user_id'],
                    'from_name' => $debtors[$di]['name'],
                    'to_type' => $creditors[$ci]['type'],
                    'to_user_id' => $creditors[$ci]['user_id'],
                    'to_name' => $creditors[$ci]['name'],
                    'amount' => $pay,
                ];
            }

            $debtors[$di]['amount'] -= $pay;
            $creditors[$ci]['amount'] -= $pay;

            if ($debtors[$di]['amount'] === 0) {
                ++$di;
            }
            if ($creditors[$ci]['amount'] === 0) {
                ++$ci;
            }
        }

        return [
            'summary' => [
                'total_expenses' => $totalExpenses,
                'paid_out_of_pocket' => $paidOutOfPocket,
                'paid_from_shared_fund' => $paidFromSharedFund,
                'total_deposits_to_fund' => $totalDepositsToFund,
                'total_direct_transfers' => $totalDirectTransfers,
                'shared_fund_balance' => $sharedFundBalance,
            ],
            'members' => array_values($ledger),
            'transfers' => $transfers,
        ];
    }
}
