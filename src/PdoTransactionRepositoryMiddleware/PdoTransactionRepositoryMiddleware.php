<?php

declare(strict_types=1);

namespace Backslash\PdoTransactionRepositoryMiddleware;

use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;
use Backslash\Repository\MiddlewareInterface;
use Backslash\Repository\RepositoryInterface;
use Pdo\Sqlite;
use RuntimeException;
use Throwable;

/**
 * Wraps storeChanges() in a SQLite transaction. Nested calls, made by event handlers while the changes are published,
 * share the outer transaction.
 *
 * The transaction starts with BEGIN IMMEDIATE, which takes the SQLite write lock up front: a transaction that reads
 * then writes cannot fail halfway with SQLITE_BUSY because another process wrote in between. Configure a busy timeout
 * on the connection so that a second writer waits for the lock instead of failing at once.
 */
final class PdoTransactionRepositoryMiddleware implements MiddlewareInterface
{
    private Sqlite $pdo;

    private int $nestedLevels;

    public function __construct(Sqlite $pdo)
    {
        $this->pdo = $pdo;
        $this->nestedLevels = 0;
    }

    public function loadModel(string $modelClass, ?Query $query, RepositoryInterface $next): ModelInterface
    {
        return $next->loadModel($modelClass, $query);
    }

    public function storeChanges(ModelInterface $model, RepositoryInterface $next): void
    {
        $this->nestedLevels++;
        if ($this->nestedLevels === 1) {
            $this->startTransaction();
        }
        try {
            $next->storeChanges($model);
        } catch (Throwable $t) {
            $this->nestedLevels = 0;
            $this->rollbackTransaction();
            throw $t;
        }
        $this->nestedLevels--;
        if ($this->nestedLevels === 0) {
            $this->commitTransaction();
        }
    }

    private function startTransaction(): void
    {
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException('Transaction already started.');
        }
        $this->pdo->exec('BEGIN IMMEDIATE');
    }

    private function rollbackTransaction(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    private function commitTransaction(): void
    {
        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException('Not in transaction.');
        }
        $this->pdo->commit();
    }
}
