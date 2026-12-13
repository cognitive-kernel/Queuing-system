<?php
declare(strict_types=1);
function saveOrganizationLogo(int $org,?array $upload): void {
 requireManage($org);
    if(!isset($upload)||($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)abort(422,'فایل دریافت نشد.');
    $file=$upload;if($file['size']>1048576||$file['size']<1)abort(422,'حداکثر حجم لوگو یک مگابایت است.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$ext=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
    $dimensions=@getimagesize($file['tmp_name']);
    if(!isset($ext[$mime])||!$dimensions||$dimensions[0]>4096||$dimensions[1]>4096)abort(422,'فقط فایل تصویر معتبر پذیرفته می‌شود.');
    $path='/uploads/'.bin2hex(random_bytes(16)).'.'.$ext[$mime];
    if(!move_uploaded_file($file['tmp_name'],dirname(__DIR__,2).'/public'.$path))abort(500,'آپلود ناموفق');
    try { query('UPDATE organizations SET logo_path=? WHERE id=?',[$path,$org]); } catch(Throwable $e){ @unlink(dirname(__DIR__,2).'/public'.$path); throw $e; }
}
