<?php

declare(strict_types=1);

namespace Backslash\MetadataProvider;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Shared\Event\StudentRegisteredEvent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MetadataProviderTest extends TestCase
{
    #[Test]
    public function empty_provider_provides_empty_metadata(): void
    {
        $provider = new EmptyMetadataProvider();

        $metadata = $provider->provide(new StudentRegisteredEvent('1', 'John'));

        $this->assertSame([], $metadata->toArray());
    }

    #[Test]
    public function providers_compose_by_decoration(): void
    {
        $inner = new EmptyMetadataProvider();
        $provider = new class ($inner) implements MetadataProviderInterface {
            private MetadataProviderInterface $inner;

            public function __construct(MetadataProviderInterface $inner)
            {
                $this->inner = $inner;
            }

            public function provide(EventInterface $event): Metadata
            {
                return $this->inner->provide($event)->with('tenantId', 'acme');
            }
        };

        $metadata = $provider->provide(new StudentRegisteredEvent('1', 'John'));

        $this->assertSame(['tenantId' => 'acme'], $metadata->toArray());
    }
}
