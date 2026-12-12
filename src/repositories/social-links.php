<?php
declare(strict_types=1);
function organizationSocialLinks(int $org): array {
 return query('SELECT platform,url FROM organization_social_links WHERE organization_id=? ORDER BY platform',[$org])->fetchAll(PDO::FETCH_KEY_PAIR);
}
function replaceSocialLinks(int $org,array $links): void {
 db()->beginTransaction();
 try {
  query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
  query('DELETE FROM organization_social_links WHERE organization_id=?',[$org]);
  foreach($links as $platform=>$url)query('INSERT INTO organization_social_links(organization_id,platform,url) VALUES(?,?,?)',[$org,$platform,$url]);
  audit('organization.social_links',$org);
  db()->commit();
 } catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
