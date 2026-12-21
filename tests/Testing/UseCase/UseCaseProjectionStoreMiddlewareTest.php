<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\Projection\ProjectionInterface;
use Backslash\ProjectionStore\InMemoryProjectionStoreAdapter;
use Backslash\ProjectionStore\ProjectionStore;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class UseCaseProjectionStoreMiddlewareTest extends TestCase
{
    #[Test]
    public function it_stores_a_projection_without_tracing(): void
    {
        $trace = new UseCaseProjectionStoreMiddleware();
        $trace->stopTracing();

        $store = new ProjectionStore(new InMemoryProjectionStoreAdapter());
        $store->addMiddleware($trace);
        $store->store($this->createProjection());

        $this->assertEmpty($trace->getTracedProjections());
    }

    #[Test]
    public function it_stores_a_projection_with_tracing(): void
    {
        $trace = new UseCaseProjectionStoreMiddleware();
        $trace->startTracing();

        $store = new ProjectionStore(new InMemoryProjectionStoreAdapter());
        $store->addMiddleware($trace);
        $store->store($this->createProjection());

        $this->assertCount(1, $trace->getTracedProjections());

        $trace->clearTrace();
        $this->assertEmpty($trace->getTracedProjections());
    }

    #[Test]
    public function it_removes_traced_projections_of_the_purged_class(): void
    {
        $trace = new UseCaseProjectionStoreMiddleware();
        $trace->startTracing();

        $store = new ProjectionStore(new InMemoryProjectionStoreAdapter());
        $store->addMiddleware($trace);
        $projection = $this->createProjection();
        $store->store($projection);

        $this->assertCount(1, $trace->getTracedProjections());

        $store->purgeBy($projection::class);

        $this->assertEmpty($trace->getTracedProjections());
    }

    #[Test]
    public function it_starts_and_stops_tracing(): void
    {
        $trace = new UseCaseProjectionStoreMiddleware();
        $this->assertFalse($trace->isTracing());

        $trace->startTracing();
        $this->assertTrue($trace->isTracing());

        $trace->stopTracing();
        $this->assertFalse($trace->isTracing());
    }

    private function createProjection(): ProjectionInterface
    {
        return new class () implements ProjectionInterface {
            public function getId(): string
            {
                return __CLASS__;
            }
        };
    }
}
