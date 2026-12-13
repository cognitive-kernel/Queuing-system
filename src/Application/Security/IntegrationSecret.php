<?php
declare(strict_types=1);
namespace Queue\Security;

final class IntegrationSecret
{
    private static function key(): string
    {
        $key=\config('INTEGRATION_KEY');
        if(!preg_match('/^[a-fA-F0-9]{64}$/D',$key)) throw new \RuntimeException('Integration encryption key missing');
        return hex2bin($key);
    }
    public static function encrypt(string $value,int $org,string $purpose): string
    {
        $nonce=random_bytes(12);
        $tag='';
        $cipher=openssl_encrypt($value,'aes-256-gcm',self::key(),OPENSSL_RAW_DATA,$nonce,$tag,$org.':'.$purpose,16);
        if($cipher===false)throw new \RuntimeException('Encryption failed');
        return base64_encode($nonce.$tag.$cipher);
    }
    public static function decrypt(string $value,int $org,string $purpose): string
    {
        $raw=base64_decode($value,true);
        if($raw===false||strlen($raw)<29)throw new \RuntimeException('Invalid secret');
        $plain=openssl_decrypt(substr($raw,28),'aes-256-gcm',self::key(),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16),$org.':'.$purpose);
        if($plain===false)throw new \RuntimeException('Decryption failed');
        return $plain;
    }
}
