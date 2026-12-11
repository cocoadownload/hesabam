<?php

declare(strict_types=1);

use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

$cur = $currency ?? 'تومان';
$cal = $calendar ?? 'jalali';
$pDigits = $persianDigits ?? true;
$datePlaceholder = $cal === 'gregorian' ? '2026-12-01' : '1405/09/01';
$dateLabel = $cal === 'gregorian' ? 'میلادی یا شمسی' : 'شمسی یا میلادی';
?>
<section class="page-head">
    <div>
        <h1>سلام، <?= Security::e($user['name']) ?></h1>
        <p class="muted">امروز <?= Security::e($todayDisplay) ?> — حساب شخصی و مدیریت هزینه‌های روزمره شما</p>
    </div>
    <div class="row-actions">
        <a href="<?= Security::e(Response::url('/groups')) ?>" class="btn btn-outline">
            گروه‌ها و دُنگی (<?= Jalali::formatDigits((int) $groupCount, $pDigits) ?>)
        </a>
        <a href="<?= Security::e(Response::url('/settings')) ?>" class="btn btn-ghost">⚙️ تنظیمات (<?= Security::e($cur) ?>)</a>
    </div>
</section>

<section class="grid-3 stats-row">
    <div class="card stat-card accent-teal">
        <span class="stat-label">خرج امروز</span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $todayTotal, $cur, $pDigits)) ?></strong>
    </div>
    <div class="card stat-card accent-indigo">
        <span class="stat-label">جمع <?= Security::e($monthLabel) ?></span>
        <strong class="stat-value"><?= Security::e(Jalali::formatMoney((int) $monthTotal, $cur, $pDigits)) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">وضعیت در گروه‌ها و دُنگی</span>
        <?php if ((int) $groupCount === 0): ?>
            <strong class="stat-value muted">هنوز گروهی ندارید</strong>
            <a href="<?= Security::e(Response::url('/groups')) ?>" class="stat-link">+ ساخت گروه جدید ←</a>
        <?php else: ?>
            <?php
            $net = (int) $netAcrossGroups;
            $netText = $net > 0
                ? 'طلبکار: ' . Jalali::formatMoney($net, $cur, $pDigits)
                : ($net < 0 ? 'بدهکار: ' . Jalali::formatMoney(abs($net), $cur, $pDigits) : 'تسویه کامل');
            ?>
            <strong class="stat-value"><?= Security::e($netText) ?></strong>
            <a href="<?= Security::e(Response::url('/groups')) ?>" class="stat-link">مدیریت <?= Jalali::formatDigits((int) $groupCount, $pDigits) ?> حساب مشترک ←</a>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($topGroups)): ?>
<section class="quick-groups-bar card mt-sm">
    <div class="quick-groups-list">
        <span class="muted small">حساب‌های مشترک فعال:</span>
        <?php foreach ($topGroups as $tg):
            $bal = (int) $tg['my_balance'];
            $bCls = $bal > 0 ? 'badge-success' : ($bal < 0 ? 'badge-danger' : 'badge-neutral');
            $tTags = !empty($tg['tags']) ? $tg['tags'] : (($tg['group_type'] ?? '') !== '' ? [$tg['group_type']] : []);
        ?>
            <a href="<?= Security::e(Response::url("/companies/{$tg['id']}")) ?>" class="group-chip">
                <?php if ($tTags !== []): ?>
                    <span class="pill"><?= Security::e($tTags[0]) ?></span>
                <?php endif; ?>
                <strong><?= Security::e($tg['name']) ?></strong>
                <span class="badge <?= $bCls ?>">
                    <?= $bal === 0 ? 'تسویه' : Security::e(Jalali::formatMoney(abs($bal), $tg['currency'], $pDigits)) ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
    <a href="<?= Security::e(Response::url('/groups')) ?>" class="btn btn-sm btn-ghost">همه گروه‌ها ←</a>
</section>
<?php endif; ?>

<div class="grid-2 mt-sm">
    <div class="card">
        <h2>ثبت خرید / خرج جدید</h2>
        <form method="post" action="<?= Security::e(Response::url('/personal')) ?>" class="stack-sm mt-sm">
            <?= Security::csrfField() ?>
            <div class="field">
                <label for="p_title">چه چیزی خریدم؟</label>
                <input type="text" name="title" id="p_title" required placeholder="مثلاً: نان و لبنیات، بنزین، قهوه...">
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="p_amount">مبلغ (<?= Security::e($cur) ?>)</label>
                    <input type="text" name="amount" id="p_amount" inputmode="numeric" dir="ltr" required placeholder="150000">
                </div>
                <div class="field">
                    <label for="p_cat">دسته‌بندی</label>
                    <select name="category" id="p_cat">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= Security::e($cat) ?>"><?= Security::e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="p_date">تاریخ (<?= Security::e($dateLabel) ?>)</label>
                    <input type="text" name="expense_date" id="p_date" dir="ltr" value="<?= Security::e($todayInput) ?>" required>
                </div>
                <div class="field">
                    <label for="p_notes">یادداشت (اختیاری)</label>
                    <input type="text" name="notes" id="p_notes">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">ثبت خرج روزمره</button>
        </form>
    </div>

    <div class="stack-md">
        <div class="card">
            <div class="section-head">
                <h2>فیلتر و جستجو</h2>
                <span class="pill">جمع فیلتر: <?= Security::e(Jalali::formatMoney((int) $filteredTotal, $cur, $pDigits)) ?></span>
            </div>
            <form method="get" action="<?= Security::e(Response::url('/')) ?>" class="grid-2 mt-sm">
                <div class="field">
                    <label for="f_q">جستجو در خریدها</label>
                    <input type="text" name="q" id="f_q" value="<?= Security::e($filters['q']) ?>" placeholder="نام کالا یا توضیح...">
                </div>
                <div class="field">
                    <label for="f_cat">دسته‌بندی</label>
                    <select name="category" id="f_cat">
                        <option value="">همه</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= Security::e($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= Security::e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="f_from">از تاریخ</label>
                    <input type="text" name="from" id="f_from" dir="ltr" value="<?= Security::e($filters['from']) ?>" placeholder="<?= Security::e($datePlaceholder) ?>">
                </div>
                <div class="field">
                    <label for="f_to">تا تاریخ</label>
                    <input type="text" name="to" id="f_to" dir="ltr" value="<?= Security::e($filters['to']) ?>" placeholder="<?= Security::e($datePlaceholder) ?>">
                </div>
                <div class="row-actions span-2">
                    <button type="submit" class="btn btn-outline btn-sm">اعمال فیلتر</button>
                    <a href="<?= Security::e(Response::url('/')) ?>" class="btn btn-ghost btn-sm">پاک کردن</a>
                </div>
            </form>
        </div>

        <?php if ($categoryTotals !== []): ?>
        <div class="card">
            <h3>خلاصه بر اساس دسته‌بندی</h3>
            <div class="cat-list mt-sm">
                <?php foreach ($categoryTotals as $ct): ?>
                    <div class="cat-row">
                        <span><?= Security::e($ct['category']) ?> <small class="muted">(<?= Jalali::formatDigits((int) $ct['item_count'], $pDigits) ?>)</small></span>
                        <strong><?= Security::e(Jalali::formatMoney((int) $ct['total'], $cur, $pDigits)) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<section class="section-block">
    <h2>گزارش روز به روز خریدها</h2>
    <?php if ($groupedByDay === []): ?>
        <div class="card empty-state"><p>هنوز خرید شخصی ثبت نکرده‌اید.</p></div>
    <?php else: ?>
        <div class="stack-md">
            <?php foreach ($groupedByDay as $day): ?>
                <div class="card day-card">
                    <div class="day-head">
                        <strong><?= Security::e($day['display_date']) ?></strong>
                        <span class="badge badge-neutral">جمع روز: <?= Security::e(Jalali::formatMoney((int) $day['total'], $cur, $pDigits)) ?></span>
                    </div>
                    <div class="table-card mt-sm">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>چه چیزی خریدم</th>
                                    <th>دسته</th>
                                    <th>یادداشت</th>
                                    <th>مبلغ</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($day['items'] as $item): ?>
                                    <tr>
                                        <td><strong><?= Security::e($item['title']) ?></strong></td>
                                        <td><span class="pill"><?= Security::e($item['category']) ?></span></td>
                                        <td class="muted"><?= Security::e($item['notes']) ?></td>
                                        <td class="num"><?= Security::e(Jalali::formatMoney((int) $item['amount'], $cur, $pDigits)) ?></td>
                                        <td>
                                            <form method="post" action="<?= Security::e(Response::url("/personal/{$item['id']}/delete")) ?>" onsubmit="return confirm('حذف شود؟');">
                                                <?= Security::csrfField() ?>
                                                <button type="submit" class="btn btn-xs btn-danger-ghost">حذف</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
