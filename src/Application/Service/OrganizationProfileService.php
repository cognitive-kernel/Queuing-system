<?php
declare(strict_types=1);
namespace Queue\Service;

use Queue\Repository\OrganizationProfileRepository;

final class OrganizationProfileService
{
    public function __construct(private readonly OrganizationProfileRepository $repository) {}

    public static function fromCurrentConnection(): self
    {
        return new self(OrganizationProfileRepository::fromCurrentConnection());
    }

    public function fields(): array
    {
        return [
            'legal_name'=>['نام حقوقی',150],
            'registration_number'=>['شماره ثبت',50],
            'phone'=>['تلفن تماس عمومی',50],
            'email'=>['ایمیل عمومی',254],
            'province'=>['استان',100],
            'city'=>['شهر',100],
            'address'=>['نشانی کامل',1000],
            'postal_code'=>['کد پستی',20],
            'about'=>['درباره ما',8000]
        ];
    }

    public function forOrganization(int $org): array
    {
        return $this->repository->forOrganization($org);
    }

    /** Authoritative server-side validation for both manage and public booking. */
    public function validate(array $input): array
    {
        $result=[];
        foreach ($this->fields() as $key=>[$label,$max]) {
            $value=$input[$key]??'';
            if (!is_string($value)||!mb_check_encoding($value,'UTF-8')||
                mb_strlen($value)>$max||
                preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$value)) {
                \abort(422,'مقدار نامعتبر: '.$label);
            }
            $result[$key]=trim($value);
        }
        if ($result['email']!==''&&!filter_var($result['email'],FILTER_VALIDATE_EMAIL)) {
            \abort(422,'ایمیل نامعتبر');
        }
        if ($result['phone']!==''&&!preg_match('/^[\p{Nd}+() .-]+$/u',$result['phone'])) {
            \abort(422,'تلفن نامعتبر');
        }
        foreach (['latitude'=>90,'longitude'=>180] as $key=>$limit) {
            $value=$input[$key]??'';
            if (!is_string($value)) \abort(422,'مختصات نامعتبر');
            $value=trim($value);
            if ($value==='') {
                $result[$key]=null;
                continue;
            }
            if (!preg_match('/^-?\d{1,3}(?:\.\d{1,6})?$/D',$value)||abs((float)$value)>$limit) {
                \abort(422,'مختصات نامعتبر');
            }
            $result[$key]=$value;
        }
        if (($result['latitude']===null)!==($result['longitude']===null)) {
            \abort(422,'هر دو مختصات را وارد کنید.');
        }
        return $result;
    }

    public function save(int $org,array $input): void
    {
        \requireManage($org);
        $this->repository->persist($org,$this->validate($input));
    }

    public function mapLinks(array $profile): array
    {
        if (!isset($profile['latitude'],$profile['longitude'])) return [];
        $latitude=(string)$profile['latitude'];
        $longitude=(string)$profile['longitude'];
        return [
            'نقشه OpenStreetMap'=>'https://www.openstreetmap.org/?'.
                http_build_query(['mlat'=>$latitude,'mlon'=>$longitude]).'#map=17/'.$latitude.'/'.$longitude,
            'مسیریابی Google Maps'=>'https://www.google.com/maps/dir/?'.
                http_build_query(['api'=>1,'destination'=>$latitude.','.$longitude])
        ];
    }
}
