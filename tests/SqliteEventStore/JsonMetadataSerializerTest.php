<?php

declare(strict_types=1);

namespace Backslash\SqliteEventStore;

use Backslash\Event\Metadata;
use Backslash\Serializer\DeserializationException;
use Backslash\Serializer\SerializationException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class JsonMetadataSerializerTest extends TestCase
{
    #[Test]
    public function it_round_trips_metadata_with_numeric_keys(): void
    {
        $serializer = new JsonMetadataSerializer();
        $metadata = (new Metadata())->with('123', 'numeric')->with('foo', 'bar');

        $restored = $serializer->deserialize($serializer->serialize($metadata));

        $this->assertSame('numeric', $restored->get('123'));
        $this->assertSame('bar', $restored->get('foo'));
    }

    #[Test]
    public function it_round_trips_empty_metadata(): void
    {
        $serializer = new JsonMetadataSerializer();

        $restored = $serializer->deserialize($serializer->serialize(new Metadata()));

        $this->assertSame([], $restored->toArray());
    }

    #[Test]
    public function it_fails_clearly_on_invalid_utf8(): void
    {
        $this->expectException(SerializationException::class);
        (new JsonMetadataSerializer())->serialize((new Metadata())->with('foo', "\xB1\x31"));
    }

    #[Test]
    public function it_fails_clearly_on_invalid_json(): void
    {
        $this->expectException(DeserializationException::class);
        (new JsonMetadataSerializer())->deserialize('{not json');
    }
}
