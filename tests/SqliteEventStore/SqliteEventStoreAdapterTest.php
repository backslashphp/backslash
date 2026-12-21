<?php

declare(strict_types=1);

namespace Backslash\SqliteEventStore;

use Backslash\EventStore\AdapterContractTestCase;
use Backslash\EventStore\AdapterInterface;
use Backslash\EventStore\Query\Identifier;
use Backslash\EventStore\Query\Query;
use Backslash\EventStore\ReadOptions;
use Backslash\Shared\Event\StudentPreferredColorChangedEvent;
use Backslash\Shared\SqliteEventStore\InMemorySqliteEventStoreFactory;
use PHPUnit\Framework\Attributes\Test;

class SqliteEventStoreAdapterTest extends AdapterContractTestCase
{
    #[Test]
    public function it_stores_more_identifiers_than_one_statement_can_bind(): void
    {
        // SQLite binds at most 32766 variables per statement, three per identifier row:
        // 11000 values need two insert statements.
        $colors = array_map(fn (int $i): string => 'color-' . $i, range(1, 11000));
        $this->append(new StudentPreferredColorChangedEvent('1', $colors));

        $this->assertCount(1, $this->adapter->fetch(new Query(Identifier::is('colors', 'color-1')), ReadOptions::forward()));
        $this->assertCount(1, $this->adapter->fetch(new Query(Identifier::is('colors', 'color-11000')), ReadOptions::forward()));
    }
    protected function createAdapter(): AdapterInterface
    {
        return InMemorySqliteEventStoreFactory::build();
    }
}
