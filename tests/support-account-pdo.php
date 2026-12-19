<?php
declare(strict_types=1);
// Adapt isolated legacy-query contract fixtures to the production PDO repository.
// No database connection is used. Each statement invokes that test's query() spy.
final class AccountTestStatement extends \PDOStatement
{
    private object $result;
    public function __construct(private readonly string $sql) {}
    public function execute(?array $params=null): bool
    {
        $this->result=\query($this->sql,$params??[]);
        return true;
    }
    public function fetch(int $mode=\PDO::FETCH_DEFAULT,int $cursorOrientation=\PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed
    {
        return $this->result->fetch();
    }
    public function fetchColumn(int $column=0): mixed
    {
        return $this->result->fetchColumn();
    }
    public function fetchAll(int $mode=\PDO::FETCH_DEFAULT,mixed ...$args): array
    {
        return $this->result->fetchAll();
    }
    public function rowCount(): int
    {
        return $this->result->rowCount();
    }
}
final class AccountTestPdo extends \PDO
{
    public static int $instances = 0;
    public function __construct() { self::$instances++; }
    public function prepare(string $sql,array $options=[]): \PDOStatement|false
    {
        return new AccountTestStatement($sql);
    }
    public function lastInsertId(?string $name=null): string|false {return '42';}
}
function db(): \PDO { return new AccountTestPdo(); }
