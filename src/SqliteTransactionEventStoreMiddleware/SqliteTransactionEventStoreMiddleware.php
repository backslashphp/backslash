<?php

declare(strict_types=1);

namespace Backslash\SqliteTransactionEventStoreMiddleware;

use Backslash\Event\SequencedEvents;
use Backslash\EventStore\EventStoreInterface;
use Backslash\EventStore\InspectorInterface;
use Backslash\EventStore\MiddlewareInterface;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\EventStore\ReadOptions;
use Backslash\EventStore\SequencePosition;
use Backslash\Model\ModelInterface;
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
final class SqliteTransactionEventStoreMiddleware implements MiddlewareInterface
{
    private Sqlite $pdo;

    private int $nestedLevels;

    public function __construct(Sqlite $pdo)
    {
        $this->pdo = $pdo;
        $this->nestedLevels = 0;
    }

    public function loadModel(
        string $modelClass,
        NoEvents|AllEvents|Query $selection,
        ?int $onlyLatest,
        EventStoreInterface $next,
    ): ModelInterface {
        return $next->loadModel($modelClass, $selection, $onlyLatest);
    }

    public function storeChanges(ModelInterface $model, EventStoreInterface $next): void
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

    public function fetch(
        NoEvents|AllEvents|Query $selection,
        ?ReadOptions $options,
        EventStoreInterface $next,
    ): SequencedEvents {
        return $next->fetch($selection, $options);
    }

    public function inspect(
        InspectorInterface $inspector,
        SequencePosition $after,
        int $pageSize,
        EventStoreInterface $next,
    ): void {
        $next->inspect($inspector, $after, $pageSize);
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
