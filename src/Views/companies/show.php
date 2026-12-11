<?php

declare(strict_types=1);

use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

$cid = (int) $company['id'];
$cur = (string) ($company['currency'] ?? 'تومان');
$cal = (string) ($company['calendar'] ?? 'jalali');
$tags = (array) ($company['tags'] ?? []);
$summary = $settlement['summary'];
$uid = (int) $user['id'];
?>
<section class="page-head">
    <div>
        <div class="breadcrumb"><a href="<?= Security::e(Response::url('/groups')) ?>">گروه‌ها و دُنگی</a> / <?= Security::e($company['name']) ?></div>
        <div class="title-with-type">
            <h1><?= Security::e($company['name']) ?></h1>
            <?php foreach ($tags as $tag): ?>
                <a href="<?= Security::e(Response::url('/groups?tag=' . urlencode((string) $tag))) ?>" class="pill pill-type"># <?= Security::e($tag) ?></a>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($company['description'])): ?>
            <p class="muted"><?= Security::e($company['description']) ?></p>
        <?php endif; ?>
    </div>
    <div class="row-actions">
        <a href="<?= Security::e(Response::url("/companies/{$cid}/expenses/create")) ?>" class="btn btn-primary">+ ثبت خرید مشترک</a>
        <a href="<?= Security::e(Response::url("/companies/{$cid}/deposits/create")) ?>" class="btn btn-outline">+ اعلام واریزی</a>
        <a href="<?= Security::e(Response::url("/companies/{$cid}/settlement")) ?>" class="btn btn-outline">محاسبه بدهی و تسویه</a>
        <?php if ($isAdmin): ?>
            <a href="<?= Security::e(Response::url("/companies/{$cid}/members")) ?>" class="btn btn-ghost">اعضا و تنظیمات</a>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($createdCredentials)): ?>
    <div class="card cred-card mb-md">
        <h3>مشخصات ورود اعضای جدید (فقط همین یک بار نمایش داده می‌شود)</h3>
        <p class="muted small">هر فرد می‌تواند با نام کاربری و رمز ۴ رقمی زیر وارد حساب خود شود، این گروه را ببیند و در اولین ورود رمز و نام کاربری دلخواهش را تنظیم کند:</p>
        <div class="table-card mt-sm">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>نام</th>
                        <th>نام کاربری</th>
                        <th>رمز اولیه ۴ رقمی</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($createdCredentials as $cred): ?>
                        <tr>
                            <td><strong><?= Security::e($cred['name']) ?></strong></td>
                            <td dir="ltr"><code><?= Security::e($cred['username']) ?></code></td>
                            <td dir="ltr"><span class="badge badge-warning pin-code"><?= Security::e($cred['pin']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<section class="grid-4 stats-row">
    <div class="card stat-card">
        <span class="stat-label">کل خریدها</span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $summary['total_expenses'], $cur)) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">واریز به حساب مشترک</span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $summary['total_deposits_to_fund'], $cur)) ?></strong>
    </div>
    <div class="card stat-card accent-teal">
        <span class="stat-label">موجودی حساب مشترک</span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $summary['shared_fund_balance'], $cur)) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">پرداخت از حساب مشترک</span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $summary['paid_from_shared_fund'], $cur)) ?></strong>
    </div>
</section>

<section class="section-block">
    <div class="section-head">
        <h2>وضعیت سریع اعضا</h2>
        <a href="<?= Security::e(Response::url("/companies/{$cid}/settlement")) ?>" class="btn btn-sm btn-ghost">گزارش کامل بدهکار/طلبکار ←</a>
    </div>
    <div class="card table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>عضو</th>
                    <th>پرداخت در خریدها</th>
                    <th>واریز به حساب مشترک</th>
                    <th>پرداخت/دریافت مستقیم</th>
                    <th>سهم کل هزینه‌ها</th>
                    <th>تراز نهایی</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($settlement['members'] as $m):
                    $net = (int) $m['net_balance'];
                    $cls = $net > 0 ? 'badge-success' : ($net < 0 ? 'badge-danger' : 'badge-neutral');
                    $txt = $net > 0 ? 'طلبکار ' . Jalali::formatMoney($net, $cur) : ($net < 0 ? 'بدهکار ' . Jalali::formatMoney(abs($net), $cur) : 'تسویه');
                ?>
                    <tr>
                        <td><strong><?= Security::e($m['name']) ?></strong></td>
                        <td class="num"><?= Security::e(Jalali::formatMoney((int) $m['expense_paid'], $cur)) ?></td>
                        <td class="num"><?= Security::e(Jalali::formatMoney((int) $m['deposit_to_fund'], $cur)) ?></td>
                        <td class="num">
                            +<?= Security::e(Jalali::formatMoney((int) $m['deposit_to_person'], $cur)) ?>
                            / -<?= Security::e(Jalali::formatMoney((int) $m['received_from_person'], $cur)) ?>
                        </td>
                        <td class="num"><?= Security::e(Jalali::formatMoney((int) $m['expense_share'], $cur)) ?></td>
                        <td><span class="badge <?= $cls ?>"><?= Security::e($txt) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="grid-2">
    <section class="section-block">
        <div class="section-head">
            <h2>خریدها و هزینه‌ها</h2>
            <a href="<?= Security::e(Response::url("/companies/{$cid}/expenses/create")) ?>" class="btn btn-sm btn-primary">+ خرید جدید</a>
        </div>
        <?php if ($expenses === []): ?>
            <div class="card empty-state"><p>هنوز هزینه‌ای ثبت نشده است.</p></div>
        <?php else: ?>
            <div class="stack-sm">
                <?php foreach ($expenses as $e): ?>
                    <div class="card item-card">
                        <div class="item-top">
                            <div>
                                <strong><?= Security::e($e['title']) ?></strong>
                                <div class="muted small">
                                    <?= Security::e(Jalali::format((string) $e['expense_date'], $cal)) ?>
                                    • <span class="pill"><?= Security::e($e['category']) ?></span>
                                </div>
                            </div>
                            <div class="item-amount">
                                <strong><?= Security::e(Jalali::formatMoney((int) $e['total_amount'], $cur)) ?></strong>
                            </div>
                        </div>
                        <div class="item-meta">
                            <span><strong>پرداخت‌کننده:</strong>
                                <?php
                                $payerLabels = [];
                                foreach ($e['payments'] as $p) {
                                    $payerLabels[] = $p['user_name'] . ' (' . Jalali::formatMoney((int) $p['amount'], $cur) . ')';
                                }
                                echo Security::e(implode(' + ', $payerLabels));
                                ?>
                            </span>
                            <span><strong>سهیم‌شدگان (<?= Jalali::toPersianDigits(count($e['shares'])) ?> نفر):</strong>
                                <?= Security::e(implode('، ', array_column($e['shares'], 'user_name'))) ?>
                            </span>
                            <?php if (!empty($e['notes'])): ?>
                                <span class="muted">یادداشت: <?= Security::e($e['notes']) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($isAdmin || (int) $e['created_by'] === $uid): ?>
                            <div class="item-actions">
                                <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/expenses/{$e['id']}/delete")) ?>" onsubmit="return confirm('این هزینه حذف شود؟');">
                                    <?= Security::csrfField() ?>
                                    <button type="submit" class="btn btn-xs btn-danger-ghost">حذف</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="section-block">
        <div class="section-head">
            <h2>واریزی‌ها</h2>
            <a href="<?= Security::e(Response::url("/companies/{$cid}/deposits/create")) ?>" class="btn btn-sm btn-outline">+ واریزی جدید</a>
        </div>
        <?php if ($deposits === []): ?>
            <div class="card empty-state"><p>هنوز واریزی ثبت نشده است.</p></div>
        <?php else: ?>
            <div class="stack-sm">
                <?php foreach ($deposits as $d): ?>
                    <div class="card item-card">
                        <div class="item-top">
                            <div>
                                <strong><?= Security::e($d['title']) ?></strong>
                                <div class="muted small">
                                    <?= Security::e(Jalali::format((string) $d['deposit_date'], $cal)) ?>
                                    • <?= Security::e($d['from_user_name']) ?>
                                    ← <?= $d['target_type'] === 'shared_fund' ? 'حساب مشترک' : Security::e($d['to_user_name']) ?>
                                </div>
                            </div>
                            <div class="item-amount">
                                <strong><?= Security::e(Jalali::formatMoney((int) $d['amount'], $cur)) ?></strong>
                            </div>
                        </div>
                        <?php if (!empty($d['notes'])): ?>
                            <div class="item-meta"><span class="muted">یادداشت: <?= Security::e($d['notes']) ?></span></div>
                        <?php endif; ?>
                        <?php if ($isAdmin || (int) $d['created_by'] === $uid || (int) $d['from_user_id'] === $uid): ?>
                            <div class="item-actions">
                                <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/deposits/{$d['id']}/delete")) ?>" onsubmit="return confirm('این واریزی حذف شود؟');">
                                    <?= Security::csrfField() ?>
                                    <button type="submit" class="btn btn-xs btn-danger-ghost">حذف</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
