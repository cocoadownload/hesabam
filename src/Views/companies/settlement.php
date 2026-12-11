<?php

declare(strict_types=1);

use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

$cid = (int) $company['id'];
$cur = (string) ($company['currency'] ?? 'تومان');
$summary = $settlement['summary'];
$transfers = $settlement['transfers'];
?>
<section class="page-head">
    <div>
        <div class="breadcrumb"><a href="<?= Security::e(Response::url("/companies/{$cid}")) ?>"><?= Security::e($company['name']) ?></a> / تسویه حساب</div>
        <h1>گزارش نهایی تسویه و بدهی‌ها</h1>
        <p class="muted">محاسبه دقیق پرداختی‌ها، سهم هزینه‌ها، موجودی حساب مشترک و اینکه هر کس چقدر به چه کسی بدهکار است</p>
    </div>
    <div class="row-actions">
        <button type="button" class="btn btn-outline" onclick="window.print()">چاپ گزارش</button>
    </div>
</section>

<section class="grid-4 stats-row">
    <div class="card stat-card">
        <span class="stat-label">کل خریدها</span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $summary['total_expenses'], $cur)) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">پرداخت از جیب اعضا</span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $summary['paid_out_of_pocket'], $cur)) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">پرداخت از حساب مشترک</span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $summary['paid_from_shared_fund'], $cur)) ?></strong>
    </div>
    <div class="card stat-card accent-teal">
        <span class="stat-label">مانده حساب مشترک</span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $summary['shared_fund_balance'], $cur)) ?></strong>
    </div>
</section>

<section class="section-block">
    <h2>چه کسی به چه کسی بدهکار است؟</h2>
    <?php if ($transfers === []): ?>
        <div class="card empty-state accent-border-success">
            <strong>همه حساب‌ها کاملاً تسویه است و هیچ بدهی وجود ندارد.</strong>
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($transfers as $t): ?>
                <div class="card transfer-card">
                    <div class="transfer-main">
                        <span class="badge badge-danger"><?= Security::e($t['from_name']) ?></span>
                        <span class="transfer-arrow">باید بپردازد ←</span>
                        <span class="badge badge-success"><?= Security::e($t['to_name']) ?></span>
                    </div>
                    <div class="transfer-amount">
                        <strong><?= Security::e(Jalali::formatMoney((int) $t['amount'], $cur)) ?></strong>
                        <?php if ($t['from_type'] === 'user' && $t['to_type'] === 'user'): ?>
                            <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/deposits")) ?>">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="redirect_to" value="settlement">
                                <input type="hidden" name="from_user_id" value="<?= (int) $t['from_user_id'] ?>">
                                <input type="hidden" name="target_type" value="person">
                                <input type="hidden" name="to_user_id" value="<?= (int) $t['to_user_id'] ?>">
                                <input type="hidden" name="amount" value="<?= (int) $t['amount'] ?>">
                                <input type="hidden" name="deposit_date" value="<?= Security::e($todayJalali) ?>">
                                <input type="hidden" name="title" value="تسویه حساب نهایی">
                                <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('این تسویه به عنوان واریزی ثبت شود؟');">ثبت تسویه انجام شد</button>
                            </form>
                        <?php elseif ($t['from_type'] === 'user' && $t['to_type'] === 'shared_fund'): ?>
                            <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/deposits")) ?>">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="redirect_to" value="settlement">
                                <input type="hidden" name="from_user_id" value="<?= (int) $t['from_user_id'] ?>">
                                <input type="hidden" name="target_type" value="shared_fund">
                                <input type="hidden" name="amount" value="<?= (int) $t['amount'] ?>">
                                <input type="hidden" name="deposit_date" value="<?= Security::e($todayJalali) ?>">
                                <input type="hidden" name="title" value="جبران حساب مشترک">
                                <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('واریز به حساب مشترک ثبت شود؟');">ثبت واریز به حساب مشترک</button>
                            </form>
                        <?php else: ?>
                            <span class="muted small">قابل پرداخت از موجودی حساب مشترک</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section-block">
    <h2>جدول کامل تراز اعضا</h2>
    <div class="card table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>عضو</th>
                    <th>خرید مستقیم</th>
                    <th>واریز به حساب مشترک</th>
                    <th>واریز به افراد</th>
                    <th>دریافت از افراد</th>
                    <th>جمع کل پرداخت</th>
                    <th>سهم کل هزینه</th>
                    <th>مانده نهایی</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($settlement['members'] as $m):
                    $net = (int) $m['net_balance'];
                    $cls = $net > 0 ? 'badge-success' : ($net < 0 ? 'badge-danger' : 'badge-neutral');
                    $txt = $net > 0 ? 'طلبکار: ' . Jalali::formatMoney($net, $cur) : ($net < 0 ? 'بدهکار: ' . Jalali::formatMoney(abs($net), $cur) : 'تسویه');
                ?>
                    <tr>
                        <td><strong><?= Security::e($m['name']) ?></strong></td>
                        <td class="num"><?= Security::e(Jalali::formatMoney((int) $m['expense_paid'], $cur)) ?></td>
                        <td class="num"><?= Security::e(Jalali::formatMoney((int) $m['deposit_to_fund'], $cur)) ?></td>
                        <td class="num"><?= Security::e(Jalali::formatMoney((int) $m['deposit_to_person'], $cur)) ?></td>
                        <td class="num"><?= Security::e(Jalali::formatMoney((int) $m['received_from_person'], $cur)) ?></td>
                        <td class="num"><strong><?= Security::e(Jalali::formatMoney((int) $m['total_paid'], $cur)) ?></strong></td>
                        <td class="num"><?= Security::e(Jalali::formatMoney((int) $m['expense_share'], $cur)) ?></td>
                        <td><span class="badge <?= $cls ?>"><?= Security::e($txt) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
