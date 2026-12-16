<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M01: privileged administration writes, orchestrated by administration service. */
final class AdministrationRepository {
 public function __construct(private readonly Database $database) {}
 public static function fromCurrentConnection(): self {return new self(new Database(\db()));}
 public function isRootOrganization(int $id): bool {
  \superadmin();
  return (bool)$this->database->query('SELECT 1 FROM organizations WHERE id=? AND parent_id IS NULL FOR UPDATE',[$id])->fetchColumn();
 }
 public function insertOrganization(string $name,string $slug,int $parent): int {
  \superadmin();
  $this->database->query('INSERT INTO organizations(parent_id,name,slug) VALUES(?,?,?)',[$parent?:null,$name,$slug]);
  return (int)$this->database->connection()->lastInsertId();
 }
 public function insertManagerAccount(string $name,string $first,string $last,string $hash): int {
  \superadmin();
  $this->database->query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',[$name,$first,$last,$hash]);
  return (int)$this->database->connection()->lastInsertId();
 }
 public function assignManager(int $id,int $org): void {
  \superadmin();
  $this->database->query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$id,$org]);
 }
 public function flipOrganizationStatus(int $org): void {
  \superadmin();
  $this->database->query('UPDATE organizations SET is_active=1-manual_enabled, manual_enabled=1-manual_enabled WHERE id=?',[$org]);
 }
}
