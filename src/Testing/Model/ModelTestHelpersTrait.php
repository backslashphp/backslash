<?php

declare(strict_types=1);

namespace Backslash\Testing\Model;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\EventStore\Query\QueryMatcher;
use Backslash\MetadataProvider\EmptyMetadataProvider;
use Backslash\MetadataProvider\MetadataProviderInterface;
use Backslash\Model\ModelInterface;
use PHPUnit\Framework\Assert;
use WeakMap;

/**
 * Unit tests of a model's decisions, without event store, event bus or projections: rebuild the model from its past
 * events, call a decision, then check what it recorded.
 */
trait ModelTestHelpersTrait
{
    /** @var ?WeakMap<ModelInterface, NoEvents|AllEvents|Query> */
    private ?WeakMap $rebuiltModelSelections = null;

    private ?MetadataProviderInterface $modelMetadataProvider = null;

    /**
     * Gives the models rebuilt afterwards a metadata provider other than the empty one, for example a fake.
     */
    protected function setModelMetadataProvider(MetadataProviderInterface $metadataProvider): void
    {
        $this->modelMetadataProvider = $metadataProvider;
    }

    /**
     * Rebuilds a model as the event store's loadModel() would: creates it, gives it the metadata provider, then
     * replays the events in order. An event alone is replayed with empty metadata, a NewEvent with its own. Every
     * event must match the selection, or loadModel() would never have read it.
     *
     * @template T of ModelInterface
     * @param  class-string<T> $modelClass
     * @return T
     */
    protected function rebuildModel(
        string $modelClass,
        NoEvents|AllEvents|Query $selection,
        EventInterface|NewEvent ...$events,
    ): ModelInterface {
        $matcher = new QueryMatcher();
        $model = new $modelClass();
        $model->setMetadataProvider($this->modelMetadataProvider ?? new EmptyMetadataProvider());
        foreach ($events as $event) {
            $newEvent = $event instanceof NewEvent ? $event : new NewEvent($event, new Metadata());
            if (!$matcher->matches($selection, $newEvent->event, $newEvent->metadata)) {
                Assert::fail(sprintf(
                    'Event %s given to rebuild model %s does not match the selection of the model: '
                    . 'loadModel() would never read it.',
                    $newEvent->event::class,
                    $modelClass,
                ));
            }
            $model->applyEvent($newEvent->event, $newEvent->metadata);
        }
        $this->rebuiltModelSelections ??= new WeakMap();
        $this->rebuiltModelSelections[$model] = $selection;
        return $model;
    }

    /**
     * Checks the events the model recorded, exactly and in order. An expected event alone is compared with the
     * recorded event only, an expected NewEvent with the recorded event and its metadata. Every recorded event must
     * also match the selection the model was rebuilt with, as storeChanges() requires.
     */
    protected function assertModelRecorded(ModelInterface $model, EventInterface|NewEvent ...$expected): void
    {
        $selection = $this->getRebuiltModelSelection($model);
        $changes = $model->getChanges()->events;

        $actual = [];
        foreach ($changes as $index => $change) {
            $actual[] = ($expected[$index] ?? null) instanceof NewEvent ? $change : $change->event;
        }
        Assert::assertEquals(array_values($expected), $actual, 'The model did not record the expected events.');

        if ($selection instanceof NoEvents) {
            return;
        }
        $matcher = new QueryMatcher();
        foreach ($changes as $change) {
            Assert::assertTrue(
                $matcher->matches($selection, $change->event, $change->metadata),
                sprintf(
                    'Event %s recorded by model %s does not match the selection the model was rebuilt with: '
                    . 'storeChanges() would refuse it.',
                    $change->event::class,
                    $model::class,
                ),
            );
        }
    }

    /**
     * Checks that the model recorded no event.
     */
    protected function assertModelRecordedNothing(ModelInterface $model): void
    {
        $this->getRebuiltModelSelection($model);
        Assert::assertSame([], $model->getChanges()->events, 'The model recorded events.');
    }

    private function getRebuiltModelSelection(ModelInterface $model): NoEvents|AllEvents|Query
    {
        if ($this->rebuiltModelSelections === null || !isset($this->rebuiltModelSelections[$model])) {
            Assert::fail(sprintf('Model %s was not rebuilt with rebuildModel().', $model::class));
        }
        return $this->rebuiltModelSelections[$model];
    }
}
