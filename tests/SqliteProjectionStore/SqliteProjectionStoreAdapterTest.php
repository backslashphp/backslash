<?php

declare(strict_types=1);

namespace Backslash\SqliteProjectionStore;

use Backslash\Serializer\Serializer;
use Backslash\Serializer\SerializeFunctionSerializer;
use Backslash\ProjectionStore\ProjectionStore;
use Backslash\Shared\Projection\TestBarProjection;
use Pdo\Sqlite;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SqliteProjectionStoreAdapterTest extends TestCase
{
    private Sqlite $pdo;

    #[Test]
    public function it_replaces_a_stored_projection(): void
    {
        $store = $this->createStore();
        $store->store(new TestProjection('123'));
        $store->commit();
        $store->store(new TestProjection('123', 'updated'));
        $store->commit();

        $this->assertEquals(new TestProjection('123', 'updated'), $store->find('123', TestProjection::class));
        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM projection_store')->fetchColumn());
    }

    #[Test]
    public function it_sets_up_the_database_more_than_once(): void
    {
        $this->createStore()->getAdapter()->setupDatabase();

        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM projection_store')->fetchColumn());
    }

    #[Test]
    public function it_persists_with_pdo(): void
    {
        $store = $this->createStore();
        $store->store(new TestProjection('123'));
        $store->commit();

        $projection = $store->find('123', TestProjection::class);

        $this->assertEquals(new TestProjection('123'), $projection);
    }

    #[Test]
    public function it_purges_projections_by_class(): void
    {
        $store = $this->createStore();
        $store->store(new TestProjection('123'));
        $store->store(new TestProjection('234'));
        $store->store(new TestBarProjection('345'));
        $store->commit();

        $store->purgeBy(TestProjection::class);

        $this->assertFalse($store->has('123', TestProjection::class));
        $this->assertFalse($store->has('234', TestProjection::class));
        $this->assertTrue($store->has('345', TestBarProjection::class));
    }

    private function createStore(): ProjectionStore
    {
        $this->pdo = new Sqlite('sqlite::memory:');
        $adapter = new SqliteProjectionStoreAdapter($this->pdo, new Serializer(new SerializeFunctionSerializer()));
        $adapter->setupDatabase();

        return new ProjectionStore($adapter);
    }
}
