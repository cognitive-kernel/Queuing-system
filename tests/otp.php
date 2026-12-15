<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';
require dirname(__DIR__).'/src/services/otp.php';
function fixture(string $purpose='reset'): void {
 $_SESSION['otp']=['purpose'=>$purpose,'mobile'=>'09123456789','hash'=>hash_hmac('sha256','09123456789|123456',config('APP_KEY')),'expires'=>time()+300,'tries'=>0];
}
function rejects(callable $fn): void {
 try {$fn();} catch(RuntimeException $e){if($e->getCode()===422)return;throw $e;}
 throw new RuntimeException('Invalid OTP accepted');
}
fixture();
rejects(fn()=>verifyOtp('09123456789','123456','register'));
rejects(fn()=>verifyOtp('09123456788','123456','reset'));
verifyOtp('09123456789','123456','reset');
rejects(fn()=>verifyOtp('09123456789','123456','reset'));
fixture();
for($i=0;$i<5;$i++)rejects(fn()=>verifyOtp('09123456789','000000','reset'));
rejects(fn()=>verifyOtp('09123456789','123456','reset'));
fixture();$_SESSION['otp']['expires']=time()-1;
rejects(fn()=>verifyOtp('09123456789','123456','reset'));
echo "OTP security checks passed\n";
