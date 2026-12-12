<?php
declare(strict_types=1);
namespace Queue\Domain;

final class SubscriptionTerm
{
    public static function end(string $start,int $months): string
    {
        if(!in_array($months,[1,3,6,12],true))throw new \InvalidArgumentException('Invalid subscription term');
        if(!class_exists(\IntlCalendar::class))throw new \RuntimeException('PHP intl is required for subscription renewal');
        $zone=new \DateTimeZone('Asia/Tehran');
        $base=new \DateTimeImmutable($start.' 12:00:00',$zone);
        $calendar=\IntlCalendar::createInstance('Asia/Tehran','fa_IR@calendar=persian');
        if(!$calendar||$calendar->getType()!=='persian'||!$calendar->setTime($base->getTimestamp()*1000))throw new \RuntimeException('Persian calendar unavailable');
        $day=$calendar->get(\IntlCalendar::FIELD_DAY_OF_MONTH);
        if(!$calendar->set(\IntlCalendar::FIELD_DAY_OF_MONTH,1)||!$calendar->add(\IntlCalendar::FIELD_MONTH,$months))throw new \RuntimeException('Calendar calculation failed');
        $last=$calendar->getActualMaximum(\IntlCalendar::FIELD_DAY_OF_MONTH);
        if($day===false||$last===false||!$calendar->set(\IntlCalendar::FIELD_DAY_OF_MONTH,min($day,$last)))throw new \RuntimeException('Calendar calculation failed');
        $ms=$calendar->getTime();
        if($ms===false)throw new \RuntimeException('Calendar calculation failed');
        return (new \DateTimeImmutable('@'.(string)(int)($ms/1000)))->setTimezone($zone)->modify('-1 day')->format('Y-m-d');
    }
}
