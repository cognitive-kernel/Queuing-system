<?php
declare(strict_types=1);
function createOrganization(string $name,string $slug,int $parent): void {
    if($parent&&!query('SELECT 1 FROM organizations WHERE id=? AND parent_id IS NULL',[$parent])->fetchColumn())abort(422,'والد باید شرکت اصلی باشد.');
    query('INSERT INTO organizations(parent_id,name,slug) VALUES(?,?,?)',[$parent?:null,$name,$slug]);audit('org.created',(int)db()->lastInsertId());
}
function createManager(string $name,string $first,string $last,string $pass,int $org): void {
    findOrg($org);
    db()->beginTransaction();
    try{
     query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',[$name,$first,$last,password_hash($pass,PASSWORD_DEFAULT)]);
     $id=(int)db()->lastInsertId();query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$id,$org]);audit('manager.created',$org);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function toggleOrganization(int $org): void {
 findOrg($org);query('UPDATE organizations SET is_active=1-is_active WHERE id=?',[$org]);audit('org.toggled',$org);
}
