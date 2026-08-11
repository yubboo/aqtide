<?php
declare(strict_types=1);

namespace AqTide\Core\Database;

use PDO;

/**
 * AqTide 数据库连接对象。
 */
final class Connection
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }
}
