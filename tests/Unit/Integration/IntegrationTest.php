<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Integration;

use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Serializer\Configuration\SerializerConfiguration;
use KaririCode\Serializer\Contract\EncoderRegistry;
use KaririCode\Serializer\Core\AttributeSerializer;
use KaririCode\Serializer\Core\InMemoryEncoderRegistry;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Exception\ConfigurationException;
use KaririCode\Serializer\Exception\UnsupportedInputException;
use KaririCode\Serializer\Integration\DeserializationProcessor;
use KaririCode\Serializer\Integration\SerializationProcessor;
use KaririCode\Serializer\Provider\SerializerServiceProvider;
use KaririCode\Serializer\Tests\Support\Address;
use KaririCode\Serializer\Tests\Support\MemoryContainer;
use KaririCode\Serializer\Tests\Support\ReflectionApplier;
use KaririCode\Serializer\Tests\Support\ReflectionInspector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: IntegrationTest ────────────────────────────────────────────
// The contract ports: processors, the Serializer and the provider.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(SerializationProcessor::class)]
#[CoversClass(DeserializationProcessor::class)]
#[CoversClass(SerializerServiceProvider::class)]
final class IntegrationTest extends TestCase
{
    #[Test]
    public function theSerializationProcessorWritesArraysAndReadsThemBack(): void
    {
        $processor = new SerializationProcessor(engine: new SerializerEngine(), format: 'csv', parameters: ['separator' => ';']);

        self::assertSame("a;b\r\n1;2\r\n", $processor->process([['a' => 1, 'b' => 2]]));
        self::assertSame("a;b\r\n1;2\r\n", $processor->serialize([['a' => 1, 'b' => 2]]));
        self::assertSame([['a' => '1', 'b' => '2']], $processor->deserialize("a;b\r\n1;2\r\n"));
    }

    #[Test]
    public function theEnginesDefaultFormatAppliesWhenNoneIsGiven(): void
    {
        $engine = new SerializerEngine(configuration: new SerializerConfiguration(defaultFormat: 'query_string'));

        self::assertSame('a=1', (new SerializationProcessor($engine))->process(['a' => 1]));
        self::assertSame(['a' => '1'], (new DeserializationProcessor($engine))->process('a=1'));
    }

    #[Test]
    public function theDeserializationProcessorReadsPayloads(): void
    {
        $processor = new DeserializationProcessor(engine: new SerializerEngine(), format: 'json', parameters: ['depth' => 2]);

        self::assertSame(['user' => ['id' => 7]], $processor->process('{"user":{"id":7}}'));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function notArrays(): iterable
    {
        yield 'a string' => ['{"a":1}', 'string'];
        yield 'an object' => [new Address(), Address::class];
        yield 'null' => [null, 'null'];
    }

    #[Test]
    #[DataProvider('notArrays')]
    public function theSerializationProcessorTakesArraysOnly(mixed $input, string $type): void
    {
        $this->expectException(UnsupportedInputException::class);
        $this->expectExceptionMessage("[SER_3560] The serialization processor expects an array, {$type} given.");

        (new SerializationProcessor(new SerializerEngine()))->process($input);
    }

    #[Test]
    public function theDeserializationProcessorTakesStringsOnly(): void
    {
        $this->expectException(UnsupportedInputException::class);
        $this->expectExceptionMessage('[SER_3560] The deserialization processor expects a string payload, array given.');

        (new DeserializationProcessor(new SerializerEngine()))->process(['a' => 1]);
    }

    #[Test]
    public function theProviderBindsTheServicesAsSingletons(): void
    {
        $container = new MemoryContainer();
        $configuration = new SerializerConfiguration(defaultFormat: 'xml');
        $events = 0;
        $provider = new SerializerServiceProvider(configuration: $configuration, observer: static function () use (&$events): void {
            ++$events;
        });
        $provider->register($container);
        $provider->boot();
        $container->instance(PropertyInspector::class, new ReflectionInspector());
        $container->instance(PropertyChangeApplier::class, new ReflectionApplier());

        self::assertSame([EncoderRegistry::class, SerializerEngine::class, AttributeSerializer::class], $container->singletons);
        $registry = $container->get(EncoderRegistry::class);
        $engine = $container->get(SerializerEngine::class);
        self::assertInstanceOf(InMemoryEncoderRegistry::class, $registry);
        self::assertInstanceOf(SerializerEngine::class, $engine);
        self::assertSame($registry, $engine->registry);
        self::assertSame($configuration, $engine->configuration);
        self::assertSame($engine, $container->get(SerializerEngine::class));

        $serializer = $container->get(AttributeSerializer::class);
        self::assertInstanceOf(AttributeSerializer::class, $serializer);
        self::assertSame("<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<root><city>Crato</city><zip_code></zip_code><note></note></root>\n", $serializer->serialize(new Address(city: 'Crato'))->payload);
        self::assertSame(2, $events);
    }

    #[Test]
    public function theProviderDefaultsToJsonWithoutAnObserver(): void
    {
        $container = new MemoryContainer();
        (new SerializerServiceProvider())->register($container);
        $engine = $container->get(SerializerEngine::class);

        self::assertInstanceOf(SerializerEngine::class, $engine);
        self::assertSame('json', $engine->configuration->defaultFormat);
        self::assertSame('{"a":1}', $engine->serialize(['a' => 1])->payload);
    }

    #[Test]
    public function aBindingOfTheWrongTypeIsAConfigurationError(): void
    {
        $container = new MemoryContainer();
        (new SerializerServiceProvider())->register($container);
        $container->instance(PropertyInspector::class, ['not' => 'an inspector']);
        $container->instance(PropertyChangeApplier::class, new ReflectionApplier());

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('[SER_3540] The container resolves "KaririCode\\\\Contract\\\\Inspection\\\\PropertyInspector" to array, which is not an instance of it.');

        $container->get(AttributeSerializer::class);
    }
}
