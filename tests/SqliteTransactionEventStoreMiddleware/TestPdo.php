<?php

declare(strict_types=1);

namespace Backslash\SqliteTransactionEventStoreMiddleware;

use Pdo\Sqlite;

/**
 * An in-memory SQLite connection that records the transaction calls it receives.
 */
class TestPdo extends Sqlite
{
    private array $calls = [];

    public function __construct()
    {
        parent::__construct('sqlite::memory:');
    }

    public function exec(string $statement): int|false
    {
        $this->calls[] = $statement;
        return parent::exec($statement);
    }

    public function beginTransaction(): bool
    {
        $this->calls[] = 'beginTransaction';
        return parent::beginTransaction();
    }

    public function commit(): bool
    {
        $this->calls[] = 'commit';
        return parent::commit();
    }

    public function rollBack(): bool
    {
        $this->calls[] = 'rollBack';
        return parent::rollBack();
    }

    public function getCalls(): array
    {
        return $this->calls;
    }
}
