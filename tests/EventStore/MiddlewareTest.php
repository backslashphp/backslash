<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\EventBus\EventBus;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\Shared\Event\StudentRegisteredEvent;
use Backslash\Shared\Output;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MiddlewareTest extends TestCase
{
    private Output $output;

    private EventStore $eventStore;

    protected function setUp(): void
    {
        $this->output = new Output();
        $this->eventStore = new EventStore(new InMemoryEventStoreAdapter(), new EventBus());
        $this->eventStore->addMiddleware(new TestMiddleware('mw1', $this->output));
        $this->eventStore->addMiddleware(new TestMiddleware('mw2', $this->output));
        $this->eventStore->addInnerMiddleware(new TestMiddleware('inner', $this->output));
    }

    #[Test]
    public function load_model_goes_through_the_middlewares_in_lifo_order(): void
    {
        $this->eventStore->loadModel(ReplayRecordingModel::class, new NoEvents());

        $this->assertEquals($this->expectedOrder('loadModel'), $this->output->read());
    }

    #[Test]
    public function store_changes_goes_through_the_middlewares_in_lifo_order(): void
    {
        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, new NoEvents());
        $this->output->clear();

        $this->eventStore->storeChanges($model);

        $this->assertEquals($this->expectedOrder('storeChanges'), $this->output->read());
    }

    #[Test]
    public function fetch_goes_through_the_middlewares_in_lifo_order(): void
    {
        $this->eventStore->fetch(new AllEvents());

        $this->assertEquals($this->expectedOrder('fetch'), $this->output->read());
    }

    #[Test]
    public function inspect_goes_through_the_middlewares_but_its_pages_do_not_go_through_fetch(): void
    {
        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, new NoEvents());
        $model->recordEvent(new StudentRegisteredEvent('1', 'John'));
        $model->recordEvent(new StudentRegisteredEvent('2', 'Mary'));
        $this->eventStore->storeChanges($model);
        $this->output->clear();

        $this->eventStore->inspect(new TestInspector(), pageSize: 1);

        $this->assertEquals($this->expectedOrder('inspect'), $this->output->read());
    }

    /** @return list<string> */
    private function expectedOrder(string $method): array
    {
        return [
            'before ' . $method . ' mw2',
            'before ' . $method . ' mw1',
            'before ' . $method . ' inner',
            'after ' . $method . ' inner',
            'after ' . $method . ' mw1',
            'after ' . $method . ' mw2',
        ];
    }
}
