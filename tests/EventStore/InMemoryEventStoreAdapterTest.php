<?php

declare(strict_types=1);

namespace Backslash\EventStore;

class InMemoryEventStoreAdapterTest extends AdapterContractTestCase
{
    protected function createAdapter(): AdapterInterface
    {
        return new InMemoryEventStoreAdapter();
    }
}
