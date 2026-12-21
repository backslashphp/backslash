<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\Projection\ProjectionInterface;
use Backslash\ProjectionStore\MiddlewareInterface;
use Backslash\ProjectionStore\ProjectionStoreInterface;

/**
 * Traces the projections stored and removed by the when() part of a use case.
 *
 * @internal
 */
final class UseCaseProjectionStoreMiddleware implements MiddlewareInterface
{
    /** @var ProjectionInterface[] */
    private array $trace = [];

    private bool $tracing = false;

    public function find(string $id, string $class, ProjectionStoreInterface $next): ProjectionInterface
    {
        return $next->find($id, $class);
    }

    public function has(string $id, string $class, ProjectionStoreInterface $next): bool
    {
        return $next->has($id, $class);
    }

    public function store(ProjectionInterface $projection, ProjectionStoreInterface $next): void
    {
        if ($this->tracing) {
            $this->addOrReplaceProjection($projection);
        }
        $next->store($projection);
    }

    public function remove(string $id, string $class, ProjectionStoreInterface $next): void
    {
        if ($this->tracing) {
            $this->removeProjection($id, $class);
        }
        $next->remove($id, $class);
    }

    public function purgeBy(string $class, ProjectionStoreInterface $next): void
    {
        if ($this->tracing) {
            foreach ($this->trace as $key => $projection) {
                if ($projection::class === $class) {
                    unset($this->trace[$key]);
                }
            }
        }
        $next->purgeBy($class);
    }

    public function purge(ProjectionStoreInterface $next): void
    {
        $next->purge();
    }

    public function commit(ProjectionStoreInterface $next): void
    {
        $next->commit();
    }

    public function rollback(ProjectionStoreInterface $next): void
    {
        $next->rollback();
    }

    public function startTracing(): void
    {
        if ($this->tracing) {
            return;
        }
        $this->tracing = true;
        $this->trace = [];
    }

    public function stopTracing(): void
    {
        $this->tracing = false;
    }

    public function clearTrace(): void
    {
        $this->trace = [];
    }

    public function isTracing(): bool
    {
        return $this->tracing;
    }

    /** @return ProjectionInterface[] */
    public function getTracedProjections(): array
    {
        return array_values($this->trace);
    }

    private function addOrReplaceProjection(ProjectionInterface $projection): void
    {
        $key = self::resolveKey($projection->getId(), $projection::class);
        $this->trace[$key] = $projection;
    }

    private static function resolveKey(string $id, string $class): string
    {
        return $id . ':' . $class;
    }

    private function removeProjection(string $id, string $class): void
    {
        $key = self::resolveKey($id, $class);
        unset($this->trace[$key]);
    }
}
