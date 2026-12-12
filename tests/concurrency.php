<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
if(($argv[1]??'')==='worker'){
 $id=(int)$argv[2];$user=(int)$argv[3];
 db()->beginTransaction();
 try{
  if(query('UPDATE slots SET booked_count=booked_count+1 WHERE id=? AND booked_count<capacity',[$id])->rowCount()===1)
   query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,0,?)',[$id,$user,bin2hex(random_bytes(8))]);
  db()->commit();
 }catch(Throwable $e){db()->rollBack();throw $e;}
 exit;
}
$suffix=bin2hex(random_bytes(5));
query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Concurrency test','load-'.$suffix]);$org=(int)db()->lastInsertId();
query("INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,price_irr) VALUES(?,?,'09:00','09:30',3,0)",[$org,date('Y-m-d',strtotime('+1 day'))]);$slot=(int)db()->lastInsertId();
$users=[];$workers=[];
try{
 for($i=0;$i<20;$i++){
  query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',[$suffix.'-'.$i,'Load','Test',password_hash('test-only-password',PASSWORD_DEFAULT)]);$users[]=(int)db()->lastInsertId();
 }
 foreach($users as $u){
  $p=proc_open([PHP_BINARY,__FILE__,'worker',(string)$slot,(string)$u],[0=>['pipe','r'],1=>['file','/dev/null','a'],2=>['file','php://stderr','a']],$pipes);
  if(!is_resource($p))throw new RuntimeException('worker failed');
  fclose($pipes[0]);$workers[]=$p;
 }
 $failed=false;foreach($workers as $p)if(proc_close($p)!==0)$failed=true;$workers=[];
 $count=(int)query("SELECT COUNT(*) FROM bookings WHERE slot_id=? AND status='confirmed'",[$slot])->fetchColumn();
 $counter=(int)query('SELECT booked_count FROM slots WHERE id=?',[$slot])->fetchColumn();
 if($failed||$count!==3||$counter!==3)throw new RuntimeException('Capacity invariant failed');
 echo "PASS: 20 concurrent attempts, exactly 3 bookings\n";
}finally{
 foreach($workers as $p)proc_close($p);
 query('DELETE FROM bookings WHERE slot_id=?',[$slot]);query('DELETE FROM slots WHERE id=?',[$slot]);
 foreach($users as $u)query('DELETE FROM users WHERE id=?',[$u]);
 query('DELETE FROM organizations WHERE id=?',[$org]);
}
