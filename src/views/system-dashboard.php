<?php declare(strict_types=1); ?>
<div class="system-dashboard" id="system-dashboard-workspace">
    <aside class="panel dashboard-sidebar">
        <h2>مدیریت سامانه</h2>
        <a href="<?=esc(route('admin'))?>">شرکت‌ها و مدیران</a>
        <a href="<?=esc(route('users'))?>">مدیریت کاربران</a>
        <a href="<?=esc(route('reports'))?>">گزارش کل سامانه</a>
        <a href="<?=esc(route('account'))?>">تغییر رمز عبور</a>
    </aside>
    <section class="dashboard-content">
        <h1>سلام، <?=esc($u['first_name'])?></h1>
        <p>نمای کلی سامانه نوبتینو</p>
        <div class="system-dashboard-toolbar">
            <button class="btn" type="button" data-system-metrics-refresh>به‌روزرسانی آمار</button>
            <span data-system-metrics-status role="status" aria-live="polite"></span>
        </div>
        <div class="dashboard-metrics" data-ajax-region="system-dashboard-metrics" tabindex="-1">
            <?php foreach (['organizations'=>'مجموعه‌های فعال','users'=>'کاربران فعال','appointments'=>'نوبت‌های تأییدشده امروز','nominal'=>'ارزش اسمی نوبت‌های امروز (ریال)'] as $key=>$label): ?>
                <article class="panel"><small><?=esc($label)?></small><strong><?=esc($metrics[$key])?></strong></article>
            <?php endforeach; ?>
        </div>
        <div class="panel"><h2>مدیریت مجموعه‌ها</h2>
            <?php if (!$organizations): ?><p>هنوز مجموعه‌ای تعریف نشده است.</p><a class="btn" href="<?=esc(route('admin'))?>">ایجاد مجموعه</a><?php endif; ?>
            <div class="chips"><?php foreach ($organizations as $o): ?><a class="chip" href="<?=esc(route('manage',['org'=>$o['id']]))?>"><?=esc($o['name'])?></a><?php endforeach; ?></div>
        </div>
    </section>
</div>
