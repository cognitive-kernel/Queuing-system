<?php
declare(strict_types=1);

namespace Queue\Domain;

final class NotificationTemplate
{
    public const DEFAULTS = [
        'absence'=>'{organization} - نوبت {reference} تاریخ {date} ساعت {time}؛ ارائه‌دهنده حضور ندارد. پیش از مراجعه با مجموعه هماهنگ کنید. نوبت لغو نشده است.',
        'restored'=>'{organization} - نوبت {reference} تاریخ {date} ساعت {time}؛ تداخل غیبت برطرف شد. نوبت شما برقرار است.',
        'reassigned'=>'{organization} - نوبت {reference} تاریخ {date} ساعت {time}؛ ارائه‌دهنده نوبت شما تغییر کرد.',
        'reminder'=>'{organization} - یادآوری نوبت {reference} در تاریخ {date} ساعت {time}.',
        'created'=>'{organization} - نوبت {reference} برای تاریخ {date} ساعت {time} ثبت شد.',
        'move'=>'{organization} - نوبت {reference} به تاریخ {date} ساعت {time} منتقل شد.',
        'cancel'=>'{organization} - نوبت {reference} لغو شد.',
    ];

    public static function valid(string $event,string $template): bool
    {
        if (!isset(self::DEFAULTS[$event]) || !mb_check_encoding($template,'UTF-8') || mb_strlen($template)>500) return false;
        if (!str_contains($template,'{reference}') || !str_contains($template,'{organization}')) return false;
        if ($event!=='cancel' && (!str_contains($template,'{date}') || !str_contains($template,'{time}'))) return false;
        $rest=str_replace(['{organization}','{reference}','{date}','{time}'],'',$template);
        return !preg_match('/[{}]|\p{Cc}/u',$rest);
    }

    public static function render(string $event,?string $template,array $values): string
    {
        $text=$template!==null && self::valid($event,$template) ? $template : self::DEFAULTS[$event];
        return strtr($text,$values);
    }
}
