<?php
declare(strict_types=1);

namespace Queue\Domain;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** M20: range validation and Tehran-local days converted to exclusive UTC end. */
final class SubscriptionPeriod
{
    public static function fromInput(array $input): array
    {
        $from=$input['sub_from']??'';$to=$input['sub_to']??'';
        if(!is_string($from)||!is_string($to)||
           ($from!==''&&!\validDate($from))||($to!==''&&!\validDate($to))||
           ($from!==''&&$to!==''&&$from>$to))
            \abort(422,'بازه تاریخ اشتراک نامعتبر است.');
        $tz=new DateTimeZone('Asia/Tehran');$utc=new DateTimeZone('UTC');
        return ['sub_from'=>$from,'sub_to'=>$to,
            'start'=>$from===''?null:(new DateTimeImmutable($from.' 00:00:00',$tz))->setTimezone($utc)->format('Y-m-d H:i:s'),
            'end'=>$to===''?null:(new DateTimeImmutable($to.' 00:00:00',$tz))->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s')];
    }

    /** Column identifiers must be explicitly allowlisted; values are bound. */
    public static function where(string $column,array $period): array
    {
        if(!in_array($column,['p.created_at','p.paid_at','r.recorded_at'],true))
            throw new InvalidArgumentException('Invalid period column');
        $sql='';$params=[];
        if($period['start']!==null){$sql.=" AND $column>=?";$params[]=$period['start'];}
        if($period['end']!==null){$sql.=" AND $column<?";$params[]=$period['end'];}
        return [$sql,$params];
    }
}
