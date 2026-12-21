<?php

declare(strict_types=1);

namespace Backslash\SqliteEventStore;

use Backslash\EventNameMapper\EventNameMapperInterface;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\Query;

/**
 * Translates a selection into a SQL condition on the `event_store` table. NoEvents never reaches SQL: the adapter
 * handles it without a query.
 *
 * @internal
 */
final class QueryToWhereClause
{
    private AllEvents|Query $selection;

    private EventNameMapperInterface $eventNameMapper;

    private string $statement;

    private array $values = [];

    private bool $resolved = false;

    public function __construct(
        AllEvents|Query $selection,
        EventNameMapperInterface $eventNameMapper,
    ) {
        $this->selection = $selection;
        $this->eventNameMapper = $eventNameMapper;
    }

    /**
     * Returns the condition, with a placeholder for each value.
     */
    public function getStatement(): string
    {
        if (!$this->resolved) {
            $this->resolve();
        }
        return $this->statement;
    }

    /**
     * Returns the values to bind, in the order of their placeholders.
     */
    public function getValues(): array
    {
        if (!$this->resolved) {
            $this->resolve();
        }
        return $this->values;
    }

    private function resolve(): void
    {
        $this->resolved = true;

        if ($this->selection instanceof AllEvents) {
            $this->statement = '1=1';
            return;
        }

        $itemStatements = [];
        foreach ($this->selection->items as $item) {
            $conditions = [];

            if (count($item->eventClasses)) {
                $eventNames = array_map(
                    fn ($eventClass) => $this->eventNameMapper->toName($eventClass),
                    $item->eventClasses,
                );
                $conditions[] = sprintf(
                    '`event_name` IN (%s)',
                    implode(', ', array_fill(0, count($eventNames), '?')),
                );
                $this->values = array_merge($this->values, $eventNames);
            }

            foreach ($item->identifiers as $identifier) {
                $conditions[] = $this->buildChildTableSubquery('event_store_identifiers');
                $this->values = array_merge($this->values, [$identifier->name, $identifier->value]);
            }

            foreach ($item->metadata as $metadata) {
                $conditions[] = $this->buildChildTableSubquery('event_store_metadata');
                $this->values = array_merge($this->values, [$metadata->name, $metadata->value]);
            }

            $itemStatements[] = count($conditions) ? implode(' AND ', $conditions) : '1=1';
        }

        $this->statement = implode(' OR ', array_map(fn ($statement) => sprintf('(%s)', $statement), $itemStatements));
    }

    private function buildChildTableSubquery(string $tableName): string
    {
        return sprintf(
            '`event_store`.`sequence` IN (SELECT `sequence` FROM `%s` WHERE `name` = ? AND `value` = ?)',
            $tableName,
        );
    }
}
