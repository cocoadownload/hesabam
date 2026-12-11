<?php

declare(strict_types=1);

use Hesabam\Support\Response;
use Hesabam\Support\Security;

$cid = (int) $company['id'];
$cur = (string) ($company['currency'] ?? 'تومان');
$defaultDate = ($company['calendar'] ?? 'jalali') === 'gregorian' ? $todayGregorian : $todayJalali;
?>
<section class="page-head">
    <div>
        <div class="breadcrumb"><a href="<?= Security::e(Response::url("/companies/{$cid}")) ?>"><?= Security::e($company['name']) ?></a> / ثبت خرید</div>
        <h1>ثبت خرید / هزینه مشترک</h1>
    </div>
</section>

<div class="card form-card">
    <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/expenses")) ?>" id="expenseForm" class="stack-md">
        <?= Security::csrfField() ?>

        <div class="grid-2">
            <div class="field">
                <label for="title">عنوان خرید / هزینه</label>
                <input type="text" name="title" id="title" required placeholder="مثلاً: خرید تجهیزات دفتر یا ناهار تیم">
            </div>
            <div class="field">
                <label for="category">دسته‌بندی</label>
                <input type="text" name="category" id="category" value="عمومی" list="catSuggestions">
                <datalist id="catSuggestions">
                    <option value="عمومی">
                    <option value="خرید کالا">
                    <option value="خوراک">
                    <option value="اجاره و قبض">
                    <option value="حمل‌ونقل">
                    <option value="خدمات">
                </datalist>
            </div>
            <div class="field">
                <label for="total_amount">مبلغ کل (<?= Security::e($cur) ?>)</label>
                <input type="text" name="total_amount" id="total_amount" inputmode="numeric" dir="ltr" required placeholder="500000">
            </div>
            <div class="field">
                <label for="expense_date">تاریخ (شمسی یا میلادی)</label>
                <input type="text" name="expense_date" id="expense_date" dir="ltr" value="<?= Security::e($defaultDate) ?>" required>
            </div>
        </div>

        <fieldset class="fieldset">
            <legend>نحوه پرداخت این خرید</legend>
            <div class="radio-tabs">
                <label class="radio-pill">
                    <input type="radio" name="payment_mode" value="single_user" checked>
                    <span>یک شخص پرداخت کرده</span>
                </label>
                <label class="radio-pill">
                    <input type="radio" name="payment_mode" value="shared_fund">
                    <span>از حساب مشترک پرداخت شده</span>
                </label>
                <label class="radio-pill">
                    <input type="radio" name="payment_mode" value="multi">
                    <span>پرداخت ترکیبی (چند نفر / حساب مشترک)</span>
                </label>
            </div>

            <div id="modeSingleUser" class="mt-sm">
                <div class="field">
                    <label for="single_payer_id">چه کسی پرداخت کرده؟</label>
                    <select name="single_payer_id" id="single_payer_id">
                        <?php foreach ($members as $m): ?>
                            <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === (int) $user['id'] ? 'selected' : '' ?>>
                                <?= Security::e($m['name']) ?> (<?= Security::e($m['username']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div id="modeSharedFund" class="mt-sm hidden">
                <p class="muted">کل مبلغ از موجودی <strong>حساب مشترک</strong> کسر می‌شود و سهم بین افراد انتخاب‌شده تقسیم می‌گردد.</p>
            </div>

            <div id="modeMulti" class="mt-sm hidden">
                <p class="muted">مبلغی که هر فرد یا حساب مشترک پرداخت کرده را وارد کنید (جمع باید برابر مبلغ کل باشد):</p>
                <div class="multi-sum-bar">
                    <span>مبلغ باقی‌مانده برای تکمیل:</span>
                    <strong id="multiRemaining">0</strong>
                </div>
                <div class="grid-2 mt-sm">
                    <div class="field">
                        <label for="multi_shared_fund">پرداخت از حساب مشترک</label>
                        <input type="text" name="multi_shared_fund" id="multi_shared_fund" class="multi-pay-input" inputmode="numeric" dir="ltr" value="0">
                    </div>
                    <?php foreach ($members as $m): ?>
                        <div class="field">
                            <label for="multi_user_<?= (int) $m['id'] ?>">پرداخت توسط <?= Security::e($m['name']) ?></label>
                            <input type="text" name="multi_user[<?= (int) $m['id'] ?>]" id="multi_user_<?= (int) $m['id'] ?>" class="multi-pay-input" inputmode="numeric" dir="ltr" value="0">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend>این خرید بین چه کسانی تقسیم شود؟ (تقسیم مساوی)</legend>
            <div class="checkbox-grid">
                <?php foreach ($members as $m): ?>
                    <label class="check-pill">
                        <input type="checkbox" name="participants[]" value="<?= (int) $m['id'] ?>" checked>
                        <span><?= Security::e($m['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="field">
            <label for="notes">توضیحات / جزئیات خرید (اختیاری)</label>
            <textarea name="notes" id="notes" rows="2"></textarea>
        </div>

        <div class="row-actions">
            <button type="submit" class="btn btn-primary">ثبت هزینه مشترک</button>
            <a href="<?= Security::e(Response::url("/companies/{$cid}")) ?>" class="btn btn-ghost">انصراف</a>
        </div>
    </form>
</div>
