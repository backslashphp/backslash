<?php

declare(strict_types=1);

namespace Backslash\SqliteEventStore;

use Backslash\EventStore\AdapterContractTestCase;
use Backslash\EventStore\AdapterInterface;
use Backslash\Shared\SqliteEventStore\InMemorySqliteEventStoreFactory;

class SqliteEventStoreAdapterTest extends AdapterContractTestCase
{
    protected function createAdapter(): AdapterInterface
    {
        return InMemorySqliteEventStoreFactory::build();
    }
}
