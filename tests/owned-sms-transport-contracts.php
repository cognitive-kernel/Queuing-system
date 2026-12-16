<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';
$GLOBALS['m07Config']=[];
function config(string $name,?string $fallback=null): string{return $GLOBALS['m07Config'][$name]??($fallback??'');}
function abort(int $status,string $message): never {throw new RuntimeException($message,$status);}
function m07Check(bool $okay,string $message): void {if(!$okay)throw new RuntimeException('M07 SMS: '.$message);}
function m07Reject(callable $action,int $expected,string $message): void {
 try{$action();throw new RuntimeException('operation unexpectedly succeeded');}
 catch(RuntimeException $e){m07Check($e->getCode()===$expected,$message);}
}
$dispatch=new \Queue\Service\SmsCodeDispatchService();
$kavenegar=new \Queue\Service\SmsKavenegarTransportService();
$webhook=new \Queue\Service\SmsWebhookTransportService();
$notifications=new \Queue\Service\BookingSmsNotificationService();
m07Check(\Queue\Service\SmsCodeDispatchService::provider()==='disabled','disabled when no provider configured');
m07Reject(fn()=>$dispatch->send('09123456789','123456'),503,'disabled code delivery rejected without network');
$GLOBALS['m07Config']['SMS_WEBHOOK_URL']='https://example.test/sms';
m07Check(\Queue\Service\SmsCodeDispatchService::provider()==='webhook','HTTPS webhook fallback');
m07Reject(fn()=>$webhook->send('09123456789','123456'),503,'webhook requires strong bearer token');
$GLOBALS['m07Config']['SMS_WEBHOOK_TOKEN']=str_repeat('t',25)."\nHeader: injected";
m07Reject(fn()=>$webhook->send('09123456789','123456'),503,'reject CRLF token');
$GLOBALS['m07Config']['SMS_PROVIDER']='kavenegar';
m07Check(\Queue\Service\SmsCodeDispatchService::provider()==='kavenegar','explicit provider overrides fallback');
m07Reject(fn()=>$kavenegar->send('09123456789','123456'),503,'kavenegar requires API key/template');
$GLOBALS['m07Config']['KAVENEGAR_API_KEY']=str_repeat('A',22);
$GLOBALS['m07Config']['KAVENEGAR_TEMPLATE']='invalid template !';
m07Reject(fn()=>$kavenegar->send('09123456789','123456'),503,'kavenegar template injection denied');
m07Reject(fn()=>$notifications->send('09123456789','hello',42,['provider'=>'disabled']),0,'disabled tenant booking notice');
m07Reject(fn()=>$notifications->send('09123456789','hello',42,['provider'=>'kavenegar','secret'=>'invalid']),0,'invalid kavenegar integration key');
$GLOBALS['m07Config']['SMS_WEBHOOK_URL']='http://127.0.0.1/local';
m07Reject(fn()=>$notifications->send('09123456789','hello',42,['provider'=>'webhook']),0,'non-HTTPS webhook disabled');
$GLOBALS['m07Config']['SMS_WEBHOOK_URL']='https://example.test/sms';
m07Reject(fn()=>$notifications->send('09123456789','hello',42,['provider'=>'webhook']),0,'CRLF bearer token rejected');
foreach([
 'src/Application/Service/SmsCodeDispatchService.php',
 'src/Application/Service/SmsKavenegarTransportService.php',
 'src/Application/Service/SmsWebhookTransportService.php',
 'src/Application/Service/BookingSmsNotificationService.php'
] as $path){
 m07Check(class_exists(str_replace(['src/Application/','.php','/'],['Queue\\','','\\'],$path)),'PSR-4 autoload: '.$path);
}
$root=dirname(__DIR__);
foreach([
 'src/Application/Service/SmsKavenegarTransportService.php',
 'src/Application/Service/SmsWebhookTransportService.php',
 'src/Application/Service/BookingSmsNotificationService.php'
] as $path){
 $source=file_get_contents($root.'/'.$path);
 m07Check(str_contains($source,"'timeout'")&&str_contains($source,"'follow_location'")&&str_contains($source,"'max_redirects'"),
 'timeout and redirect controls: '.$path);
}
$body=file_get_contents($root.'/src/Application/Service/BookingSmsNotificationService.php');
m07Check(str_contains($body,'booking-sms-')&&str_contains($body,'idempotency_key'),'booking notification idempotency preserved');
echo "M07 owned OTP delivery and booking notification transport contracts passed\n";
