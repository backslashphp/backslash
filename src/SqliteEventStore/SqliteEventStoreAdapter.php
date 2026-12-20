<?php

declare(strict_types=1);

namespace Backslash\SqliteEventStore;

use Backslash\Event\RecordedEvent;
use Backslash\Event\RecordedEventStream;
use Backslash\EventNameResolver\EventNameResolverInterface;
use Backslash\EventStore\AdapterInterface;
use Backslash\EventStore\ConcurrencyException;
use Backslash\EventStore\InspectorInterface;
use Backslash\EventStore\Query\Query;
use Backslash\EventStore\StoredRecordedEventStream;
use Backslash\Serializer\SerializerInterface;
use DateTimeImmutable;
use Pdo\Sqlite;

final class SqliteEventStoreAdapter implements AdapterInterface
{
    /** SQLite accepts at most 32766 bound variables per statement. */
    private const MAX_VARIABLES = 32000;

    private const CREATE_STATEMENTS = [
        'CREATE TABLE IF NOT EXISTS `event_store` (`sequence` INTEGER PRIMARY KEY AUTOINCREMENT, `event_uid` TEXT NOT NULL, `event_name` TEXT NOT NULL, `event_payload` TEXT NOT NULL, `event_metadata` TEXT NOT NULL, `event_time` TEXT NOT NULL, UNIQUE(`event_uid`))',
        'CREATE INDEX IF NOT EXISTS `event_store_event_name_idx` ON `event_store` (`event_name`)',
        'CREATE INDEX IF NOT EXISTS `event_store_event_time_idx` ON `event_store` (`event_time`)',
        'CREATE TABLE IF NOT EXISTS `event_store_identifiers` (`sequence` INTEGER NOT NULL REFERENCES `event_store`(`sequence`), `name` TEXT NOT NULL, `value` TEXT NOT NULL, PRIMARY KEY (`sequence`, `name`, `value`)) WITHOUT ROWID',
        'CREATE INDEX IF NOT EXISTS `event_store_identifiers_name_value_idx` ON `event_store_identifiers` (`name`, `value`, `sequence`)',
        'CREATE TABLE IF NOT EXISTS `event_store_metadata` (`sequence` INTEGER NOT NULL REFERENCES `event_store`(`sequence`), `name` TEXT NOT NULL, `value` TEXT NOT NULL, PRIMARY KEY (`sequence`, `name`, `value`)) WITHOUT ROWID',
        'CREATE INDEX IF NOT EXISTS `event_store_metadata_name_value_idx` ON `event_store_metadata` (`name`, `value`, `sequence`)',
    ];

    private Sqlite $pdo;

    private EventNameResolverInterface $eventNameResolver;

    private SerializerInterface $eventSerializer;

    private SerializerInterface $metadataSerializer;

    /** @var callable */
    private $eventIdGenerator;

    public function __construct(
        Sqlite $pdo,
        EventNameResolverInterface $eventNameResolver,
        SerializerInterface $eventSerializer,
        SerializerInterface $metadataSerializer,
        callable $eventIdGenerator,
    ) {
        $this->pdo = $pdo;
        $this->eventNameResolver = $eventNameResolver;
        $this->eventSerializer = $eventSerializer;
        $this->metadataSerializer = $metadataSerializer;
        $this->eventIdGenerator = $eventIdGenerator;
    }

    public function setupDatabase(): void
    {
        foreach (self::CREATE_STATEMENTS as $sql) {
            $this->pdo->exec($sql);
        }
    }

    public function fetch(?Query $query, int $fromSequence = 0): StoredRecordedEventStream
    {
        $whereClause = new QueryToWhereClause($query, $this->eventNameResolver);
        $stmt = $this->pdo->prepare($this->buildSelectStatement($fromSequence, $whereClause));
        $stmt->execute($whereClause->getValues());

        $recordedEvents = [];
        $highestSequence = 0;
        while ($row = $stmt->fetch()) {
            $recordedEvents[] = $this->buildEventFromRow($row);
            $highestSequence = (int) $row['sequence'];
        }

        $stream = new StoredRecordedEventStream(...$recordedEvents);
        return $stream->withHighestSequence($highestSequence);
    }

    public function append(RecordedEventStream $stream, ?Query $concurrencyCheck, ?int $expectedSequence): void
    {
        if (!count($stream)) {
            return;
        }

        [$eventStatement, $identifierRows, $metadataRows] = $this->buildEventInsert(
            $stream,
            $concurrencyCheck,
            $expectedSequence,
        );

        if ($this->execute($eventStatement) === 0) {
            throw new ConcurrencyException();
        }

        // SQLite writes one transaction at a time, so the sequences of the batch are consecutive
        // and end with the last inserted id.
        $lastInsertId = (int) $this->pdo->lastInsertId();
        $sequences = range($lastInsertId - count($stream) + 1, $lastInsertId);

        foreach (['event_store_identifiers' => $identifierRows, 'event_store_metadata' => $metadataRows] as $tableName => $rows) {
            foreach ($this->buildChildInserts($tableName, $rows, $sequences) as $statement) {
                $this->execute($statement);
            }
        }
    }

    public function inspect(InspectorInterface $inspector): void
    {
        $whereClause = new QueryToWhereClause($inspector->getQuery(), $this->eventNameResolver);
        $stmt = $this->pdo->prepare($this->buildSelectStatement(0, $whereClause));
        $stmt->execute($whereClause->getValues());

        while ($row = $stmt->fetch()) {
            $inspector->inspect($this->buildEventFromRow($row));
        }
    }

    public function purge(): void
    {
        $this->pdo->exec('DELETE FROM `event_store_identifiers`');
        $this->pdo->exec('DELETE FROM `event_store_metadata`');
        $this->pdo->exec('DELETE FROM `event_store`');
    }

    private function buildSelectStatement(int $fromSequence, QueryToWhereClause $where): string
    {
        return sprintf(
            'SELECT `event_store`.* FROM `event_store` WHERE `event_store`.`sequence` >= %d AND %s ORDER BY `event_store`.`sequence` ASC',
            $fromSequence,
            $where->getStatement(),
        );
    }

    /**
     * @return array{0: array{0: string, 1: array}, 1: array, 2: array} The conditional event insert with its values,
     *                                                                  then the identifier rows and the metadata rows, each as [event index, name, value].
     */
    private function buildEventInsert(
        RecordedEventStream $stream,
        ?Query $concurrencyCheck,
        ?int $expectedSequence,
    ): array {
        $values = [];
        $unionSelects = [];
        $identifierRows = [];
        $metadataRows = [];

        /** @var RecordedEvent $recordedEvent */
        foreach ($stream as $index => $recordedEvent) {
            $unionSelects[] = sprintf('SELECT %d `union_index`, ? `col1`, ? `col2`, ? `col3`, ? `col4`, ? `col5`', $index);
            array_push(
                $values,
                ($this->eventIdGenerator)(),
                $this->eventNameResolver->resolveName($recordedEvent->getEvent()::class),
                $this->eventSerializer->serialize($recordedEvent->getEvent()),
                $this->metadataSerializer->serialize($recordedEvent->getMetadata()),
                $recordedEvent->getRecordTime()->format('Y-m-d\TH:i:s.uP'),
            );

            foreach ($recordedEvent->getEvent()->getIdentifiers()->toArray() as $name => $value) {
                foreach ((array) $value as $singleValue) {
                    $identifierRows[] = [$index, $name, $singleValue];
                }
            }

            foreach ($recordedEvent->getMetadata()->toArray() as $name => $value) {
                $metadataRows[] = [$index, $name, $value];
            }
        }

        $concurrencyCheckWhere = new QueryToWhereClause($concurrencyCheck, $this->eventNameResolver);
        $values = array_merge($values, $concurrencyCheckWhere->getValues());

        $eventStatement = sprintf(
            'INSERT INTO `event_store` (`event_uid`, `event_name`, `event_payload`, `event_metadata`, `event_time`) SELECT `col1`, `col2`, `col3`, `col4`, `col5` FROM (%s) `union_selects` WHERE (SELECT IFNULL(MAX(`sequence`), 0) FROM `event_store` WHERE 1=1 AND %s) %s',
            implode(' UNION ', $unionSelects) . ' ORDER BY `union_index` ASC',
            $concurrencyCheckWhere->getStatement(),
            $expectedSequence !== null ? sprintf('= %d', $expectedSequence) : '>= 0',
        );

        return [[$eventStatement, $values], $identifierRows, $metadataRows];
    }

    /**
     * @param  array<array{0: int, 1: string, 2: string}> $rows      [event index, name, value]
     * @param  int[]                                      $sequences The sequence of each event, by event index.
     * @return array<array{0: string, 1: array}>          Statements with their values, chunked to respect the variable limit.
     */
    private function buildChildInserts(string $tableName, array $rows, array $sequences): array
    {
        $statements = [];
        foreach (array_chunk($rows, intdiv(self::MAX_VARIABLES, 3)) as $chunk) {
            $values = [];
            foreach ($chunk as [$index, $name, $value]) {
                array_push($values, $sequences[$index], $name, $value);
            }
            $statements[] = [
                sprintf(
                    'INSERT INTO `%s` (`sequence`, `name`, `value`) VALUES %s',
                    $tableName,
                    implode(', ', array_fill(0, count($chunk), '(?, ?, ?)')),
                ),
                $values,
            ];
        }
        return $statements;
    }

    private function execute(array $statement): int
    {
        [$sql, $values] = $statement;
        $stmt = $this->pdo->prepare($sql);
        foreach ($values as $index => $value) {
            $stmt->bindValue($index + 1, $value);
        }
        $stmt->execute();
        return $stmt->rowCount();
    }

    private function buildEventFromRow(array $row): RecordedEvent
    {
        return RecordedEvent::create(
            $this->eventSerializer->deserialize(
                $row['event_payload'],
                $row['event_name'],
            ),
            $this->metadataSerializer->deserialize($row['event_metadata']),
            new DateTimeImmutable($row['event_time']),
        );
    }
}
