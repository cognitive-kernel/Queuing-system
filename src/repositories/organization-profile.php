<?php
declare(strict_types=1);
function organizationProfile(int $org): array {
 return query('SELECT * FROM organization_profiles WHERE organization_id=?',[$org])->fetch() ?: [];
}
function persistOrganizationProfile(int $org,array $profile): void {
 db()->beginTransaction();
 try {
  query('INSERT INTO organization_profiles (organization_id,legal_name,registration_number,phone,email,province,city,address,postal_code,about,latitude,longitude) VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE legal_name=VALUES(legal_name),registration_number=VALUES(registration_number),phone=VALUES(phone),email=VALUES(email),province=VALUES(province),city=VALUES(city),address=VALUES(address),postal_code=VALUES(postal_code),about=VALUES(about),latitude=VALUES(latitude),longitude=VALUES(longitude)',[$org,...array_values($profile)]);
  audit('organization.public_profile',$org);
  db()->commit();
 } catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
