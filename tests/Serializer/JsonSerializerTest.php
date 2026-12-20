<?php

declare(strict_types=1);

namespace Backslash\Serializer;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class JsonSerializerTest extends TestCase
{
    #[Test]
    public function it_round_trips_values(): void
    {
        $serializer = new JsonSerializer();

        $this->assertSame(['foo' => 'bar'], $serializer->deserialize($serializer->serialize(['foo' => 'bar'])));
    }

    #[Test]
    public function it_fails_clearly_when_encoding_fails(): void
    {
        $this->expectException(SerializationException::class);
        (new JsonSerializer())->serialize("\xB1\x31");
    }

    #[Test]
    public function it_fails_clearly_when_decoding_fails(): void
    {
        $this->expectException(DeserializationException::class);
        (new JsonSerializer())->deserialize('{not json');
    }

    #[Test]
    public function it_does_not_fail_because_of_an_earlier_json_error(): void
    {
        json_decode('{not json');

        $this->assertSame('{}', (new JsonSerializer())->serialize([]));
    }
}
