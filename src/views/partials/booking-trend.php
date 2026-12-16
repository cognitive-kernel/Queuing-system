<?php
declare(strict_types=1);

$totalBookings = (int)$r['summary']['total'];
$peakBookings = max([1, ...array_map('intval', array_column($r['daily'], 'total'))]);
?>
<section class="panel booking-trend" aria-labelledby="trend-title">
    <h2 id="trend-title">روند روزانه رزروها</h2>
    <?php if (!$totalBookings): ?>
        <p>در این بازه رزروی ثبت نشده است.</p>
    <?php else: ?>
        <p class="booking-rates">
            <?php foreach (['confirmed'=>'تأییدشده', 'cancelled'=>'لغوشده'] as $status=>$label): ?>
                <span><?=esc($label)?> از کل رزروها
                    <strong><?=number_format((int)$r['summary'][$status] * 100 / $totalBookings, 1)?>٪</strong>
                </span>
            <?php endforeach; ?>
        </p>
        <div class="table-wrap">
            <table>
                <caption>روزهای دارای رزرو، به تفکیک تاریخ نوبت</caption>
                <thead><tr>
                    <th scope="col">تاریخ</th><th scope="col">کل رزرو</th>
                    <th scope="col">تأییدشده</th><th scope="col">لغوشده</th>
                    <th scope="col">حجم رزرو نسبت به بیشترین تعداد روزانه (<?=number_format($peakBookings)?>)</th>
                </tr></thead>
                <tbody>
                <?php foreach ($r['daily'] as $day):
                    $count = (int)$day['total'];
                    $confirmed = (int)$day['confirmed'];
                ?>
                    <tr>
                        <th scope="row" data-jdate="<?=esc($day['slot_date'])?>"><?=esc($day['slot_date'])?></th>
                        <td><?=number_format($count)?></td>
                        <td><?=number_format($confirmed)?></td>
                        <td><?=number_format($count - $confirmed)?></td>
                        <td><meter min="0" max="<?=$peakBookings?>" value="<?=$count?>" aria-label="تعداد رزرو روز <?=esc($day['slot_date'])?>"><?=$count?></meter></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
