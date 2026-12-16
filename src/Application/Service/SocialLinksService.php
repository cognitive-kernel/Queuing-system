<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Repository\SocialLinksRepository;

final class SocialLinksService
{
    public function __construct(private readonly SocialLinksRepository $repository) {}

    /** Keep the application's existing connection boundary out of controllers. */
    public static function connection(): \PDO
    {
        return \db();
    }

    /** @return array<string,array{0:string,1:array<int,string>}> */
    public function platforms(): array
    {
        return [
            'instagram'=>['اینستاگرام',['instagram.com','www.instagram.com']],
            'telegram'=>['تلگرام',['t.me','telegram.me']],
            'whatsapp'=>['واتساپ',['wa.me','api.whatsapp.com','chat.whatsapp.com']],
            'linkedin'=>['لینکدین',['linkedin.com','www.linkedin.com']],
            'youtube'=>['یوتیوب',['youtube.com','www.youtube.com','youtu.be']],
            'x'=>['ایکس',['x.com','www.x.com','twitter.com']],
            'facebook'=>['فیسبوک',['facebook.com','www.facebook.com']],
            'eitaa'=>['ایتا',['eitaa.com']],
            'bale'=>['بله',['ble.ir']],
            'rubika'=>['روبیکا',['rubika.ir']],
            'aparat'=>['آپارات',['aparat.com','www.aparat.com']],
            'website'=>['وب‌سایت',[]]
        ];
    }

    public function forOrganization(int $organizationId): array
    {
        return $this->repository->forOrganization($organizationId);
    }

    /** Reject malformed, untrusted or non-HTTPS URLs before any database mutation. */
    public function validate(array $input): array
    {
        $result=[];
        foreach ($this->platforms() as $key => [$label,$hosts]) {
            $raw=$input[$key]??'';
            if (!is_string($raw)) \abort(422,'آدرس نامعتبر است.');
            $url=trim($raw);
            if ($url==='') continue;
            $p=parse_url($url);
            if (strlen($url)>500 ||
                preg_match('/[\x00-\x20\x7f\\\\]/',$url) ||
                !filter_var($url,FILTER_VALIDATE_URL) ||
                !is_array($p) || ($p['scheme']??'')!=='https' ||
                empty($p['host']) || isset($p['user']) || isset($p['pass']) ||
                isset($p['port']) ||
                ($hosts && !in_array(strtolower($p['host']),$hosts,true))) {
                \abort(422,'آدرس معتبر HTTPS برای '.$label.' وارد کنید.');
            }
            $result[$key]=$url;
        }
        return $result;
    }

    public function save(int $organizationId,array $input): void
    {
        \requireManage($organizationId);
        $links=$this->validate($input);
        $this->repository->replace($organizationId,$links);
    }
}
