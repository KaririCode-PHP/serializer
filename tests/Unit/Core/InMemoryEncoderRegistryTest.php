<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use KaririCode\Serializer\Contract\Encoder;
use KaririCode\Serializer\Contract\SerializationContext;
use KaririCode\Serializer\Core\InMemoryEncoderRegistry;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Core\Encoder\CsvEncoder;
use KaririCode\Serializer\Core\Encoder\JsonEncoder;
use KaririCode\Serializer\Core\Encoder\QueryStringEncoder;
use KaririCode\Serializer\Core\Encoder\XmlEncoder;
use KaririCode\Serializer\Exception\DuplicateFormatException;
use KaririCode\Serializer\Exception\InvalidFormatNameException;
use KaririCode\Serializer\Exception\UnknownFormatException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: InMemoryEncoderRegistryTest ────────────────────────────────
// One encoder per format name; mistakes in registration throw.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(InMemoryEncoderRegistry::class)]
final class InMemoryEncoderRegistryTest extends TestCase
{
    #[Test]
    public function theDefaultsAreTheFourBuiltInFormats(): void
    {
        $registry = InMemoryEncoderRegistry::withDefaults();

        self::assertSame(['json', 'xml', 'csv', 'query_string'], $registry->formats());
        self::assertInstanceOf(JsonEncoder::class, $registry->resolve('json'));
        self::assertInstanceOf(XmlEncoder::class, $registry->resolve('xml'));
        self::assertInstanceOf(CsvEncoder::class, $registry->resolve('csv'));
        self::assertInstanceOf(QueryStringEncoder::class, $registry->resolve('query_string'));
        self::assertTrue($registry->has('csv'));
        self::assertFalse($registry->has('yaml'));
        self::assertSame([], (new InMemoryEncoderRegistry())->formats());
    }

    #[Test]
    public function anApplicationEncoderIsUsedByItsName(): void
    {
        $registry = InMemoryEncoderRegistry::withDefaults();
        $registry->register(self::encoder('lines'));
        $engine = new SerializerEngine(registry: $registry);

        self::assertSame("a\nb", $engine->serialize(['a', 'b'], 'lines')->payload);
        self::assertSame(['a', 'b'], $engine->deserialize("a\nb", 'lines'));
        self::assertSame(['json', 'xml', 'csv', 'query_string', 'lines'], $registry->formats());
    }

    #[Test]
    public function aNumericFormatNameStaysAString(): void
    {
        $registry = new InMemoryEncoderRegistry();
        $registry->register(self::encoder('1'));

        self::assertSame(['1'], $registry->formats());
        self::assertTrue($registry->has('1'));
    }

    #[Test]
    public function aFormatIsRegisteredOnce(): void
    {
        $registry = InMemoryEncoderRegistry::withDefaults();

        $this->expectException(DuplicateFormatException::class);
        $this->expectExceptionMessage('[SER_3501] An encoder is already registered for the format "json".');

        $registry->register(new JsonEncoder());
    }

    #[Test]
    public function aFormatHasAName(): void
    {
        $this->expectException(InvalidFormatNameException::class);
        $this->expectExceptionMessage('[SER_3503] An encoder must name its format with a non-empty string.');

        (new InMemoryEncoderRegistry())->register(self::encoder(''));
    }

    #[Test]
    public function anUnknownFormatThrows(): void
    {
        $this->expectException(UnknownFormatException::class);
        $this->expectExceptionMessage('[SER_3502] No encoder is registered for the format "yaml".');

        InMemoryEncoderRegistry::withDefaults()->resolve('yaml');
    }

    private static function encoder(string $format): Encoder
    {
        return new readonly class ($format) implements Encoder {
            public function __construct(private string $name) {}

            public function format(): string
            {
                return $this->name;
            }

            public function encode(array $data, SerializationContext $context): string
            {
                return implode("\n", array_map(static fn(mixed $item): string => is_scalar($item) ? (string) $item : '', $data));
            }

            public function decode(string $payload, SerializationContext $context): array
            {
                return explode("\n", $payload);
            }
        };
    }
}
