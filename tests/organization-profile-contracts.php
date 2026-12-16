<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/autoload.php';

function checkProfile(bool $ok,string $label): void {
 if(!$ok)throw new RuntimeException('Public profile: '.$label);
}
$GLOBALS['profileAllowed']=true;$GLOBALS['profileEvents']=[];
function requireManage(int $org):array{
 $GLOBALS['profileEvents'][]=['auth',$org];
 if(!$GLOBALS['profileAllowed'])throw new RuntimeException('Forbidden',403);
 return ['id'=>8];
}
function abort(int $status,string $message):never{throw new RuntimeException($message,$status);}
function audit(string $action,int $org):void{$GLOBALS['profileEvents'][]=['audit',$action,$org];}

final class PublicProfileStatement extends PDOStatement{
 public array $parameters=[];
 public function __construct(private readonly PublicProfilePDO $pdo,public readonly string $sql){}
 public function execute(?array $params=null):bool {
  $this->parameters=$params??[];$this->pdo->calls[]=$this;
  if($this->pdo->failInsert && str_starts_with($this->sql,'INSERT'))throw new RuntimeException('SQL error',500);
  return true;
 }
 public function fetchColumn(int $column=0):mixed{return $this->pdo->exists?7:false;}
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed {
  return $this->pdo->profile?:false;
 }
}
final class PublicProfilePDO extends PDO {
 public bool $exists=true,$failInsert=false;
 public array $calls=[],$profile=[];
 private bool $active=false;
 public function __construct(){}
 public function prepare(string $sql,array $options=[]):PDOStatement|false{return new PublicProfileStatement($this,$sql);}
 public function beginTransaction():bool{$this->active=true;$GLOBALS['profileEvents'][]=['begin'];return true;}
 public function commit():bool{$this->active=false;$GLOBALS['profileEvents'][]=['commit'];return true;}
 public function inTransaction():bool{return $this->active;}
 public function rollBack():bool{$this->active=false;$GLOBALS['profileEvents'][]=['rollback'];return true;}
}
$pdo=new PublicProfilePDO();
$repo=new \Queue\Repository\OrganizationProfileRepository(new \Queue\Infrastructure\Database($pdo));
$service=new \Queue\Service\OrganizationProfileService($repo);
$valid=['legal_name'=>'شرکت آزمایشی','registration_number'=>'123',
 'phone'=>'+98 (21) 12345678','email'=>'example@example.org',
 'province'=>'تهران','city'=>'تهران','address'=>'آدرس آزمایشی',
 'postal_code'=>'12345','about'=>'توضیح',
 'latitude'=>'35.700000','longitude'=>'51.400000'];
$normalized=$service->validate($valid);
checkProfile(count($service->fields())===9,'All nine public fields are available');
checkProfile($normalized['legal_name']==='شرکت آزمایشی' &&
 $normalized['latitude']==='35.700000' && $normalized['longitude']==='51.400000',
 'Existing field ordering and precision preserved');
checkProfile(count($service->mapLinks($normalized))===2 &&
 str_contains($service->mapLinks($normalized)['نقشه OpenStreetMap'],'mlat=35.700000'),
 'Public map links continue working');
checkProfile($service->mapLinks([])===[],'Missing coordinates do not create map links');
foreach([
 ['email'=>'not-an-email'],['phone'=>'javascript:alert(1)'],
 ['phone'=>['array']],['legal_name'=>str_repeat('x',151)],
 ['about'=>"control\x01character"],['latitude'=>'99','longitude'=>'51'],
 ['latitude'=>'35','longitude'=>'181'],['latitude'=>'35','longitude'=>''],
 ['latitude'=>'35.1234567','longitude'=>'51'],['longitude'=>[]],
] as $bad){
 try {$service->validate(array_replace($valid,$bad));throw new RuntimeException('Invalid accepted');}
 catch(RuntimeException $error){checkProfile($error->getCode()===422,'Malformed UTF-8/length/contacts/coordinates rejected');}
}
checkProfile($service->validate(array_replace($valid,['latitude'=>'','longitude'=>'']))['latitude']===null,
 'Coordinates may both be unset');
$GLOBALS['profileAllowed']=false;
try{$service->save(7,$valid);throw new RuntimeException('Write authorized');}
catch(RuntimeException $error){checkProfile($error->getCode()===403,'Only manager can write profile');}
checkProfile($pdo->calls===[],'Forbidden profile write never touches SQL');
$GLOBALS['profileAllowed']=true;$pdo->calls=[];$GLOBALS['profileEvents']=[];
$service->save(7,$valid);
checkProfile(count($pdo->calls)===2 &&
 $pdo->calls[0]->parameters===[7] &&
 str_contains($pdo->calls[0]->sql,'FOR UPDATE') &&
 $pdo->calls[1]->parameters===[7,...array_values($normalized)] &&
 str_contains($pdo->calls[1]->sql,'ON DUPLICATE KEY UPDATE'),
 'Validated ordered fields are upserted after organization lock');
checkProfile(end($GLOBALS['profileEvents'])===['commit'] &&
 in_array(['audit','organization.public_profile',7],$GLOBALS['profileEvents'],true),
 'Profile write audit and commit are atomic');
$pdo->exists=false;$pdo->calls=[];$GLOBALS['profileEvents']=[];
try{$service->save(15,$valid);throw new RuntimeException('Missing org accepted');}
catch(RuntimeException $error){checkProfile($error->getCode()===404,'Missing org denied');}
checkProfile(count($pdo->calls)===1 && end($GLOBALS['profileEvents'])===['rollback'],
 'Missing org cannot save profile and rolls back');
$pdo->exists=true;$pdo->failInsert=true;$GLOBALS['profileEvents']=[];
try{$service->save(7,$valid);throw new RuntimeException('SQL failure ignored');}
catch(RuntimeException $error){checkProfile($error->getCode()===500,'SQL failure propagated');}
checkProfile(end($GLOBALS['profileEvents'])===['rollback']&&!$pdo->inTransaction(),
 'Failed write rolls back transaction');
$pdo->failInsert=false;$pdo->calls=[];$pdo->profile=['legal_name'=>'Saved org','latitude'=>null,'longitude'=>null];
checkProfile($service->forOrganization(7)===$pdo->profile &&
 $pdo->calls[0]->parameters===[7] &&
 str_contains($pdo->calls[0]->sql,'organization_id=?'),
 'Public profile reads are tenant-scoped');
echo "M01 public-profile input, map links, tenant authorization, transactional write and rollback passed\n";
