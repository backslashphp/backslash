<?php

declare(strict_types=1);

namespace Backslash\SqliteProjectionStore;

use Backslash\Serializer\SerializerInterface;
use Backslash\Projection\ProjectionInterface;
use Backslash\ProjectionStore\AdapterInterface;
use Backslash\ProjectionStore\ProjectionNotFoundException;
use Backslash\ProjectionStore\UnitOfWork;
use PDO;
use Pdo\Sqlite;

/**
 * Stores projections in the SQLite table `projection_store`, one row per projection, serialized by the given
 * serializer. Storing a projection that exists replaces it.
 */
final class SqliteProjectionStoreAdapter implements AdapterInterface
{
    private const string CREATE_STATEMENT = 'CREATE TABLE IF NOT EXISTS projection_store (
        projection_id TEXT NOT NULL,
        projection_class TEXT NOT NULL,
        projection_payload BLOB NOT NULL,
        PRIMARY KEY (projection_class, projection_id)
    )';

    private Sqlite $pdo;

    private SerializerInterface $serializer;

    public function __construct(Sqlite $pdo, SerializerInterface $serializer)
    {
        $this->pdo = $pdo;
        $this->serializer = $serializer;
    }

    /**
     * Creates the table, if it does not exist yet.
     */
    public function setupDatabase(): void
    {
        $this->pdo->exec(self::CREATE_STATEMENT);
    }

    public function find(string $id, string $class): ProjectionInterface
    {
        $sql = 'select projection_payload from projection_store '
            . 'where projection_id = :projectionId and projection_class = :projectionClass';
        $query = $this->pdo->prepare($sql);
        $success = $query->execute(
            [
                ':projectionId' => $id,
                ':projectionClass' => $class,
            ],
        );
        if (!$success) {
            throw ProjectionStoreQueryException::forStatement(sprintf('find projection %s of class %s', $id, $class), $query);
        }
        $payload = $this;
        $query->bindColumn(1, $payload, PDO::PARAM_LOB);
        $rows = $query->fetch(PDO::FETCH_BOUND);
        if (!$rows || $payload === null) {
            throw ProjectionNotFoundException::forProjection($id, $class);
        }
        /** @var ProjectionInterface $projection */
        $projection = $this->serializer->deserialize(is_resource($payload) ? stream_get_contents($payload) : $payload);

        return $projection;
    }

    public function has(string $id, string $class): bool
    {
        $sql = 'select projection_id, projection_class from projection_store '
            . 'where projection_id = :projectionId and projection_class = :projectionClass';
        $query = $this->pdo->prepare($sql);
        $success = $query->execute(
            [
                ':projectionId' => $id,
                ':projectionClass' => $class,
            ],
        );
        if (!$success) {
            throw ProjectionStoreQueryException::forStatement(sprintf('check projection %s of class %s', $id, $class), $query);
        }
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);

        return count($rows) > 0;
    }

    public function purgeBy(string $class): void
    {
        $sql = 'delete from projection_store where projection_class = :projectionClass';
        $query = $this->pdo->prepare($sql);
        $success = $query->execute(
            [
                ':projectionClass' => $class,
            ],
        );
        if (!$success) {
            throw ProjectionStoreQueryException::forStatement(sprintf('purge projections of class %s', $class), $query);
        }
    }

    public function commit(UnitOfWork $unit): void
    {
        foreach ($unit->getStored() as $projection) {
            $this->store($projection);
        }
        foreach ($unit->getRemoved() as $descriptor) {
            $this->remove($descriptor->getId(), $descriptor->getClass());
        }
    }

    public function purge(): void
    {
        $this->pdo->exec('delete from projection_store where 1=1');
    }

    private function store(ProjectionInterface $projection): void
    {
        $id = $projection->getId();
        $class = $projection::class;
        $payload = $this->serializer->serialize($projection);

        $sql = 'insert into projection_store (projection_id,projection_class,projection_payload) '
            . 'values (:projectionId, :projectionClass, :projectionPayload) '
            . 'on conflict (projection_class, projection_id) '
            . 'do update set projection_payload = excluded.projection_payload';
        $query = $this->pdo->prepare($sql);
        $success = $query->execute(
            [
                ':projectionId' => $id,
                ':projectionClass' => $class,
                ':projectionPayload' => $payload,
            ],
        );
        if (!$success) {
            throw ProjectionStoreQueryException::forStatement(sprintf('store projection %s of class %s', $id, $class), $query);
        }
    }

    private function remove(string $id, string $class): void
    {
        $sql = 'delete from projection_store where projection_id = :projectionId and projection_class = :projectionClass';
        $query = $this->pdo->prepare($sql);
        $success = $query->execute(
            [
                ':projectionId' => $id,
                ':projectionClass' => $class,
            ],
        );
        if (!$success) {
            throw ProjectionStoreQueryException::forStatement(sprintf('remove projection %s of class %s', $id, $class), $query);
        }
    }
}
