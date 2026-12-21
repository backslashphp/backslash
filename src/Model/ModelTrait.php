<?php

declare(strict_types=1);

namespace Backslash\Model;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\MetadataProvider\EmptyMetadataProvider;
use Backslash\MetadataProvider\MetadataProviderInterface;

/**
 * Implements ModelInterface. An event is routed to the model's `apply{EventShortName}()` method, which receives the
 * event and its metadata, during the replay as well as when the model records it.
 */
trait ModelTrait
{
    /** @var list<NewEvent> */
    private array $_changes = [];

    private ?MetadataProviderInterface $_metadataProvider = null;

    public function setMetadataProvider(MetadataProviderInterface $metadataProvider): void
    {
        $this->_metadataProvider = $metadataProvider;
    }

    public function applyEvent(EventInterface $event, Metadata $metadata): void
    {
        $this->_apply($event, $metadata);
    }

    public function getChanges(): NewEvents
    {
        return new NewEvents(...$this->_changes);
    }

    public function clearChanges(): void
    {
        $this->_changes = [];
    }

    protected function record(EventInterface $event): void
    {
        $this->_metadataProvider ??= new EmptyMetadataProvider();
        $metadata = $this->_metadataProvider->provide($event);
        $this->_apply($event, $metadata);
        $this->_changes[] = new NewEvent($event, $metadata);
    }

    private function _apply(EventInterface $event, Metadata $metadata): void
    {
        $parts = explode('\\', $event::class);
        $method = 'apply' . end($parts);
        if (method_exists($this, $method)) {
            $this->$method($event, $metadata);
        }
    }
}
