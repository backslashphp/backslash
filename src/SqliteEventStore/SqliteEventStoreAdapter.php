<?php

declare(strict_types=1);

namespace Backslash\SqliteEventStore;

use Backslash\Event\NewEvents;
use Backslash\Event\PendingEvent;
use Backslash\Event\PendingEvents;
use Backslash\Event\SequencedEvent;
use Backslash\Event\SequencedEvents;
use Backslash\EventNameMapper\EventNameMapperInterface;
use Backslash\EventStore\AdapterInterface;
use Backslash\EventStore\AppendCondition;
use Backslash\EventStore\ConcurrencyException;
use Backslash\EventStore\DecisionRead;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\EventStore\ReadOptions;
use Backslash\EventStore\SequencePosition;
use Backslash\Serializer\SerializerInterface;
use DateTimeImmutable;
use Pdo\Sqlite;

final class SqliteEventStoreAdapter implements AdapterInterface
{
    /** SQLite accepts at most 32766 bound variables per statement. */
    private const MAX_VARIABLES = 32000;

    private const TIME_FORMAT = 'Y-m-d\TH:i:s.uP';

    private const CREATE_STATEMENTS = [
        'CREATE TABLE IF NOT EXISTS `event_store` (`sequence` INTEGER PRIMARY KEY AUTOINCREMENT, `event_name` TEXT NOT NULL, `event_payload` TEXT NOT NULL, `event_metadata` TEXT NOT NULL, `event_time` TEXT NOT NULL)',
        'CREATE INDEX IF NOT EXISTS `event_store_event_name_idx` ON `event_store` (`event_name`)',
        'CREATE INDEX IF NOT EXISTS `event_store_event_time_idx` ON `event_store` (`event_time`)',
        'CREATE TABLE IF NOT EXISTS `event_store_identifiers` (`sequence` INTEGER NOT NULL REFERENCES `event_store`(`sequence`), `name` TEXT NOT NULL, `value` TEXT NOT NULL, PRIMARY KEY (`sequence`, `name`, `value`)) WITHOUT ROWID',
        'CREATE INDEX IF NOT EXISTS `event_store_identifiers_name_value_idx` ON `event_store_identifiers` (`name`, `value`, `sequence`)',
        'CREATE TABLE IF NOT EXISTS `event_store_metadata` (`sequence` INTEGER NOT NULL REFERENCES `event_store`(`sequence`), `name` TEXT NOT NULL, `value` TEXT NOT NULL, PRIMARY KEY (`sequence`, `name`, `value`)) WITHOUT ROWID',
        'CREATE INDEX IF NOT EXISTS `event_store_metadata_name_value_idx` ON `event_store_metadata` (`name`, `value`, `sequence`)',
    ];

    private Sqlite $pdo;

    private EventNameMapperInterface $eventNameMapper;

    private SerializerInterface $eventSerializer;

    private SerializerInterface $metadataSerializer;

    public function __construct(
        Sqlite $pdo,
        EventNameMapperInterface $eventNameMapper,
        SerializerInterface $eventSerializer,
        SerializerInterface $metadataSerializer,
    ) {
        $this->pdo = $pdo;
        $this->eventNameMapper = $eventNameMapper;
        $this->eventSerializer = $eventSerializer;
        $this->metadataSerializer = $metadataSerializer;
    }

    public function setupDatabase(): void
    {
        foreach (self::CREATE_STATEMENTS as $sql) {
            $this->pdo->exec($sql);
        }
    }

    public function readForDecision(NoEvents|AllEvents|Query $selection, ?int $onlyLatest = null): DecisionRead
    {
        if ($selection instanceof NoEvents) {
            return new DecisionRead(new PendingEvents(), new SequencePosition(0));
        }

        $where = new QueryToWhereClause($selection, $this->eventNameMapper);
        $direction = $onlyLatest !== null ? 'DESC' : 'ASC';
        $events = sprintf(
            'SELECT * FROM `event_store` WHERE %s ORDER BY `event_store`.`sequence` %s%s',
            $where->getStatement(),
            $direction,
            $onlyLatest !== null ? sprintf(' LIMIT %d', $onlyLatest) : '',
        );
        // The head is joined to the events, so that both come from the same snapshot, and the head is read even when
        // no event matches.
        $stmt = $this->pdo->prepare(sprintf(
            'SELECT `head`.`position` AS `head_position`, `events`.* FROM (SELECT IFNULL(MAX(`sequence`), 0) AS `position` FROM `event_store`) `head` LEFT JOIN (%s) `events` ON 1=1 ORDER BY `events`.`sequence` %s',
            $events,
            $direction,
        ));
        $stmt->execute($where->getValues());

        $head = 0;
        $pendingEvents = [];
        while ($row = $stmt->fetch()) {
            $head = (int) $row['head_position'];
            if ($row['sequence'] !== null) {
                $pendingEvents[] = $this->buildPendingEvent($row);
            }
        }

        return new DecisionRead(new PendingEvents(...$pendingEvents), new SequencePosition($head));
    }

    public function fetch(NoEvents|AllEvents|Query $selection, ReadOptions $options): SequencedEvents
    {
        if ($selection instanceof NoEvents) {
            return new SequencedEvents();
        }

        $where = new QueryToWhereClause($selection, $this->eventNameMapper);
        $stmt = $this->pdo->prepare(sprintf(
            'SELECT * FROM `event_store` WHERE `event_store`.`sequence` > ? AND (%s) ORDER BY `event_store`.`sequence` %s%s',
            $where->getStatement(),
            $options->backwards ? 'DESC' : 'ASC',
            $options->limit !== null ? sprintf(' LIMIT %d', $options->limit) : '',
        ));
        $stmt->execute([$options->afterSequence->value, ...$where->getValues()]);

        $sequencedEvents = [];
        while ($row = $stmt->fetch()) {
            $pendingEvent = $this->buildPendingEvent($row);
            $sequencedEvents[] = new SequencedEvent(
                $pendingEvent->event,
                $pendingEvent->metadata,
                $pendingEvent->time,
                new SequencePosition((int) $row['sequence']),
            );
        }
        return new SequencedEvents(...$sequencedEvents);
    }

    public function append(NewEvents $events, DateTimeImmutable $time, AppendCondition $condition): PendingEvents
    {
        if ($events->isEmpty()) {
            return new PendingEvents();
        }

        [$eventStatement, $identifierRows, $metadataRows] = $this->buildEventInsert($events, $time, $condition);

        if ($this->execute($eventStatement) === 0) {
            throw ConcurrencyException::forCondition($condition);
        }

        // SQLite writes one transaction at a time, so the sequences of the batch are consecutive
        // and end with the last inserted id.
        $lastInsertId = (int) $this->pdo->lastInsertId();
        $sequences = range($lastInsertId - count($events) + 1, $lastInsertId);

        foreach (['event_store_identifiers' => $identifierRows, 'event_store_metadata' => $metadataRows] as $tableName => $rows) {
            foreach ($this->buildChildInserts($tableName, $rows, $sequences) as $statement) {
                $this->execute($statement);
            }
        }

        $pendingEvents = [];
        foreach ($events as $newEvent) {
            $pendingEvents[] = new PendingEvent($newEvent->event, $newEvent->metadata, $time);
        }
        return new PendingEvents(...$pendingEvents);
    }

    public function purge(): void
    {
        $this->pdo->exec('DELETE FROM `event_store_identifiers`');
        $this->pdo->exec('DELETE FROM `event_store_metadata`');
        $this->pdo->exec('DELETE FROM `event_store`');
    }

    /**
     * @return array{0: array{0: string, 1: array}, 1: array, 2: array} The conditional event insert with its values,
     *                                                                  then the identifier rows and the metadata rows, each as [event index, name, value].
     */
    private function buildEventInsert(NewEvents $events, DateTimeImmutable $time, AppendCondition $condition): array
    {
        $values = [];
        $rows = [];
        $identifierRows = [];
        $metadataRows = [];

        foreach ($events as $index => $newEvent) {
            $rows[] = '(?, ?, ?, ?, ?)';
            array_push(
                $values,
                $index,
                $this->eventNameMapper->toName($newEvent->event::class),
                $this->eventSerializer->serialize($newEvent->event),
                $this->metadataSerializer->serialize($newEvent->metadata),
                $time->format(self::TIME_FORMAT),
            );

            foreach ($newEvent->event->getIdentifiers()->toArray() as $name => $value) {
                foreach ((array) $value as $singleValue) {
                    $identifierRows[] = [$index, $name, $singleValue];
                }
            }

            foreach ($newEvent->metadata->toArray() as $name => $value) {
                $metadataRows[] = [$index, $name, $value];
            }
        }

        $conditionStatement = '';
        if (!$condition->failIfEventsMatch instanceof NoEvents) {
            $where = new QueryToWhereClause($condition->failIfEventsMatch, $this->eventNameMapper);
            $conditionStatement = sprintf(
                ' WHERE NOT EXISTS (SELECT 1 FROM `event_store` WHERE `event_store`.`sequence` > ? AND (%s))',
                $where->getStatement(),
            );
            $values = [...$values, $condition->after->value, ...$where->getValues()];
        }

        // A multi-row VALUES clause, unlike a compound SELECT, is not limited to 500 terms.
        $eventStatement = sprintf(
            'INSERT INTO `event_store` (`event_name`, `event_payload`, `event_metadata`, `event_time`) SELECT `column2`, `column3`, `column4`, `column5` FROM (VALUES %s)%s ORDER BY `column1` ASC',
            implode(', ', $rows),
            $conditionStatement,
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

    private function buildPendingEvent(array $row): PendingEvent
    {
        return new PendingEvent(
            $this->eventSerializer->deserialize($row['event_payload'], $row['event_name']),
            $this->metadataSerializer->deserialize($row['event_metadata']),
            new DateTimeImmutable($row['event_time']),
        );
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
}
