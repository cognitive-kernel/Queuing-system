<?php
declare(strict_types=1);

namespace Queue\Infrastructure;

use PDO;
use PDOStatement;

final class Database
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function connection(): PDO
    {
        return $this->connection;
    }

    public function query(string $sql, array $parameters = []): PDOStatement
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }
}
