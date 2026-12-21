<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\SequencedEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;
use Backslash\Shared\Output;

class TestMiddleware implements MiddlewareInterface
{
    private string $name;

    private Output $output;

    public function __construct(string $name, Output $output)
    {
        $this->name = $name;
        $this->output = $output;
    }

    public function loadModel(
        string $modelClass,
        NoEvents|AllEvents|Query $selection,
        ?int $onlyLatest,
        EventStoreInterface $next,
    ): ModelInterface {
        $this->output->write('before loadModel ' . $this->name);
        $model = $next->loadModel($modelClass, $selection, $onlyLatest);
        $this->output->write('after loadModel ' . $this->name);
        return $model;
    }

    public function storeChanges(ModelInterface $model, EventStoreInterface $next): void
    {
        $this->output->write('before storeChanges ' . $this->name);
        $next->storeChanges($model);
        $this->output->write('after storeChanges ' . $this->name);
    }

    public function fetch(
        NoEvents|AllEvents|Query $selection,
        ?ReadOptions $options,
        EventStoreInterface $next,
    ): SequencedEvents {
        $this->output->write('before fetch ' . $this->name);
        $events = $next->fetch($selection, $options);
        $this->output->write('after fetch ' . $this->name);
        return $events;
    }

    public function inspect(
        InspectorInterface $inspector,
        SequencePosition $after,
        int $pageSize,
        EventStoreInterface $next,
    ): void {
        $this->output->write('before inspect ' . $this->name);
        $next->inspect($inspector, $after, $pageSize);
        $this->output->write('after inspect ' . $this->name);
    }
}
