<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use finfo;

/** M01: validate a manager's uploaded organization logo and clean up failed writes. */
final class OrganizationLogoService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function save(int $org,?array $upload): void
    {
        \requireManage($org);
        if(!isset($upload)||($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)
            \abort(422,'فایل دریافت نشد.');
        $size=$upload['size']??null;
        $tmp=$upload['tmp_name']??null;
        if(!is_int($size)||$size<1||$size>1048576||!is_string($tmp)||!is_uploaded_file($tmp))
            \abort(422,'حداکثر حجم لوگو یک مگابایت است.');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $extensions=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
        $dimensions=@getimagesize($tmp);
        if(!isset($extensions[$mime])||!$dimensions||$dimensions[0]>4096||$dimensions[1]>4096)
            \abort(422,'فقط فایل تصویر معتبر پذیرفته می‌شود.');

        $path='/uploads/'.bin2hex(random_bytes(16)).'.'.$extensions[$mime];
        $destination=dirname(__DIR__,3).'/public'.$path;
        if(!move_uploaded_file($tmp,$destination))\abort(500,'آپلود ناموفق');
        try {
            $updated=$this->database->query('UPDATE organizations SET logo_path=? WHERE id=?',[$path,$org]);
            if($updated->rowCount()!==1)\abort(404,'مجموعه یافت نشد.');
        } catch(\Throwable $e) {
            @unlink($destination);
            throw $e;
        }
    }
}
